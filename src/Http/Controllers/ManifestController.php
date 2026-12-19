<?php

namespace InternetGuru\LaravelCommon\Http\Controllers;

use Illuminate\Http\JsonResponse;
use InternetGuru\LaravelCommon\Support\AppManifest;

class ManifestController
{
    public function __invoke(AppManifest $manifest): JsonResponse
    {
        return response()->json(
            $manifest->toArray(),
            200,
            ['Content-Type' => 'application/manifest+json'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
