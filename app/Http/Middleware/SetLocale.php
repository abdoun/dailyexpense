<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['en', 'de', 'tr', 'ar'];

    public const CONSENT_COOKIE = 'preferences_consent';

    /**
     * Determine the locale for this request without storing a language
     * preference unless the visitor has consented to it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $consent = $request->cookie(self::CONSENT_COOKIE);
        $locale = null;

        if ($consent === 'accepted') {
            $stored = $request->session()->get('lang');
            if (in_array($stored, self::SUPPORTED, true)) {
                $locale = $stored;
            }
        }

        $requested = $request->query('lang');
        if ($locale === null && in_array($requested, self::SUPPORTED, true)) {
            $locale = $requested;
            if ($consent === 'accepted') {
                $request->session()->put('lang', $locale);
            }
        }

        if ($locale === null) {
            $locale = $this->preferredLanguage($request->header('Accept-Language'));
        }

        app()->setLocale($locale);
        view()->share('lang_default', $locale);
        view()->share('preferencesConsent', $consent);

        return $next($request);
    }

    /**
     * Pick the best supported language from the browser's Accept-Language
     * header. This is used for the current request only and is not stored.
     */
    private function preferredLanguage(?string $header): string
    {
        $fallback = config('app.locale', 'en');

        if (! is_string($header) || $header === '') {
            return $fallback;
        }

        $matches = [];
        foreach (explode(',', $header) as $part) {
            $segments = explode(';q=', trim($part));
            $language = strtolower(substr(trim($segments[0]), 0, 2));

            if (! in_array($language, self::SUPPORTED, true)) {
                continue;
            }

            $quality = isset($segments[1]) ? (float) $segments[1] : 1.0;
            $matches[$language] = max($matches[$language] ?? 0, $quality);
        }

        arsort($matches);

        return $matches ? (string) array_key_first($matches) : $fallback;
    }
}
