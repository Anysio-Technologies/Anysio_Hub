<?php

namespace App\Support;

/**
 * Amounts are stored as whole numbers in the currency's smallest unit: sen for MYR (like Anysio PMS),
 * cents for USD/SGD/GBP..., and whole units for currencies without one (IDR). How each currency is
 * written comes from config product_pricing.currencies; others use their ISO code and 2 decimals.
 */
final class Money
{
    public const DEFAULT_CURRENCY = 'MYR';

    /** "RM 1,234.00", "SGD 199.00", "Rp 750,000". */
    public static function format(int $amount, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?: self::DEFAULT_CURRENCY);

        return self::prefix($currency).number_format($amount / (10 ** self::decimals($currency)), self::decimals($currency));
    }

    /** The amount for an input box: 1234.5 for 123450 sen. */
    public static function toUnits(int $amount, ?string $currency = null): float|int
    {
        $decimals = self::decimals($currency ?: self::DEFAULT_CURRENCY);

        return $decimals === 0 ? $amount : round($amount / (10 ** $decimals), $decimals);
    }

    /** Parse an amount typed by a person ("1,200.50") into the smallest unit of the currency. */
    public static function toMinor(string|int|float $amount, ?string $currency = null): int
    {
        return (int) round(((float) str_replace(',', '', (string) $amount)) * (10 ** self::decimals($currency ?: self::DEFAULT_CURRENCY)));
    }

    /** Parse a ringgit amount typed by a person ("1,200.50") into sen. */
    public static function toSen(string|int|float $ringgit): int
    {
        return self::toMinor($ringgit, 'MYR');
    }

    public static function decimals(string $currency): int
    {
        return (int) config('product_pricing.currencies.'.strtoupper($currency).'.decimals', 2);
    }

    public static function prefix(string $currency): string
    {
        return config('product_pricing.currencies.'.strtoupper($currency).'.prefix', strtoupper($currency).' ');
    }
}
