<?php

declare(strict_types=1);

namespace Ladumor\Veil;

use Generator;
use Ladumor\Veil\Contracts\CountryPack;
use Ladumor\Veil\Contracts\Detector;
use Ladumor\Veil\Contracts\ValidatesValue;
use Ladumor\Veil\Contracts\Vault;
use Ladumor\Veil\Detection\Finding;
use Ladumor\Veil\Detection\MaskResult;
use Ladumor\Veil\Detection\PatternDetector;
use Ladumor\Veil\Detection\RegexDetector;
use Ladumor\Veil\Detection\Resolver;
use Ladumor\Veil\Detection\TokenFormat;
use Ladumor\Veil\Detectors\Global\CreditCardDetector;
use Ladumor\Veil\Detectors\Global\EmailDetector;
use Ladumor\Veil\Detectors\Global\IbanDetector;
use Ladumor\Veil\Detectors\Global\IpAddressDetector;
use Ladumor\Veil\Detectors\Global\SecretDetector;
use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Packs\AU\AustraliaPack;
use Ladumor\Veil\Packs\BR\BrazilPack;
use Ladumor\Veil\Packs\CA\CanadaPack;
use Ladumor\Veil\Packs\DE\GermanyPack;
use Ladumor\Veil\Packs\ES\SpainPack;
use Ladumor\Veil\Packs\FR\FrancePack;
use Ladumor\Veil\Packs\GB\UnitedKingdomPack;
use Ladumor\Veil\Packs\ID\IndonesiaPack;
use Ladumor\Veil\Packs\IN\IndiaPack;
use Ladumor\Veil\Packs\IT\ItalyPack;
use Ladumor\Veil\Packs\MX\MexicoPack;
use Ladumor\Veil\Packs\NL\NetherlandsPack;
use Ladumor\Veil\Packs\TR\TurkeyPack;
use Ladumor\Veil\Packs\US\UnitedStatesPack;
use Ladumor\Veil\Streaming\StreamUnmasker;

/**
 * Finds personal data, replaces it with placeholders and puts it back.
 */
final class Veil
{
    public const MODE_TOKENIZE = 'tokenize';

    public const MODE_REDACT = 'redact';

    public const MODE_MASK = 'mask';

    /**
     * @var array<string, class-string<Detector>>
     */
    public const GLOBAL_DETECTORS = [
        'email' => EmailDetector::class,
        'credit_card' => CreditCardDetector::class,
        'iban' => IbanDetector::class,
        'ip_address' => IpAddressDetector::class,
        'secrets' => SecretDetector::class,
    ];

    /**
     * Packs that ship with Veil. They are available even when an older
     * published config does not list them in "packs".
     *
     * @var array<string, class-string<CountryPack>>
     */
    public const BUILT_IN_PACKS = [
        'IN' => IndiaPack::class,
        'US' => UnitedStatesPack::class,
        'DE' => GermanyPack::class,
        'GB' => UnitedKingdomPack::class,
        'BR' => BrazilPack::class,
        'ID' => IndonesiaPack::class,
        'FR' => FrancePack::class,
        'NL' => NetherlandsPack::class,
        'TR' => TurkeyPack::class,
        'AU' => AustraliaPack::class,
        'ES' => SpainPack::class,
        'IT' => ItalyPack::class,
        'CA' => CanadaPack::class,
        'MX' => MexicoPack::class,
    ];

    /** @var array<string, class-string<CountryPack>|CountryPack> */
    private array $packs = self::BUILT_IN_PACKS;

    /** @var list<string> */
    private array $countries = [];

    /** @var list<Detector>|null */
    private ?array $detectors = null;

    /** @var list<PatternDetector>|null */
    private ?array $patterns = null;

    /** @var array<string, true> Normalised values that are never masked. */
    private array $allowedValues = [];

    /** @var list<string> */
    private array $allowPatterns = [];

    private readonly TokenFormat $tokens;

    private readonly Resolver $resolver;

