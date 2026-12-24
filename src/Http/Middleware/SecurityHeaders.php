<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SecurityHeaders
{
    /** @var array<string, string> response header => config key under ig-common.security_headers */
    private const HEADERS = [
        'X-Content-Type-Options' => 'x_content_type_options',
        'X-Frame-Options' => 'x_frame_options',
        'Referrer-Policy' => 'referrer_policy',
        'Permissions-Policy' => 'permissions_policy',
    ];

    /** @return SymfonyResponse */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        /** @var array<string, mixed> $config */
        $config = config('ig-common.security_headers', []);

        foreach (self::HEADERS as $name => $key) {
            $this->apply($response, $name, $config[$key] ?? null);
        }

        // HSTS only over TLS; a browser ignores it on a plain request, and sending it there is pointless
        if ($request->secure()) {
            $this->apply($response, 'Strict-Transport-Security', $config['hsts'] ?? null);
        }

        return $response;
    }

    /**
     * Set a baseline header only as a default: never override a value a route, the app or a proxy
     * already set, so an app can opt out per route; ignore a non-string env coercion such as true.
     */
    private function apply(SymfonyResponse $response, string $name, mixed $value): void
    {
        if (is_string($value) && $value !== '' && ! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }
}
