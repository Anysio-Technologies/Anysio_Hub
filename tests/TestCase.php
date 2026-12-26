<?php

namespace Tests;

use App\Services\Geo\IpCountry;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Answer IP country lookups from a fixed list instead of the downloaded database.
     *
     * @param  array<string, string>  $countries  IP address => country code
     */
    protected function fakeIpCountries(array $countries): void
    {
        $this->app->instance(IpCountry::class, new class($countries) extends IpCountry
        {
            public function __construct(private readonly array $countries) {}

            public function forIp(?string $ip): ?string
            {
                return $this->countries[$ip] ?? null;
            }
        });
    }
}
