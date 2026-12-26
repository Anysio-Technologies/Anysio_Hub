<?php

namespace App\Services;

/**
 * Checks what was read from an SSM document and turns it into the values of the company form.
 * A value that fails a check is still filled in, but listed in `unsure` so the form asks the customer to check it.
 */
class SsmValues
{
    /**
     * @param  array  $printed  what SsmReader copied from the document
     * @return array{is_ssm_document: bool, name: string, ssm_new_number: string, ssm_old_number: string, address: string, unsure: list<string>}
     */
    public static function fill(array $printed): array
    {
        $name = self::clean($printed['company_name'] ?? '');
        $new = self::newNumber($printed['registration_number_new'] ?? '');
        $old = self::oldNumber($printed['registration_number_old'] ?? '');
        // Invoices show where the company does business; the registered office is often the company secretary's.
        $address = self::address($printed['business_address'] ?? '', $printed['business_postcode'] ?? '')
            ?: self::address($printed['registered_address'] ?? '', $printed['registered_postcode'] ?? '');

        $unsure = [];
        if ($name === '' || self::unclear($name)) {
            $unsure[] = 'name';
        }
        if ($new === '' ? $old === '' : ! self::validNewNumber($new)) {
            $unsure[] = 'ssm_new_number';
        }
        if ($old !== '' && ! self::validOldNumber($old)) {
            $unsure[] = 'ssm_old_number';
        }
        if (self::unclear($address)) {
            $unsure[] = 'address';
        }

        return [
            'is_ssm_document' => (bool) ($printed['is_ssm_document'] ?? false),
            'name' => $name,
            'ssm_new_number' => $new,
            'ssm_old_number' => $old,
            'address' => $address,
            'unsure' => $unsure,
        ];
    }

    /** "2023 0101 2345" or "202301-012345" becomes "202301012345"; anything else is kept as printed. */
    public static function newNumber(string $value): string
    {
        $value = self::clean($value);
        $digits = preg_replace('/[\s\-]/', '', $value);

        return preg_match('/^\d{12}$/', $digits) ? $digits : $value;
    }

    /** "1501234 - a" becomes "1501234-A". */
    public static function oldNumber(string $value): string
    {
        $value = strtoupper(trim(self::clean($value), '() '));

        return preg_replace('/\s*-\s*/', '-', $value);
    }

    /**
     * 12 digits: the year of registration (from 1900 to this year), the entity type (01 local company, 02 foreign
     * company, 03 business, 04 LLP, 05 and 06 other) and a running number.
     */
    public static function validNewNumber(string $value): bool
    {
        if (! preg_match('/^(\d{4})(\d{2})\d{6}$/', $value, $m)) {
            return false;
        }

        return (int) $m[1] >= 1900 && (int) $m[1] <= (int) date('Y') && (int) $m[2] >= 1 && (int) $m[2] <= 6;
    }

    /** Old company numbers such as "1501234-A", and business numbers such as "SA0123456-X" or "002345678-P". */
    public static function validOldNumber(string $value): bool
    {
        return (bool) preg_match('/^[A-Z]{0,3}\d{3,10}-[A-Z]$/', $value);
    }

    /**
     * The address with its postcode. SSM profiles print the postcode on its own row, below "town, state":
     * it goes before the town, as on a letter ("..., 50480 KUALA LUMPUR, WILAYAH PERSEKUTUAN").
     */
    public static function address(string $address, string $postcode = ''): string
    {
        $address = rtrim(self::clean($address), ' .,');
        $postcode = self::clean($postcode);
        if ($address === '' || ! preg_match('/^\d{5}$/', $postcode) || str_contains($address, $postcode)) {
            return $address;
        }
        $parts = array_map('trim', explode(',', $address));
        if (count($parts) < 2) {
            return $address.', '.$postcode;
        }
        $parts[count($parts) - 2] = $postcode.' '.$parts[count($parts) - 2];

        return implode(', ', $parts);
    }

    /** A value with a character that could not be read ([?]) or that the document masks (*** or XXXX). */
    private static function unclear(string $value): bool
    {
        return str_contains($value, '[?]') || str_contains($value, '**') || (bool) preg_match('/^[X\s\-()]{4,}$/', $value);
    }

    private static function clean(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