    /**
     * @param  array<string, mixed>  $config  The "veil" config array.
     */
    public function __construct(private readonly Vault $vault, private readonly array $config = [])
    {
        $this->tokens = new TokenFormat($this->stringConfig('token_format', '<%s_%d>'));
        $this->resolver = new Resolver;

        /** @var array<string, class-string<CountryPack>|CountryPack> $packs */
        $packs = (array) ($config['packs'] ?? []);

        foreach ($packs as $code => $pack) {
            $this->packs[strtoupper((string) $code)] = $pack;
        }

        /** @var list<string> $countries */
        $countries = (array) ($config['countries'] ?? []);
        $this->countries = array_values(array_unique(array_map(static fn (string $code): string => strtoupper($code), $countries)));

        foreach ((array) ($config['allow'] ?? []) as $value) {
            if (is_string($value) || is_int($value)) {
                $this->allowedValues[self::allowKey((string) $value)] = true;
            }
        }

        foreach ((array) ($config['allow_patterns'] ?? []) as $pattern) {
            if (! is_string($pattern) || @preg_match($pattern, '') === false) {
                throw VeilException::invalidAllowPattern(is_string($pattern) ? $pattern : get_debug_type($pattern));
            }

            $this->allowPatterns[] = $pattern;
        }
    }

    /**
     * Find personal data without changing the text.
     *
     * @return list<Finding>
     */
    public function scan(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        $protected = $this->placeholderSpans($text);
        $findings = [];

        foreach ($this->detectors() as $detector) {
            foreach ($detector->detect($text) as $finding) {
                foreach ($protected as [$start, $end]) {
                    if ($finding->start < $end && $start < $finding->end) {
                        continue 2;
                    }
                }

                $findings[] = $finding;
            }
        }

        $resolved = $this->resolver->resolve($findings, $this->minConfidence());

        // After resolving, so an allowed value is left whole instead of a shorter match inside it winning.
        return array_values(array_filter($resolved, fn (Finding $finding): bool => ! $this->isAllowed($finding->value)));
    }

