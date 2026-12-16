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
        $address = self::clean($printed['business_address'] ?? '') ?: self::clean($printed['registered_address'] ?? '');

        $unsure = [];
        if ($name === '' || str_contains($name, '[?]')) {
            $unsure[] = 'name';
        }
        if ($new === '' ? $old === '' : ! self::validNewNumber($new)) {
            $unsure[] = 'ssm_new_number';
        }
        if ($old !== '' && ! self::validOldNumber($old)) {
            $unsure[] = 'ssm_old_number';
        }
        if (str_contains($address, '[?]')) {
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

    private static function clean(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
