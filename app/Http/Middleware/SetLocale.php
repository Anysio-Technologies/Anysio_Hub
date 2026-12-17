<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language for this request (docs/design/localization.md, section 5):
 * ?lang= in the link (then remembered in a cookie), the cookie, the browser's language, then English.
 */
class SetLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locales = array_keys(config('hub.locales'));
        $chosen = $request->query('lang');

        if (is_string($chosen) && in_array($chosen, $locales, true)) {
            Cookie::queue(self::COOKIE, $chosen, 60 * 24 * 365);
            $locale = $chosen;
        } else {
            $cookie = $request->cookie(self::COOKIE);
            $locale = in_array($cookie, $locales, true)
                ? $cookie
                : ($request->getPreferredLanguage($locales) ?? config('app.fallback_locale'));
        }

        App::setLocale($locale);

        return $next($request);
    }
}
