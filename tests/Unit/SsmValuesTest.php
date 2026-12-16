<?php

namespace Tests\Unit;

use App\Services\SsmValues;
use PHPUnit\Framework\TestCase;

class SsmValuesTest extends TestCase
{
    private function printed(array $values = []): array
    {
        return $values + ['company_name' => 'ANYSIO TECHNOLOGIES SDN. BHD.', 'registration_number_new' => '202301012345',
            'registration_number_old' => '1501234-A', 'registered_address' => 'Level 5, Jalan Ampang, 50450 Kuala Lumpur',
            'business_address' => '', 'is_ssm_document' => true, 'confidence' => 'high'];
    }

    public function test_a_clean_reading_fills_every_field_and_is_not_unsure(): void
    {
        $fill = SsmValues::fill($this->printed());

        $this->assertSame('ANYSIO TECHNOLOGIES SDN. BHD.', $fill['name']);
        $this->assertSame('202301012345', $fill['ssm_new_number']);
        $this->assertSame('1501234-A', $fill['ssm_old_number']);
        $this->assertSame('Level 5, Jalan Ampang, 50450 Kuala Lumpur', $fill['address']);
        $this->assertSame([], $fill['unsure']);
    }

    public function test_numbers_are_tidied(): void
    {
        $this->assertSame('202301012345', SsmValues::newNumber(' 2023 0101 2345 '));
        $this->assertSame('202301012345', SsmValues::newNumber('202301-012345'));
        $this->assertSame('1501234-A', SsmValues::oldNumber('(1501234 - a)'));
    }

    public function test_the_business_address_wins_over_the_registered_office(): void
    {
        $this->assertSame('No. 1, Jalan Bukit, Johor Bahru', SsmValues::fill($this->printed(['business_address' => 'No. 1, Jalan Bukit, Johor Bahru']))['address']);
    }

    public function test_values_that_fail_a_check_are_listed_as_unsure(): void
    {
        $this->assertSame(['ssm_new_number'], SsmValues::fill($this->printed(['registration_number_new' => '20230101234']))['unsure']); // 11 digits
        $this->assertSame(['ssm_new_number'], SsmValues::fill($this->printed(['registration_number_new' => '202309012345']))['unsure']); // no entity type 09
        $this->assertSame(['ssm_new_number'], SsmValues::fill($this->printed(['registration_number_new' => '20230101[?]345']))['unsure']);
        $this->assertSame(['ssm_old_number'], SsmValues::fill($this->printed(['registration_number_old' => '1501234']))['unsure']);
        $this->assertSame(['name'], SsmValues::fill($this->printed(['company_name' => 'ANYSIO TECHN[?]LOGIES']))['unsure']);
        $this->assertSame(['ssm_new_number'], SsmValues::fill($this->printed(['registration_number_new' => '', 'registration_number_old' => '']))['unsure']);
        // An old business with only the old number is fine.
        $this->assertSame([], SsmValues::fill($this->printed(['registration_number_new' => '', 'registration_number_old' => 'SA0123456-X']))['unsure']);
    }

    public function test_a_postcode_printed_on_its_own_row_goes_before_the_town(): void
    {
        $this->assertSame('FLOOR, VILLA PUTRA CONDOMINIUM, JLN TUN ISMAIL, 50480 KUALA LUMPUR, WILAYAH PERSEKUTUAN',
            SsmValues::address('FLOOR, VILLA PUTRA CONDOMINIUM, JLN TUN ISMAIL, KUALA LUMPUR, WILAYAH PERSEKUTUAN', '50480'));
        // Already in the address, or not a postcode: the address stays as printed (without a trailing full stop).
        $this->assertSame('NO 79 JLN BSE 4/25, 42700, BANTING, SELANGOR', SsmValues::address('NO 79 JLN BSE 4/25, 42700, BANTING, SELANGOR.', '42700'));
        $this->assertSame('NO 1, KAMPAR', SsmValues::address('NO 1, KAMPAR', '[?]'));

        $fill = SsmValues::fill($this->printed(['registered_address' => 'Level 5, Jalan Ampang, Kuala Lumpur, Wilayah Persekutuan', 'registered_postcode' => '50450']));
        $this->assertSame('Level 5, Jalan Ampang, 50450 Kuala Lumpur, Wilayah Persekutuan', $fill['address']);
    }

    public function test_masked_values_are_listed_as_unsure(): void
    {
        $fill = SsmValues::fill($this->printed(['company_name' => 'XXXX XXXX XXXXXXXX', 'business_address' => '1, ******** ****, 60000 KUALA LUMPUR']));
        $this->assertSame(['name', 'address'], $fill['unsure']);
    }
}
