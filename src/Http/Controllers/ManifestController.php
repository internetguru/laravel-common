<?php

namespace InternetGuru\LaravelCommon\Http\Controllers;

use Illuminate\Http\Request;
use InternetGuru\LaravelCommon\Support\AppManifest;
use Symfony\Component\HttpFoundation\Response;

class ManifestController
{
    public function __invoke(Request $request, AppManifest $manifest): Response
    {
        $locale = $request->route('locale');
        if (is_string($locale)) {
            // Plain, not the error page: its layout may need a session this route does not start
            if (! AppManifest::isAvailableLocale($locale)) {
                return response('', 404);
            }
            app()->setLocale($locale);
        }

        return response()->json(
            $manifest->toArray(),
            200,
            [
                'Content-Type' => 'application/manifest+json',
                'Cache-Control' => $this->cacheControl($request, is_string($locale)),
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    // Shared caches only for a response that names its language and carries no session cookie
    private function cacheControl(Request $request, bool $namesLocale): string
    {
        return $namesLocale && ! $request->hasSession() ? 'public, max-age=3600' : 'private, max-age=3600';
    }
}
