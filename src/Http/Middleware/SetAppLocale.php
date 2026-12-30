<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cookie;
use InternetGuru\LaravelCommon\Support\AppManifest;

// Picks the locale per request and serves languages on domains of their own, see the README
class SetAppLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        // The manifest names its language in the path and is fetched without cookies
        if (AppManifest::isManifestRequest($request)) {
            return $next($request);
        }

        $lang = $request->input('lang');
        $languages = config('languages');
        $langDomains = $this->langDomains();
        $currentHost = $request->getHost();
        $domainToLang = array_flip($langDomains);
        $isOnLangDomain = isset($domainToLang[$currentHost]);

        if ($lang && in_array($lang, array_keys($languages))) {
            $this->setLang($lang);
            $this->rememberChoiceInCookie($lang);
            session()->reflash();
            // The rest of the address stays, such as what a page was opened for before a sign-in
            $query = Arr::except($request->query(), 'lang');
            $langUri = $request->getPathInfo() . '?' . Arr::query(['lang' => $lang] + $query);

            if (! empty($langDomains) && isset($langDomains[$lang]) && $langDomains[$lang] !== $currentHost) {
                return redirect()->away($request->getScheme() . '://' . $langDomains[$lang] . $langUri);
            }

            if (! empty($langDomains) && ! isset($langDomains[$lang]) && $isOnLangDomain) {
                $mainDomain = config('app.www');

                if ($mainDomain && $currentHost !== $mainDomain) {
                    return redirect()->away($request->getScheme() . '://' . $mainDomain . $langUri);
                }
            }

            return redirect()->to($request->url() . ($query === [] ? '' : '?' . Arr::query($query)));
        }

        if ($isOnLangDomain) {
            $expectedLang = $domainToLang[$currentHost];
            $explicitLocale = $this->getExplicitLocale($request, $languages);

            if ($explicitLocale && $explicitLocale !== $expectedLang) {
                $uri = $request->getRequestUri();
                $separator = str_contains($uri, '?') ? '&' : '?';

                if (isset($langDomains[$explicitLocale])) {
                    return redirect()->away($request->getScheme() . '://' . $langDomains[$explicitLocale] . $uri . $separator . 'lang=' . $explicitLocale, 302);
                }

                $mainDomain = config('app.www');

                if ($mainDomain && $currentHost !== $mainDomain) {
                    return redirect()->away($request->getScheme() . '://' . $mainDomain . $uri . $separator . 'lang=' . $explicitLocale, 302);
                }
            }

            $this->setLang($expectedLang);

            return $next($request);
        }

        $explicitLocale = $this->getExplicitLocale($request, $languages);

        if ($explicitLocale) {
            $this->setLang($explicitLocale, false);

            if (! empty($langDomains) && isset($langDomains[$explicitLocale])) {
                $uri = $request->getRequestUri();
                $separator = str_contains($uri, '?') ? '&' : '?';

                return redirect()->away($request->getScheme() . '://' . $langDomains[$explicitLocale] . $uri . $separator . 'lang=' . $explicitLocale, 302);
            }

            return $next($request);
        }

        $detected = $this->detectLang($request);

        if (! in_array($detected, array_keys($languages))) {
            $detected = config('app.locale');
        }

        if (! empty($langDomains) && isset($langDomains[$detected])) {
            $uri = $request->getRequestUri();
            $separator = str_contains($uri, '?') ? '&' : '?';

            return redirect()->away($request->getScheme() . '://' . $langDomains[$detected] . $uri . $separator . 'lang=' . $detected, 302);
        }

        $this->setLang($detected);

        return $next($request);
    }

    public function setLang(string $lang, bool $remember = true): void
    {
        session(['locale' => $lang]);
        if ($remember) {
            $this->rememberLocale($lang);
        }
        app()->setLocale($lang);
    }

    public function detectLang(Request $request): string
    {
        $languages = config('languages');

        foreach ($request->getLanguages() as $fullLang) {
            $lang = explode('_', $fullLang)[0];
            // Slovak readers get Czech when Slovak is not offered
            if ($lang === 'sk' && ! in_array('sk', array_keys($languages)) && in_array('cs', array_keys($languages))) {
                return 'cs';
            }
            if (in_array($lang, array_keys($languages))) {
                return $lang;
            }
        }

        return (string) current(array_keys($languages));
    }

    /**
     * @return array<string, string> language => domain
     */
    protected function langDomains(): array
    {
        return config('ig-common.lang_domains', []);
    }

    // A locale chosen ahead of the session, such as a signed-in user's saved language
    protected function preferredLocale(): ?string
    {
        return null;
    }

    // Keeps a locale the visitor chose beyond the session, such as on their account
    protected function rememberLocale(string $lang): void {}

    // Only a language picked with ?lang= is kept, never a detected one
    private function rememberChoiceInCookie(string $lang): void
    {
        $days = (int) config('ig-common.locale_cookie_days', 30);
        if ($days > 0) {
            Cookie::queue('locale', $lang, $days * 24 * 60);
        }
    }

    /**
     * @param  array<string, mixed>  $languages
     */
    private function getExplicitLocale(Request $request, array $languages): ?string
    {
        $preferred = $this->preferredLocale();
        if ($preferred && in_array($preferred, array_keys($languages))) {
            return $preferred;
        }

        if (session()->has('locale') && in_array(session('locale'), array_keys($languages))) {
            return session('locale');
        }

        $remembered = $request->cookie('locale');
        if (is_string($remembered) && in_array($remembered, array_keys($languages), true)) {
            return $remembered;
        }

        return null;
    }
}
