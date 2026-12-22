<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Http\Request;

/**
 * A Livewire request that only checks whether watched data changed. Its failure is
 * handled by the browser's watch clock, never by flashing an error for the next page.
 */
class WatchRequest
{
    public const METHODS = ['watchRefresh', 'watchCheck', 'watchHasChanged'];

    public static function is(Request $request): bool
    {
        $methods = self::calledMethods($request);

        return $methods !== [] && array_diff($methods, self::METHODS) === [];
    }

    /** Livewire's own calls that run no component method, only sync or re-render. */
    public const MAGIC_ACTIONS = ['$commit', '$refresh', '$set', '$sync'];

    /**
     * @return list<string> the component methods called, an unreadable one as ''
     */
    public static function calledMethods(Request $request): array
    {
        $components = $request->input('components');
        if (! is_array($components)) {
            return [];
        }

        $methods = [];
        foreach ($components as $component) {
            foreach ((array) ($component['calls'] ?? []) as $call) {
                $method = is_array($call) ? ($call['method'] ?? null) : null;
                $methods[] = is_string($method) ? $method : '';
            }
        }

        return array_values(array_diff($methods, self::MAGIC_ACTIONS));
    }
}
