<?php

namespace App\Support;

final class Money
{
    /** Amounts are stored in sen, like Anysio PMS. */
    public static function format(int $sen): string
    {
        return 'RM '.number_format($sen / 100, 2);
    }

    /** Parse a ringgit amount typed by a person ("1,200.50") into sen. */
    public static function toSen(string|int|float $ringgit): int
    {
        return (int) round(((float) str_replace(',', '', (string) $ringgit)) * 100);
    }
}
