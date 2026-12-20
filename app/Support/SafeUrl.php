<?php

namespace App\Support;

/**
 * Checks for addresses that come from configuration and end up in a link or a redirect.
 */
class SafeUrl
{
    /** An absolute http(s) address with a host, so nothing like javascript: or a bare path gets through. */
    public static function isWeb(mixed $url): bool
    {
        if (! is_string($url) || $url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && filled($parts['host'] ?? null);
    }
}
