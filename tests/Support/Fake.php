<?php

declare(strict_types=1);

namespace Ladumor\Veil\Tests\Support;

use InvalidArgumentException;
use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Checksums\LuhnMod36;
use Ladumor\Veil\Checksums\Mod97;
use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Detectors\Global\IbanDetector;
use Ladumor\Veil\Packs\BR\CnpjDetector;
use Ladumor\Veil\Packs\BR\CpfDetector;
use Ladumor\Veil\Packs\ES\DniDetector;
use Ladumor\Veil\Packs\FR\NirDetector;
use Ladumor\Veil\Packs\GB\UtrDetector;
use Ladumor\Veil\Packs\ID\NikDetector;
use Ladumor\Veil\Packs\IT\CodiceFiscaleDetector;
use Ladumor\Veil\Packs\MX\CurpDetector;
use Ladumor\Veil\Packs\MX\RfcDetector;
use Ladumor\Veil\Packs\NL\BsnDetector;
use Ladumor\Veil\Packs\TR\TcKimlikDetector;
use Ladumor\Veil\Packs\TR\VknDetector;
use Ladumor\Veil\Packs\US\EinDetector;

/**
 * Generates syntactically valid, fake identifiers from the algorithms themselves.
 * Nothing here is (knowingly) a real person's data.
 */
final class Fake
{
    public static function seed(int $seed = 42): void
    {
        mt_srand($seed);
    }

    public static function digits(int $length, bool $leadingNonZero = false): string
    {
        $out = $leadingNonZero ? (string) mt_rand(1, 9) : '';

        while (strlen($out) < $length) {
            $out .= (string) mt_rand(0, 9);
        }

        return $out;
    }

    public static function letters(int $length): string
    {
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= chr(mt_rand(65, 90));
        }

