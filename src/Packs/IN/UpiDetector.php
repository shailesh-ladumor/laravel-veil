<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * UPI virtual payment address: "handle@psp". To avoid clashing with e-mail
 * addresses, the PSP must be a known UPI handle, or a context word must be near.
 * An address with a dotted domain (user@gmail.com) is never matched.
 *
 * Source: NPCI, list of UPI apps and PSP handles (https://www.npci.org.in/what-we-do/upi/3rd-party-apps).
 */
final class UpiDetector extends RegexDetector
{
    public const PSP_HANDLES = [
        'abfspay', 'airtel', 'airtelpaymentsbank', 'albk', 'allbank', 'apl', 'aubank', 'axisb', 'axisbank',
        'axl', 'barodampay', 'barodapay', 'boi', 'cbin', 'cboi', 'centralbank', 'cmsidfc', 'cnrb', 'csbpay',
        'dbs', 'dcb', 'dcbbank', 'denabank', 'equitas', 'fbl', 'federal', 'freecharge', 'hdfcbank',
        'hdfcbankjd', 'hsbc', 'ibl', 'icici', 'idbi', 'idbibank', 'idfc', 'idfcbank', 'idfcfirst',
        'idfcfirstbank', 'ikwik', 'imobile', 'indbank', 'indianbank', 'indus', 'indusind', 'iob', 'jio',
        'jupiteraxis', 'karb', 'kbl', 'kmbl', 'kotak', 'kvb', 'mahb', 'mbk', 'naviaxis', 'nsdl', 'okaxis',
        'okhdfcbank', 'okicici', 'oksbi', 'paytm', 'pingpay', 'pnb', 'postbank', 'psb', 'ptaxis', 'pthdfc',
        'ptsbi', 'ptyes', 'rajgovhdfcbank', 'rapl', 'rbl', 'sbi', 'sc', 'scb', 'scbl', 'sib', 'slice',
        'srcb', 'superyes', 'tapicici', 'timecosmos', 'tjsb', 'uboi', 'ubi', 'uco', 'unionbank',
        'unionbankofindia', 'united', 'upi', 'utbi', 'vijb', 'waaxis', 'wahdfcbank', 'waicici', 'wasbi',
        'yapl', 'ybl', 'yesbank', 'yesbankltd', 'yesg',
    ];

    public function type(): string
    {
        return 'IN_UPI';
    }

    protected function pattern(): string
    {
        return '/(?<![\w.\-@])[A-Za-z0-9][A-Za-z0-9.\-_]{1,254}@[A-Za-z][A-Za-z0-9]{1,63}(?![\w\-@]|\.[A-Za-z0-9])/u';
    }

    protected function normalize(string $value): string
    {
        return strtolower($value);
    }

    protected function defaultContextWords(): array
    {
        return ['upi', 'upi id', 'vpa', 'gpay', 'google pay', 'phonepe', 'paytm', 'bhim', 'यूपीआई'];
    }

    protected function validate(string $normalized): bool
    {
        return str_contains($normalized, '@');
    }

    protected function confidence(string $raw, bool $hasContext): ?float
    {
        $psp = strtolower(substr($raw, (int) strrpos($raw, '@') + 1));

        return match (true) {
            in_array($psp, self::PSP_HANDLES, true) => 0.9,
            $hasContext => 0.85,
            default => null,
        };
    }
}
