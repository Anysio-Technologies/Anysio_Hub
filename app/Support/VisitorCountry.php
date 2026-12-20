<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The visitor's country (ISO 3166 alpha-2), used to show prices in their own currency. In order:
 * a country they picked (?country=, then remembered in a cookie), the country header from the
 * proxy in front of the Hub (config hub.geo_country_header, e.g. Cloudflare's CF-IPCountry),
 * then the region in their browser's language (en-GB -> GB). Null when none of these says.
 *
 * Only for display: nothing here is trusted for billing.
 */
class VisitorCountry
{
    public const COOKIE = 'country';

    public const QUERY = 'country';

    /** @param  list<string>  $known  the countries the caller can use */
    public static function resolve(Request $request, array $known): ?string
    {
        $known = array_map('strtoupper', $known);
        $pick = fn (mixed $value) => is_string($value) && in_array(strtoupper($value), $known, true) ? strtoupper($value) : null;

        if ($chosen = $pick($request->query(self::QUERY)) ?? $pick($request->cookie(self::COOKIE))) {
            return $chosen;
        }

        $header = config('hub.geo_country_header');
        if (filled($header) && $fromProxy = $pick($request->header($header))) {
            return $fromProxy;
        }

        foreach ($request->getLanguages() as $language) {
            // Symfony gives "en_GB" for "en-GB".
            if (str_contains($language, '_') && $region = $pick(substr($language, strrpos($language, '_') + 1))) {
                return $region;
            }
        }

        return null;
    }

    /** The country picked in this request's link, if it is one the caller can use. */
    public static function chosen(Request $request, array $known): ?string
    {
        $value = $request->query(self::QUERY);

        return is_string($value) && in_array(strtoupper($value), array_map('strtoupper', $known), true) ? strtoupper($value) : null;
    }
}
