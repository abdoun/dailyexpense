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

        $response = $next($request);

        // Without consent the language is not stored. Keep an explicitly
        // selected language in internal links so navigation does not
        // unexpectedly fall back to the browser language.
        if ($consent !== 'accepted'
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && app()->getLocale() !== $this->preferredLanguage($request->header('Accept-Language'))) {
            $hosts = array_values(array_unique(array_filter(array_map(
                fn ($host) => $host ? strtolower($host) : null,
                [$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)]
            ))));

            $response->setContent($this->preserveLanguageInLinks(
                (string) $response->getContent(),
                app()->getLocale(),
                $hosts
            ));
        }

        return $response;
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

    /**
     * Add the current language to internal href/action attributes.
     */
    private function preserveLanguageInLinks(string $html, string $locale, array $hosts): string
    {
        return preg_replace_callback('/\b(href|action)=(["\'])(.*?)\2/is', function ($matches) use ($locale, $hosts) {
            $url = html_entity_decode($matches[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = $this->withLanguage($url, $locale, $hosts);

            return $matches[1].'='.$matches[2].htmlspecialchars($url, ENT_QUOTES, 'UTF-8').$matches[2];
        }, $html) ?? $html;
    }

    private function withLanguage(string $url, string $locale, array $hosts): string
    {
        if ($url === '' || $url[0] === '#' || preg_match('#^(mailto|tel|javascript|data):#i', $url)) {
            return $url;
        }

        $fragment = '';
        if (($hash = strpos($url, '#')) !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return $url.$fragment;
        }

        $host = $parts['host'] ?? null;
        if ($host !== null && ! in_array(strtolower($host), $hosts, true)) {
            return $url.$fragment;
        }

        $path = $parts['path'] ?? '/';
        if (preg_match('#^/(css|js|fonts|assets|storage|build|vendor)/#', $path)
            || preg_match('#^/(favicon\.ico|robots\.txt)$#', $path)) {
            return $url.$fragment;
        }

        parse_str($parts['query'] ?? '', $query);
        $query['lang'] = $locale;

        $result = '';
        if ($host !== null) {
            $result .= ($parts['scheme'] ?? 'http').'://'.$host;
            if (isset($parts['port'])) {
                $result .= ':'.$parts['port'];
            }
        }

        $result .= $path;
        $queryString = http_build_query($query);
        if ($queryString !== '') {
            $result .= '?'.$queryString;
        }

        return $result.$fragment;
    }
}
