<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use InternetGuru\LaravelCommon\Support\EmailRule;
use Symfony\Component\HttpFoundation\Response;

class RefuseIllegalEmailConfiguration
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.debug') || ! EmailRule::isBroken()) {
            return $next($request);
        }
        $title = __('ig-common::errors.illegal_email');
        $message = __('ig-common::errors.illegal_email_message');

        // Not thrown, as debug mode would dump the exception instead of showing the page
        return $request->expectsJson() && ! $request->hasHeader('X-Livewire')
            ? response()->json(['message' => "{$title}. {$message}"], 500)
            : response()->view('ig-common::errors.page', [
                'locale' => app()->getLocale(),
                'code' => 500,
                'title' => $title,
                'message' => $message,
                'home' => null,
                'refresh' => null,
            ], 500);
    }
}