        return $out;
    }

    public static function aadhaar(): string
    {
        do {
            $payload = (string) mt_rand(2, 9).self::digits(10);
            $number = $payload.Verhoeff::checkDigit($payload);
        } while ($number === strrev($number));

        return $number;
    }

    public static function pan(string $holder = 'P'): string
    {
        do {
            $digits = self::digits(4);
        } while ($digits === '0000');

        return self::letters(3).$holder.self::letters(1).$digits.self::letters(1);
    }

    public static function gstin(?string $pan = null, string $state = '27'): string
    {
        $payload = $state.($pan ?? self::pan('C')).(string) mt_rand(1, 9).'Z';

        return $payload.LuhnMod36::checkCharacter($payload);
    }

    public static function epic(): string
    {
        $payload = self::digits(6);

        return self::letters(3).$payload.Luhn::checkCharacter($payload);
    }

    public static function inPassport(): string
    {
        return self::letters(1).self::digits(7, leadingNonZero: true);
    }

    public static function inDrivingLicence(string $state = 'MH', int $year = 2011): string
    {
        return $state.sprintf('%02d', mt_rand(1, 99)).$year.self::digits(7, leadingNonZero: true);
    }

    public static function nino(): string
    {
        do {
            $prefix = self::pick('ABCEGHJKLMNOPRSTWXYZ').self::pick('ABCEGHJKLMNPRSTWXYZ');
        } while (in_array($prefix, ['BG', 'GB', 'KN', 'NK', 'NT', 'TN', 'ZZ'], true));

        return $prefix.' '.implode(' ', str_split(self::digits(6), 2)).' '.self::pick('ABCD');
    }

    public static function utr(): string
    {
        $payload = self::digits(9);

        return UtrDetector::checkDigit($payload).$payload;
    }

    public static function sortCode(): string
    {
        return implode('-', str_split(self::digits(6, leadingNonZero: true), 2));
    }

    public static function cpf(): string
    {
        do {
            $payload = self::digits(9);
        } while (preg_match('/^(\d)\1+$/', $payload) === 1);

        $cpf = $payload.CpfDetector::checkDigits($payload);

        return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9);
    }

    public static function cnpj(bool $alphanumeric = false): string
    {
        $base = $alphanumeric ? self::digits(2).self::letters(3).self::digits(7) : self::digits(8, leadingNonZero: true).'0001';
        $cnpj = $base.CnpjDetector::checkDigits($base);

        return substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12);
    }

    public static function pixKey(): string
    {
        $hex = '';

        for ($i = 0; $i < 8; $i++) {
            $hex .= sprintf('%04x', mt_rand(0, 0xFFFF));
        }

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-a'.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }

    public static function nik(bool $female = false): string
    {
        $day = mt_rand(1, 28) + ($female ? 40 : 0);

        return NikDetector::PROVINCE_CODES[array_rand(NikDetector::PROVINCE_CODES)]
            .sprintf('%02d%02d', mt_rand(1, 99), mt_rand(1, 99))
            .sprintf('%02d%02d%02d', $day, mt_rand(1, 12), mt_rand(0, 99))
            .sprintf('%04d', mt_rand(1, 9999));
    }

    public static function npwp(): string
    {
        $payload = self::digits(8, leadingNonZero: true);
        $number = $payload.Luhn::checkCharacter($payload).self::digits(6);

        return substr($number, 0, 2).'.'.substr($number, 2, 3).'.'.substr($number, 5, 3).'.'.$number[8].'-'.substr($number, 9, 3).'.'.substr($number, 12);
    }

    private static function pick(string $chars): string
    {
        return $chars[mt_rand(0, strlen($chars) - 1)];
    }

    public static function nir(string $department = '75'): string
    {
        $base = (string) mt_rand(1, 2).sprintf('%02d%02d', mt_rand(0, 99), mt_rand(1, 12)).$department.self::digits(6, leadingNonZero: true);

        return $base.NirDetector::key($base);
    }

    public static function siren(): string
    {
        $payload = self::digits(8, leadingNonZero: true);

        return $payload.Luhn::checkCharacter($payload);
    }

    public static function siret(): string
    {
        do {
            $payload = self::siren().self::digits(4);
        } while (str_starts_with($payload, '356000000'));

        return $payload.Luhn::checkCharacter($payload);
    }

    public static function bsn(): string
    {
        do {
            $number = self::digits(9, leadingNonZero: true);
        } while (BsnDetector::checksum($number) !== 0);

        return $number;
    }

    public static function tckn(): string
    {
        $payload = self::digits(9, leadingNonZero: true);

        return $payload.TcKimlikDetector::checkDigits($payload);
    }

    public static function vkn(): string
    {
        $payload = self::digits(9);

        return $payload.VknDetector::checkDigit($payload);
    }

    public static function tfn(): string
    {
        $weights = [1, 4, 3, 7, 5, 8, 6, 9, 10];

        do {
            $number = self::digits(9, leadingNonZero: true);
            $sum = 0;

            foreach (str_split($number) as $i => $digit) {
                $sum += (int) $digit * $weights[$i];
            }
        } while ($sum % 11 !== 0);

        return $number;
    }

    public static function abn(): string
    {
        $weights = [10, 1, 3, 5, 7, 9, 11, 13, 15, 17, 19];

        do {
            $number = self::digits(11, leadingNonZero: true);
            $sum = 0;

            foreach (str_split($number) as $i => $digit) {
                $sum += ((int) $digit - ($i === 0 ? 1 : 0)) * $weights[$i];
            }
        } while ($sum % 89 !== 0);

        return substr($number, 0, 2).' '.substr($number, 2, 3).' '.substr($number, 5, 3).' '.substr($number, 8);
    }

    /**
     * Card number and issue number, e.g. "2123 45670 1" (no IRN).
     */
    public static function medicare(): string
    {
        $weights = [1, 3, 7, 9, 1, 3, 7, 9];
        $payload = (string) mt_rand(2, 6).self::digits(7);
        $sum = 0;

        foreach (str_split($payload) as $i => $digit) {
            $sum += (int) $digit * $weights[$i];
        }

        return substr($payload, 0, 4).' '.substr($payload, 4).($sum % 10).' '.mt_rand(1, 9);
    }

    public static function dni(): string
    {
        $digits = self::digits(8);

        return $digits.DniDetector::letter($digits);
    }

    public static function nie(): string
    {
        $prefix = self::pick('XYZ');
        $digits = self::digits(7);

        return $prefix.$digits.DniDetector::letter(strtr($prefix, 'XYZ', '012').$digits);
    }

    /**
     * A company CIF with a digit check (organisation letter B).
     */
    public static function cif(): string
    {
        $digits = self::digits(7);

        return 'B'.$digits.Luhn::checkCharacter($digits);
    }

    public static function codiceFiscale(bool $female = false): string
    {
        $day = mt_rand(1, 28) + ($female ? 40 : 0);
        $code = self::letters(6).self::digits(2).self::pick('ABCDEHLMPRST').sprintf('%02d', $day).self::letters(1).self::digits(3);

        return $code.CodiceFiscaleDetector::checkLetter($code);
    }

    public static function partitaIva(): string
    {
        $payload = self::digits(7, leadingNonZero: true).sprintf('%03d', mt_rand(1, 100));

        return $payload.Luhn::checkCharacter($payload);
    }

    /**
     * A SIN, spaced as "123 456 782".
     */
    public static function sin(): string
    {
        $payload = self::pick('1234567').self::digits(7);
        $sin = $payload.Luhn::checkCharacter($payload);

        return implode(' ', str_split($sin, 3));
    }

    public static function businessNumber(): string
    {
        $payload = self::digits(8, leadingNonZero: true);

        return $payload.Luhn::checkCharacter($payload).' RT0001';
    }

    public static function curp(): string
    {
        $code = self::pick('BCDFGHJKLMNPRSTVZ').self::pick('AEIOU').self::letters(2)
            .sprintf('%02d%02d%02d', mt_rand(0, 99), mt_rand(1, 12), mt_rand(1, 28))
            .self::pick('HM').'DF'
            .self::pick('BCDFGHJKLMNPRSTVZ').self::pick('BCDFGHJKLMNPRSTVZ').self::pick('BCDFGHJKLMNPRSTVZ')
            .'0';

        return $code.CurpDetector::checkDigit($code);
    }

    /**
     * A person's RFC (13 characters) with a correct check digit.
     */
    public static function rfc(): string
    {
        $code = self::letters(4).sprintf('%02d%02d%02d', mt_rand(0, 99), mt_rand(1, 12), mt_rand(1, 28)).self::letters(1).self::digits(1);

        return $code.RfcDetector::checkDigit($code);
    }

    public static function inMobile(): string
    {
        return (string) mt_rand(6, 9).self::digits(9);
    }

    public static function ifsc(): string
    {
        return self::letters(4).'0'.self::digits(6);
    }

    /**
     * A Luhn-valid card number with the given prefix and length.
     */
    public static function card(string $prefix = '4', int $length = 16): string
    {
        $payload = $prefix.self::digits($length - strlen($prefix) - 1);

        return $payload.Luhn::checkCharacter($payload);
    }

    public static function iban(string $country = 'DE'): string
    {
        $bban = self::digits(IbanDetector::LENGTHS[$country] - 4);

        return $country.Mod97::checkDigits($bban.$country).$bban;
    }

    public static function ssn(): string
    {
        do {
            $area = sprintf('%03d', mt_rand(1, 899));
        } while ($area === '666');

        return $area.'-'.sprintf('%02d', mt_rand(1, 99)).'-'.sprintf('%04d', mt_rand(1, 9999));
    }

    public static function itin(): string
    {
        $groups = [...range(50, 65), ...range(70, 88), 90, 91, 92, ...range(94, 99)];

        return '9'.self::digits(2).'-'.$groups[array_rand($groups)].'-'.self::digits(4);
    }

    public static function ein(): string
    {
        return EinDetector::PREFIXES[array_rand(EinDetector::PREFIXES)].'-'.self::digits(7);
    }

    public static function usPhone(): string
    {
        return '('.mt_rand(2, 9).mt_rand(2, 9).mt_rand(0, 9).') '.mt_rand(2, 9).mt_rand(2, 9).mt_rand(0, 9).'-'.self::digits(4);
    }

    public static function deTaxId(): string
    {
        do {
            $pool = range(0, 9);
            shuffle($pool);
            $first = array_slice($pool, 0, 9);
            $first[] = $first[mt_rand(0, 8)];
            shuffle($first);
            $payload = implode('', $first);
        } while ($payload[0] === '0');

        return $payload.Iso7064Mod11_10::checkDigit($payload);
    }

    public static function deVat(): string
    {
        $payload = self::digits(8, leadingNonZero: true);

        return 'DE'.$payload.Iso7064Mod11_10::checkDigit($payload);
    }

    /**
     * A random, made-up key or token in the published format of $kind. Prefixes are built
     * from pieces so no source file holds anything a secret scanner would flag.
     */
    public static function secret(string $kind): string
    {
        $alnum = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0234567';
        $hex = '0123456789abcdef';
        $b64 = $alnum.'+/';
        $random = static fn (int $length, string $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'): string => implode('', array_map(
            static fn (): string => $chars[mt_rand(0, strlen($chars) - 1)],
            range(1, $length),
        ));
        $withDigit = static fn (string $value): string => substr($value, 0, -1).'7';

        return match ($kind) {
            'anthropic' => 'sk-'.'ant-'.'api03-'.$random(90, $alnum.'_-').'AA',
            'openai' => 'sk-'.'proj-'.$withDigit($random(120, $alnum.'_-')),
            'openai_legacy' => 'sk-'.$withDigit($random(48)),
            'stripe' => 'sk_'.'live_'.$random(99),
            'stripe_restricted' => 'rk_'.'test_'.$random(40),
            'stripe_webhook' => 'wh'.'sec_'.$random(32),
            'aws_access_key_id' => 'AK'.'IA'.$random(16, $upper),
            'github' => 'gh'.'p_'.$random(36),
            'github_fine_grained' => 'github'.'_pat_'.$random(22).'_'.$random(59),
            'gitlab' => 'gl'.'pat-'.$random(20, $alnum.'_-'),
            'slack' => 'xo'.'xb-'.Fake::digits(12).'-'.Fake::digits(13).'-'.$random(24),
            'slack_webhook' => 'https://hooks.slack.com/'.'services/T'.$random(10, $upper).'/B'.$random(10, $upper).'/'.$random(24),
            'google' => 'AI'.'za'.$random(35, $alnum.'_-'),
            'hugging_face' => 'h'.'f_'.$random(34),
            'groq' => 'gs'.'k_'.$random(52),
            'xai' => 'xa'.'i-'.$random(80),
            'sendgrid' => 'S'.'G.'.$random(22, $alnum.'_-').'.'.$random(43, $alnum.'_-'),
            'npm' => 'np'.'m_'.$random(36),
            'shopify' => 'shp'.'at_'.$random(32, $hex),
            'laravel_app_key' => 'base64:'.base64_encode(random_bytes(32)),
            'jwt' => 'ey'.'J'.$random(30, $alnum.'_-').'.ey'.'J'.$random(60, $alnum.'_-').'.'.$random(43, $alnum.'_-'),
            'private_key' => '-----BEGIN RSA PRIV'."ATE KEY-----\n".implode("\n", array_map(static fn (): string => base64_encode(random_bytes(48)), range(1, 4)))."\n-----END RSA PRIV".'ATE KEY-----',
            'aws_secret_access_key' => $random(40, $b64),
            default => throw new InvalidArgumentException("No fake secret for [{$kind}]."),
        };
    }

    /**
     * Change one digit so a checksum no longer matches.
     */
    public static function breakCheck(string $value): string
    {
        $last = $value[strlen($value) - 1];
        $replacement = ctype_digit($last) ? (string) (((int) $last + 1) % 10) : ($last === 'A' ? 'B' : 'A');

        return substr($value, 0, -1).$replacement;
    }
}
