<?php

namespace App\Services\Geo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use Throwable;

/**
 * The country (ISO 3166 alpha-2) a request comes from, worked out on the server from its IP address.
 * Nothing the visitor sends in a form, link or cookie is used, so a customer can't pick a cheaper
 * country. In order:
 *
 * 1. The country header set by the proxy in front of the Hub (config hub.geo_country_header, e.g.
 *    Cloudflare's CF-IPCountry). Only set it when every request really passes through that proxy.
 * 2. The IP address looked up in a local country database (config hub.geoip.database, an .mmdb file
 *    such as DB-IP Lite or MaxMind GeoLite2; `php artisan hub:geoip-update` downloads it).
 *
 * 3. Outside production only: for a private or local address (your own computer, Docker), the
 *    country in config hub.geo_local_country, so local prices match what customers there see.
 *
 * Null when none of these knows.
 */
class IpCountry
{
    private ?Reader $reader = null;

    private bool $opened = false;

    public function forRequest(Request $request): ?string
    {
        $header = config('hub.geo_country_header');
        if (filled($header) && $country = self::normalise($request->header($header))) {
            return $country;
        }

        return $this->forCustomerIp($request->ip());
    }

    /** For a customer's address, e.g. one a product sends to the API: like forIp, plus the development country. */
    public function forCustomerIp(?string $ip): ?string
    {
        return $this->forIp($ip) ?? $this->localCountry($ip);
    }

    /** The configured development country for a private or local address; never in production. */
    private function localCountry(?string $ip): ?string
    {
        if (! $ip || app()->isProduction() || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        return $public ? null : self::normalise(config('hub.geo_local_country'));
    }

    public function forIp(?string $ip): ?string
    {
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $reader = $this->reader();
        if (! $reader) {
            return null;
        }

        try {
            $record = $reader->get($ip);
        } catch (Throwable $e) {
            Log::warning('IP country lookup failed.', ['error' => $e->getMessage()]);

            return null;
        }

        return self::normalise(self::countryOf($record));
    }

    /** A two-letter country code in upper case, or null. "XX" and "T1" (Tor) from Cloudflare mean unknown. */
    public static function normalise(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^[A-Za-z]{2}$/', $value)) {
            return null;
        }
        $value = strtoupper($value);

        return $value === 'XX' ? null : $value;
    }

    /** GeoIP2-style databases (MaxMind, DB-IP) put it in country.iso_code; flat ones in country_code. */
    public static function countryOf(mixed $record): ?string
    {
        return is_array($record) ? ($record['country']['iso_code'] ?? $record['country_code'] ?? null) : null;
    }

    private function reader(): ?Reader
    {
        if (! $this->opened) {
            $this->opened = true;
            $path = config('hub.geoip.database');
            if (is_string($path) && is_file($path)) {
                try {
                    $this->reader = new Reader($path);
                } catch (Throwable $e) {
                    Log::error('The IP country database could not be opened.', ['path' => $path, 'error' => $e->getMessage()]);
                }
            }
        }

        return $this->reader;
    }
}
