<?php

declare(strict_types=1);

namespace Ladumor\Veil\Commands;

use Illuminate\Console\Command;
use Ladumor\Veil\Detection\Finding;
use Ladumor\Veil\Vault\ArrayVault;
use Ladumor\Veil\Veil;

/**
 * Show what Veil finds in a piece of text, and the masked result.
 *
 *   php artisan veil:scan "My PAN is ABCPE1234F"
 *   echo "..." | php artisan veil:scan --country=GB --country=BR
 *
 * Nothing is written to the vault.
 */
final class ScanCommand extends Command
{
    protected $signature = 'veil:scan
        {text? : The text to scan (read from standard input when left out)}
        {--country=* : Country packs to use instead of the configured ones, e.g. --country=IN}
        {--min= : Minimum confidence (0-1) instead of the configured one; 0 shows everything}
        {--json : Print the findings and the masked text as JSON}';

    protected $description = 'Show the personal data Veil finds in a text and how it would be masked';

    public function handle(): int
    {
        $text = $this->text();

        if ($text === null || trim($text) === '') {
            $this->components->error('Give some text: php artisan veil:scan "My PAN is ABCPE1234F"');

            return self::FAILURE;
        }

        /** @var array<string, mixed> $config */
        $config = (array) config('veil', []);

        /** @var list<string> $countries */
        $countries = (array) $this->option('country');

        if ($countries !== []) {
            $config['countries'] = $countries;
        }

        $min = $this->option('min');

        if (is_string($min) && $min !== '') {
            if (! is_numeric($min) || (float) $min < 0 || (float) $min > 1) {
                $this->components->error('--min must be a number between 0 and 1.');

                return self::FAILURE;
            }

            $config['min_confidence'] = (float) $min;
        }

        // A throwaway vault: scanning from the console never touches stored conversations.
        $veil = new Veil(new ArrayVault, $config);
        $findings = $veil->scan($text);
        $masked = $veil->mask($text, vault: 'veil:scan', mode: Veil::MODE_TOKENIZE)->text;
        $allowed = $this->allowed($text, $config, $veil);

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode([
                'countries' => $veil->countries(),
                'findings' => array_map(static fn (Finding $finding): array => $finding->toArray(), $findings),
                'allowed' => array_map(static fn (Finding $finding): array => $finding->toArray(), $allowed),
                'masked' => $masked,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->components->twoColumnDetail('Countries', $veil->countries() === [] ? 'none (global detectors only)' : implode(', ', $veil->countries()));

        if ($findings === []) {
            $this->newLine();
            $this->components->info('No personal data found.');
            $this->showAllowed($allowed);
            $this->line('  Not what you expected? See docs/troubleshooting.md, or try --min=0 to see weaker matches.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->table(
            ['Type', 'Value', 'Position', 'Confidence'],
            array_map(static fn (Finding $finding): array => [
                $finding->type,
                $finding->value,
                $finding->start.'-'.$finding->end,
                number_format($finding->confidence, 2),
            ], $findings),
        );

        $this->newLine();
        $this->line('  '.$masked);
        $this->showAllowed($allowed);
        $this->newLine();

        return self::SUCCESS;
    }

    /**
     * Findings the allow-list keeps as they are.
     *
     * @param  array<string, mixed>  $config
     * @return list<Finding>
     */
    private function allowed(string $text, array $config, Veil $veil): array
    {
        if (($config['allow'] ?? []) === [] && ($config['allow_patterns'] ?? []) === []) {
            return [];
        }

        $everything = (new Veil(new ArrayVault, ['allow' => [], 'allow_patterns' => []] + $config))->scan($text);

        return array_values(array_filter($everything, static fn (Finding $finding): bool => $veil->isAllowed($finding->value)));
    }

    /**
     * @param  list<Finding>  $allowed
     */
    private function showAllowed(array $allowed): void
    {
        if ($allowed === []) {
            return;
        }

        $this->newLine();
        $this->line('  Kept by the allow-list:');

        foreach ($allowed as $finding) {
            $this->components->twoColumnDetail($finding->value, $finding->type);
        }
    }

    private function text(): ?string
    {
        $text = $this->argument('text');

        if (is_string($text)) {
            return $text;
        }

        if (defined('STDIN') && ! stream_isatty(STDIN)) {
            $input = stream_get_contents(STDIN);

            return $input === false ? null : rtrim($input, "\r\n");
        }

        return null;
    }
}
