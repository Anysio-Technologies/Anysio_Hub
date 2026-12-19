<?php

namespace App\Support;

/**
 * Google AdSense settings (config services.adsense).
 *
 * Ads only go in fixed spots that a page asks for (see <x-site.ad-slot>), never between its content.
 * Keep "Auto ads" switched off in the AdSense dashboard, or Google places extra ads by itself.
 */
class AdSense
{
    /** On only when switched on and the publisher ID looks real (ca-pub-0123456789…). */
    public static function enabled(): bool
    {
        return (bool) config('services.adsense.enabled') && self::client() !== null;
    }

    /** The publisher ID as AdSense code uses it, e.g. ca-pub-0123456789012345. */
    public static function client(): ?string
    {
        $client = trim((string) config('services.adsense.client'));

        return preg_match('/^ca-pub-\d{10,20}$/', $client) ? $client : null;
    }

    /** Placeholder boxes instead of real ads. Never in production, whatever .env says. */
    public static function preview(): bool
    {
        return (bool) config('services.adsense.preview') && ! app()->isProduction();
    }

    /** The ad unit ID for a named spot, or null when that spot has none (it then stays empty). */
    public static function slot(string $name): ?string
    {
        $slot = trim((string) config("services.adsense.slots.$name"));

        return self::enabled() && preg_match('/^\d{6,20}$/', $slot) ? $slot : null;
    }

    /** Contents of /ads.txt, which tells ad buyers this site really uses this publisher ID. */
    public static function adsTxt(): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        return 'google.com, '.substr(self::client(), 3).", DIRECT, f08c47fec0942fa0\n";
    }
}
