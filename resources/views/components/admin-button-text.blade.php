@php($user = auth()->user())
@if ($user && method_exists($user, 'isAdmin') && $user->isAdmin())
    @lang('ig-common::layouts.submit-admin')
@else
    {{ $slot }}
@endif
