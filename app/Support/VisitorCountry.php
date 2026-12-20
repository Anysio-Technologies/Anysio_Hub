<?php

namespace App\Support;

use App\Services\Geo\IpCountry;
use Illuminate\Http\Request;

/**
 * The visitor's country for showing product prices, taken only from where they are browsing from
 * (App\Services\Geo\IpCountry). There is deliberately no way to choose another country: the price
 * shown is the price the account will be billed at.
 */
class VisitorCountry
{
    /**
     * @param  list<string>  $known  the countries the caller has prices for
     * @return null|string the visitor's country when it is one of $known
     */
    public static function resolve(Request $request, array $known): ?string
    {
        $country = app(IpCountry::class)->forRequest($request);

        return $country !== null && in_array($country, array_map('strtoupper', $known), true) ? $country : null;
    }
}
