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

    /** Tells the server that the browser has closed a notice; losing it changes nothing on the page. */
    public const NOTICE_CLOSED = 'removeMessageQuietly';

    /** Nobody waits for the answer, so its failure must not replace, reload or flash anything. */
    public static function failsQuietly(Request $request): bool
    {
        $methods = self::calledMethods($request);

        return $methods !== [] && array_diff($methods, [...self::METHODS, self::NOTICE_CLOSED]) === [];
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
