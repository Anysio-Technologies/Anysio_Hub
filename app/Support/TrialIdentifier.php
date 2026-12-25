<?php

namespace App\Support;

/**
 * What tells one business from another when it asks for a free trial. Values are brought to one spelling
 * first, so "+60 12-345 6789" and "+60123456789" are the same phone, then hashed with the app key.
 */
final class TrialIdentifier
{
    /** The mailbox of the Anysio account itself; set by the Hub, never by a product. */
    public const ACCOUNT_EMAIL = 'account_email';

    public const HOST = 'host';
    public const PHONE = 'phone';
    public const EMAIL = 'email';

    /** What a product may send for one of its subscriptions. */
    public const PRODUCT_TYPES = [self::HOST, self::PHONE, self::EMAIL];

    /** Null when the value is not usable (empty or not a real phone, email or address). */
    public static function hash(string $type, string $value): ?string
    {
        $normalised = self::normalise($type, $value);

        return $normalised === null ? null : hash_hmac('sha256', $type.'|'.$normalised, (string) config('app.key'));
    }

    public static function normalise(string $type, string $value): ?string
    {
        $value = mb_strtolower(trim($value));

        return match ($type) {
            self::ACCOUNT_EMAIL, self::EMAIL => self::mailbox($value),
            self::PHONE => self::phone($value),
            self::HOST => self::host($value),
            default => null,
        };
    }

    /** The mailbox an address delivers to: name+anything@ is name@, and Gmail ignores dots. */
    private static function mailbox(string $email): ?string
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }
        [$name, $domain] = explode('@', $email, 2);
        $name = explode('+', $name, 2)[0];
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $name = str_replace('.', '', $name);
            $domain = 'gmail.com';
        }

        return $name === '' ? $email : $name.'@'.$domain;
    }

    private static function phone(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) >= 7 ? $digits : null;
    }

    private static function host(string $host): ?string
    {
        $host = rtrim(preg_replace('/^www\./', '', $host) ?? '', '.');

        return str_contains($host, '.') ? $host : null;
    }
}
