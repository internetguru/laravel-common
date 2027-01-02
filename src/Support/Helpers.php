<?php

namespace InternetGuru\LaravelCommon\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Throwable;

class Helpers
{
    /**
     * Get the app info as an array.
     *
     * Returns an array with the following keys:
     *  - app_name: Config app.name
     *  - environment: Config app.env
     *  - version: VERSION file content
     *  - branch: Git branch or [detached]
     *  - commit: Git commit
     *
     * @return array{app_name: string, environment: string, version: string, branch: string, commit: string}
     */
    public static function getAppInfoArray(): array
    {
        $info['app_name'] = config('app.name');
        $info['environment'] = config('app.env');

        // Using Storage to access root files
        $info['version'] = trim(Storage::disk('root')->get('VERSION') ?? '');

        $branch = '[detached]';
        $commit = trim(Storage::disk('root')->get('.git/HEAD') ?? '');
        if (substr($commit, 0, 10) == 'ref: refs/') {
            $branch = $commit;
            $commit = trim(Storage::disk('root')->get('.git/' . substr($branch, 5)) ?? '');
        }

        $info['branch'] = basename($branch);
        $info['commit'] = substr($commit, 0, 7);

        return $info;
    }

    public static function getAppInfo(): string
    {
        return implode(' ', self::getAppInfoArray());
    }

    /**
     * Parse the URL path and return an array of segments.
     * If there is a short translation, it will be used instead of the full translation.
     * If translation is not found, the segment will be marked with a text-danger class.
     *
     * Returns an array of segments with the following keys:
     *  - route: The route to the segment
     *  - translation: The translation of the segment
     *  - class: Additional classes to add to the segment
     *
     * @return list<array{uri: string, translation: string}>
     */
    public static function parseUrlPath(string $homeRoute = 'home', int $skipFirst = 0): array
    {
        $url = request()->path();
        $urlParts = explode('/', trim($url, '/'));

        // Skip first N segments
        for ($i = 0; $i < $skipFirst; $i++) {
            array_shift($urlParts);
        }
        // clean empty parts
        $urlParts = array_filter($urlParts);
        // Add root segment
        array_unshift($urlParts, '');

        // If error page or internal/system route, show error breadcrumb
        $route = app('request')->route();
        /** @var list<string> $skipPrefixes */
        $skipPrefixes = config('ig-common.breadcrumb_skip_prefixes', []);
        $shouldSkip = ! $route || $route->isFallback || collect($skipPrefixes)->contains(fn ($prefix) => str_starts_with($route->uri(), $prefix));
        if ($shouldSkip) {
            $urlParts = ['', 'error'];
        }

        $currentPath = '';
        $segments = [];
        $totalParts = count($urlParts);
        $parameters = [];

        foreach ($urlParts as $index => $segment) {
            $currentPath = $currentPath == '/' ? $currentPath . $segment : $currentPath . '/' . $segment;
            try {
                $route = Route::getRoutes()->match(request()->create($currentPath));
                $routeName = $route->getName();
                $parameters = $route->parameters();
                if ($routeName === null) {
                    // skip unnamed sub-routes
                    continue;
                }
                $uri = $currentPath;
                foreach ($route->middleware() as $item) {
                    if ($item == 'auth' && ! auth()->check()) {
                        // let user log-in
                        break;
                    }
                    if (strpos($item, 'can:') === 0) {
                        $models = explode(',', substr($item, 4));
                        $permission = array_shift($models);
                        if (! Gate::allows($permission, array_map(fn (string $model) => array_key_exists($model, $parameters) ? $parameters[$model] : $model, $models))) {
                            // If user does not have permission, return the route name and empty URI
                            $uri = '';
                        }
                    }
                }
            } catch (Throwable $e) {
                // If route not found skip it
                continue;
            }
            $transKey = "ig-common::navig.$routeName";
            if (! Lang::has($transKey)) {
                // Check all registered language namespaces for navig translations
                $found = false;
                foreach (app('translator')->getLoader()->namespaces() as $ns => $path) {
                    $nsKey = "$ns::navig.$routeName";
                    if (Lang::has($nsKey)) {
                        $transKey = $nsKey;
                        $found = true;
                        break;
                    }
                }
                if (! $found) {
                    $transKey = "navig.$routeName";
                }
            }
            $parameters = $parameters['data'] ?? $parameters;
            foreach ($parameters as $key => $value) {
                if (Lang::has($transKey . '.' . $value)) {
                    $parameters[$key] = Lang::get($transKey . '.' . $value);
                }
            }
            $translation = trans_choice($transKey, $totalParts - $index - $skipFirst, $parameters);
            $segments[] = [
                'uri' => $uri,
                'translation' => $translation,
            ];
        }

        return $segments;
    }

    /** @param  string  $homeRoute */
    public static function createTitle(string $separator = ' – ', $homeRoute = 'home'): string
    {
        return implode(
            $separator,
            Arr::pluck(array_reverse(self::parseUrlPath($homeRoute)), 'translation')
        );
    }

    /** Whether outgoing mail is caught by Mailpit instead of delivered. */
    public static function isMailCaptured(): bool
    {
        return config('mail.mailers.' . config('mail.default') . '.host') === 'mailpit';
    }

    /** The Mailpit inbox URL for this instance, or null when mail is not captured. */
    public static function mailpitInboxUrl(): ?string
    {
        // A live site must not lead its visitors to other people's emails
        if (! self::isMailCaptured() || EmailRule::isBroken()) {
            return null;
        }
        $url = (string) config('app.url');
        if (config('app.env') === 'local') {
            return parse_url($url, PHP_URL_SCHEME) . '://' . parse_url($url, PHP_URL_HOST) . ':' . config('ig-common.mailpit_port');
        }

        return (string) preg_replace('/^(https?:\/\/)/', '$1mail.', $url);
    }

    public static function getEmailClientLink(): string
    {
        $url = self::mailpitInboxUrl();
        if ($url === null) {
            return '';
        }

        return " <a href=\"$url\">" . __('ig-common::messages.inbox') . '</a>';
    }

    /** Whether a user agent, by default the current request's, belongs to a crawler or a link preview. */
    public static function isBot(?string $userAgent = null): bool
    {
        return (bool) preg_match(
            '/(bot|crawler|spider|facebookexternalhit|Twitterbot|Googlebot|Bingbot|YandexBot|DuckDuckBot|Slurp|Baiduspider|LinkedInBot|WhatsApp|Discordbot|Slackbot|TelegramBot)/i',
            $userAgent ?? request()->userAgent() ?? ''
        );
    }

    public static function verifyRequestSignature(Request $request): bool
    {
        if (! $request->hasHeader('X-Signature') || ! $request->hasHeader('X-Timestamp')) {
            return false;
        }

        $clientTimestamp = (int) $request->header('X-Timestamp');
        $clientSignature = (string) $request->header('X-Signature');
        $appKey = config('app.key');

        // 1. Verify Freshness (Allow +/- 1 minutes for clock drift)
        $diff = Carbon::now()->getTimestamp() - $clientTimestamp;
        if (abs($diff) > 60) {
            return false;
        }

        // 2. Check signature
        $serverSignature = hash_hmac('sha256', (string) $clientTimestamp, $appKey);
        if (! hash_equals($serverSignature, $clientSignature)) {
            return false;
        }

        return true;
    }

    public static function installSeed(): int
    {
        $hash = hash('sha256', config('app.key'));

        return (int) hexdec(substr($hash, 0, 8));
    }
}
