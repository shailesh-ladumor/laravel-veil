<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detectors\Global;

use Ladumor\Veil\Contracts\Detector;
use Ladumor\Veil\Contracts\ValidatesValue;
use Ladumor\Veil\Detection\Finding;

/**
 * API keys, tokens, private keys and passwords pasted into a prompt or written to a log.
 * Every match has the type SECRET.
 *
 * Keys with a published prefix (provider docs and their secret-scanning partner formats):
 * Anthropic, OpenAI, Stripe, AWS access key IDs, GitHub, GitLab, Slack, Google API keys,
 * Hugging Face, Groq, xAI, SendGrid, npm, Shopify, the Laravel APP_KEY, JSON Web Tokens and
 * PEM / PGP private key blocks. Without a prefix, a value counts only when its label says
 * what it is: an AWS secret access key, a Bearer token, a password in a URL
 * (scheme://user:password@host), or a "password", "secret", "token" or "api_key" entry in
 * .env, JSON, YAML or a query string.
 */
final class SecretDetector implements Detector, ValidatesValue
{
    /**
     * Name => [regex, confidence]. Specific formats come first: a later pattern never takes
     * a span an earlier one already found. A named group "value" is what gets masked.
     *
     * @var array<string, array{0: string, 1: float}>
     */
    private const PATTERNS = [
        'private_key' => ['/-----BEGIN ((?:[A-Z0-9]+ )*)PRIVATE KEY((?: BLOCK)?)-----[\s\S]+?-----END \1PRIVATE KEY\2-----/', 1.0],
        'anthropic' => ['/(?<![\w\-])sk-ant-[A-Za-z0-9_\-]{32,}(?![\w\-])/', 0.95],
        'openai' => ['/(?<![\w\-])sk-(?:proj-|svcacct-|admin-)?(?=[A-Za-z0-9_\-]*\d)[A-Za-z0-9_\-]{32,}(?![\w\-])/', 0.95],
        'stripe' => ['/(?<![\w\-])(?:(?:sk|rk)_(?:live|test)_[A-Za-z0-9]{16,}|whsec_[A-Za-z0-9+\/=]{24,})(?![\w\-])/', 0.95],
        'aws_access_key_id' => ['/(?<![A-Za-z0-9])(?:AKIA|ASIA|ABIA|ACCA)[A-Z0-9]{16}(?![A-Za-z0-9])/', 0.95],
        'aws_secret_access_key' => ['/(?i:aws_?secret(?:_?access)?_?key)["\']?\s*[:=]\s*["\']?(?<value>[A-Za-z0-9\/+]{40})(?![A-Za-z0-9\/+=])/', 0.95],
        'github' => ['/(?<![\w\-])(?:gh[pousr]_[A-Za-z0-9]{36,255}|github_pat_[A-Za-z0-9_]{60,255})(?![\w\-])/', 0.95],
        'gitlab' => ['/(?<![\w\-])glpat-[A-Za-z0-9_\-]{20,}(?![\w\-])/', 0.95],
        'slack_webhook' => ['/https:\/\/hooks\.slack\.com\/services\/T[A-Z0-9]+\/B[A-Z0-9]+\/[A-Za-z0-9]{20,}/', 0.95],
        'slack' => ['/(?<![\w\-])xox[abposr]-[A-Za-z0-9\-]{10,}(?![\w\-])/', 0.95],
        'google' => ['/(?<![\w\-])AIza[0-9A-Za-z_\-]{35}(?![\w\-])/', 0.95],
        'hugging_face' => ['/(?<![\w\-])hf_[A-Za-z0-9]{30,}(?![\w\-])/', 0.95],
        'groq' => ['/(?<![\w\-])gsk_[A-Za-z0-9]{48,}(?![\w\-])/', 0.95],
        'xai' => ['/(?<![\w\-])xai-[A-Za-z0-9]{70,}(?![\w\-])/', 0.95],
        'sendgrid' => ['/(?<![\w\-])SG\.[A-Za-z0-9_\-]{22}\.[A-Za-z0-9_\-]{43}(?![\w\-])/', 0.95],
        'npm' => ['/(?<![\w\-])npm_[A-Za-z0-9]{36}(?![\w\-])/', 0.95],
        'shopify' => ['/(?<![\w\-])shp(?:at|ca|pa|ss)_[a-fA-F0-9]{32}(?![\w\-])/', 0.95],
        'laravel_app_key' => ['/(?<![A-Za-z0-9+\/])base64:[A-Za-z0-9+\/]{43}=(?![A-Za-z0-9+\/=])/', 0.95],
        'jwt' => ['/(?<![\w\-.])eyJ[A-Za-z0-9_\-]{8,}\.eyJ[A-Za-z0-9_\-]{8,}\.[A-Za-z0-9_\-]*(?![\w\-.])/', 0.9],
        'url_password' => ['/\b[a-z][a-z0-9+.\-]*:\/\/[^\s:\/@<>]+:(?<value>[^\s@\/<>]{3,})@/i', 0.9],
        'bearer' => ['/\b(?i:bearer)\s+(?<value>[A-Za-z0-9\-._~+\/]{20,}=*)(?![A-Za-z0-9\-._~+\/=])/', 0.85],
        // A labelled value: DB_PASSWORD=..., "api_key": "...", client_secret=... It must hold a
        // digit or a symbol, so "password: forgotten" in plain prose is left alone.
        'labelled' => ['/(?<![A-Za-z0-9])(?i:(?:[a-z0-9]+[_\-])*(?:password|passwd|pwd|secret|token|api[_\-]?key|apikey|access[_\-]?key|private[_\-]?key)(?:[_\-][a-z0-9]+)*)["\']?\s*[:=]\s*["\']?(?<value>(?![$<{%])(?=[^\s"\'`,;&]*[\d!@#%^*+=_\-.\/~])[^\s"\'`,;&]{8,})/', 0.85],
    ];

    public function type(): string
    {
        return 'SECRET';
    }

    /**
     * @return iterable<Finding>
     */
    public function detect(string $text): iterable
    {
        if ($text === '') {
            return [];
        }

        /** @var list<Finding> $findings */
        $findings = [];

        foreach (self::PATTERNS as [$pattern, $confidence]) {
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) < 1) {
                continue;
            }

            foreach ($matches as $match) {
                [$value, $start] = isset($match['value']) && $match['value'][1] >= 0 ? $match['value'] : $match[0];

                if ($value === '') {
                    continue;
                }

                $finding = new Finding('SECRET', $value, $start, $start + strlen($value), $confidence);

                foreach ($findings as $found) {
                    if ($found->overlaps($finding)) {
                        continue 2;
                    }
                }

                $findings[] = $finding;
            }
        }

        usort($findings, static fn (Finding $a, Finding $b): int => $a->start <=> $b->start);

        return $findings;
    }

    /**
     * Whether the whole value is a key or token with a known format. Labelled values
     * (passwords, Bearer tokens) have no format of their own and never pass.
     */
    public function isValid(string $value): bool
    {
        $value = trim($value);

        if ($value === '') {
            return false;
        }

        foreach (self::PATTERNS as [$pattern]) {
            if (preg_match($pattern, $value, $match) === 1 && ! isset($match['value']) && $match[0] === $value) {
                return true;
            }
        }

        return false;
    }
}