    /**
     * Whether a value is on the allow-list (config "allow" and "allow_patterns") and is never masked.
     * "allow" ignores case, spaces and dashes; "allow_patterns" are matched against the value as found.
     */
    public function isAllowed(string $value): bool
    {
        if (isset($this->allowedValues[self::allowKey($value)])) {
            return true;
        }

        foreach ($this->allowPatterns as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace personal data with placeholders (tokenize), labels (redact) or partial masks (mask).
     */
    public function mask(string $text, ?string $vault = null, ?string $mode = null): MaskResult
    {
        $mode ??= $this->stringConfig('mode', self::MODE_TOKENIZE);

        if (! in_array($mode, [self::MODE_TOKENIZE, self::MODE_REDACT, self::MODE_MASK], true)) {
            throw VeilException::unknownMode($mode);
        }

        $vaultId = $mode === self::MODE_TOKENIZE ? ($vault ?? 'veil:'.bin2hex(random_bytes(12))) : $vault;
        $findings = $this->scan($text);

        if ($findings === []) {
            return new MaskResult($text, [], $vaultId, $mode);
        }

        $replacements = [];

        if ($mode === self::MODE_TOKENIZE && $vaultId !== null) {
            $known = $this->vault->all($vaultId);
            $byValue = [];
            $counters = [];

            foreach ($known as $token => $value) {
                $parsed = $this->tokens->parse($token);

                if ($parsed !== null) {
                    $byValue[$parsed[0]."\0".$value] = $token;
                    $counters[$parsed[0]] = max($counters[$parsed[0]] ?? 0, $parsed[1]);
                }
            }

            foreach ($findings as $finding) {
                $key = $finding->type."\0".$finding->value;

                if (! isset($byValue[$key])) {
                    $counters[$finding->type] = ($counters[$finding->type] ?? 0) + 1;
                    $byValue[$key] = $this->tokens->make($finding->type, $counters[$finding->type]);
                    $this->vault->put($vaultId, $byValue[$key], $finding->value);
                }

                $replacements[$finding->value] = $byValue[$key];
            }

            $replace = static fn (Finding $finding): string => $byValue[$finding->type."\0".$finding->value];
        } elseif ($mode === self::MODE_REDACT) {
            $format = $this->stringConfig('redact_format', '[%s]');
            $replace = static fn (Finding $finding): string => sprintf($format, $finding->type);
        } else {
            $replace = fn (Finding $finding): string => $this->partialMask($finding->value);
        }

        $masked = $text;

        foreach (array_reverse($findings) as $finding) {
            $replacement = $replace($finding);
            $replacements[$finding->value] ??= $replacement;
            $masked = substr_replace($masked, $replacement, $finding->start, $finding->length());
        }

        return new MaskResult($masked, $findings, $vaultId, $mode, $replacements);
    }

    /**
     * Put the original values back. Unknown placeholders are left untouched.
     */
    public function unmask(string $text, string $vault): string
    {
        if ($text === '') {
            return $text;
        }

        $known = $this->vault->all($vault);

        if ($known === []) {
            return $text;
        }

        return (string) preg_replace_callback(
            $this->tokens->tolerantPattern(),
            fn (array $match): string => $known[$this->tokens->canonical($match[1], $match[2])] ?? $match[0],
            $text,
        );
    }

    /**
     * Restore placeholders in a text that arrives in chunks (a streamed reply),
     * including placeholders split across chunks. Call push() per chunk and
     * flush() at the end.
     */
    public function streamUnmasker(string $vault): StreamUnmasker
    {
        return new StreamUnmasker($this, $vault);
    }

    /**
     * Restore a stream of text chunks as it goes. Chunks that are only the start
     * of a placeholder are held back until it is complete, so a yielded chunk
     * may be shorter or longer than the one received; empty chunks are skipped.
     *
     * @param  iterable<string>  $chunks
     * @return Generator<int, string>
     */
    public function unmaskStream(iterable $chunks, string $vault): Generator
    {
        $unmasker = $this->streamUnmasker($vault);

        foreach ($chunks as $chunk) {
            $text = $unmasker->push($chunk);

            if ($text !== '') {
                yield $text;
            }
        }

        $rest = $unmasker->flush();

        if ($rest !== '') {
            yield $rest;
        }
    }

    /**
     * Clear the vault of a conversation.
     */
    public function forget(string $vault): void
    {
        $this->vault->forget($vault);
    }

    /**
     * Register (or replace) a country pack and enable it.
     *
     * @param  class-string<CountryPack>|CountryPack  $pack
     */
    public function extend(string $code, string|CountryPack $pack): self
    {
        $code = strtoupper($code);
        $this->packs[$code] = $pack;

        if (! in_array($code, $this->countries, true)) {
            $this->countries[] = $code;
        }

        $this->detectors = null;

        return $this;
    }

    /**
     * Every enabled detector: custom patterns first, then the global ones, then the country packs.
     *
     * @return list<Detector>
     */
    public function detectors(): array
    {
        if ($this->detectors !== null) {
            return $this->detectors;
        }

        $detectors = $this->patterns();

        /** @var list<string|class-string<Detector>> $globals */
        $globals = (array) ($this->config['global'] ?? []);

        foreach ($globals as $name) {
            $detectors[] = $this->globalDetector($name);
        }

        foreach ($this->countries as $code) {
            array_push($detectors, ...$this->pack($code)->detectors());
        }

        /** @var list<string> $disabled */
        $disabled = array_map('strtoupper', (array) ($this->config['disabled_types'] ?? []));

        /** @var array<string, list<string>> $contextWords */
        $contextWords = array_change_key_case((array) ($this->config['context_words'] ?? []), CASE_UPPER);

        $enabled = [];

        foreach ($detectors as $detector) {
            if (in_array($detector->type(), $disabled, true)) {
                continue;
            }

            if ($detector instanceof RegexDetector && isset($contextWords[$detector->type()])) {
                $detector = $detector->withContextWords($contextWords[$detector->type()]);
            }

            $enabled[] = $detector;
        }

        return $this->detectors = $enabled;
    }

    /**
     * Find a detector of any registered pack (enabled or not) by type, e.g. "IN_PAN".
     */
    public function detector(string $type): ?Detector
    {
        $type = strtoupper($type);

        foreach ($this->patterns() as $detector) {
            if ($detector->type() === $type) {
                return $detector;
            }
        }

        foreach (self::GLOBAL_DETECTORS as $class) {
            $detector = new $class;

            if ($detector->type() === $type) {
                return $detector;
            }
        }

        foreach (array_keys($this->packs) as $code) {
            foreach ($this->pack($code)->detectors() as $detector) {
                if ($detector->type() === $type) {
                    return $detector;
                }
            }
        }

        return null;
    }

    /**
     * Validate a single value against a detector, e.g. isValid('IN_PAN', 'ABCPE1234F').
     */
    public function isValid(string $type, string $value): bool
    {
        $detector = $this->detector($type);

        return $detector instanceof ValidatesValue && $detector->isValid($value);
    }

    /**
     * @return list<string>
     */
    public function countries(): array
    {
        return $this->countries;
    }

    public function vault(): Vault
    {
        return $this->vault;
    }

    public function tokenFormat(): TokenFormat
    {
        return $this->tokens;
    }

    public function pack(string $code): CountryPack
    {
        $code = strtoupper($code);
        $pack = $this->packs[$code] ?? throw VeilException::unknownPack($code);

        if (is_string($pack)) {
            if (! is_subclass_of($pack, CountryPack::class)) {
                throw VeilException::invalidPack($code, $pack);
            }

            $pack = $this->packs[$code] = new $pack;
        }

        return $pack;
    }

    /**
     * The detectors of config("veil.patterns").
     *
     * @return list<PatternDetector>
     */
    private function patterns(): array
    {
        if ($this->patterns !== null) {
            return $this->patterns;
        }

        $patterns = [];

        /** @var array<string, string|array<string, mixed>> $definitions */
        $definitions = (array) ($this->config['patterns'] ?? []);

        foreach ($definitions as $type => $definition) {
            $patterns[] = PatternDetector::fromConfig((string) $type, $definition);
        }

        return $this->patterns = $patterns;
    }

    private static function allowKey(string $value): string
    {
        return mb_strtolower((string) preg_replace('/[\s\-]+/u', '', trim($value)));
    }

    private function globalDetector(string $name): Detector
    {
        $class = self::GLOBAL_DETECTORS[strtolower($name)] ?? $name;

        if (! is_subclass_of($class, Detector::class)) {
            throw VeilException::unknownGlobalDetector($name);
        }

        return new $class;
    }

    /**
     * Byte spans of placeholders already in the text, so they are never masked again.
     *
     * @return list<array{0: int, 1: int}>
     */
    private function placeholderSpans(string $text): array
    {
        $spans = [];

        if (preg_match_all($this->tokens->strictPattern(), $text, $matches, PREG_OFFSET_CAPTURE) > 0) {
            foreach ($matches[0] as [$token, $offset]) {
                $spans[] = [$offset, $offset + strlen($token)];
            }
        }

        return $spans;
    }

    private function partialMask(string $value): string
    {
        $visible = (int) ($this->config['mask_visible'] ?? 4);
        $char = $this->stringConfig('mask_char', 'X');
        $characters = mb_str_split($value);
        $remaining = count(array_filter($characters, static fn (string $c): bool => ctype_alnum($c)));
        $masked = '';

        foreach ($characters as $c) {
            if (ctype_alnum($c)) {
                $masked .= $remaining > $visible ? $char : $c;
                $remaining--;
            } else {
                $masked .= $c;
            }
        }

        return $masked;
    }

    private function minConfidence(): float
    {
        $value = $this->config['min_confidence'] ?? 0.6;

        return is_numeric($value) ? (float) $value : 0.6;
    }

    private function stringConfig(string $key, string $default): string
    {
        $value = $this->config[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }
}
