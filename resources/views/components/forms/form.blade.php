@props([
    'method' => 'POST',
    'recaptcha' => app(\InternetGuru\LaravelRecaptchaV3\RecaptchaV3::class)->isEnabled(),
    'testid' => null,
])

@php
    if (! isset($attributes['action'])) {
        $testid = 'no-action';
    } elseif (! $testid) {
        try {
            $action = $attributes->get('action');
            $route = Route::getRoutes()->match(request()->create($action, $method));
            $testid = 'external';
            if ($route) {
                $testid = $route->getName() ?: 'unnamed';
            }
        } catch (\Exception $e) {
            // If we can't determine the route, we will use 'external' as a fallback
            $testid = 'external';
        }
    }

    // A Livewire form never sends the field; it takes its token from @recaptchaLivewire
    $recaptcha = $recaptcha && $attributes->whereStartsWith('wire:submit')->isEmpty();
    $recaptchaAction = preg_replace('/[^A-Za-z0-9_\/]/', '_', $testid);
    $recaptchaId = $recaptchaAction . '_' . substr(uniqid(), -6);
@endphp

<form method="{{ $method }}" {{ $attributes }} data-testid="form-{{ $testid }}">
    @csrf
    @if ($recaptcha)
        @recaptchaField($recaptchaAction, $recaptchaId)
        @recaptchaScript($recaptchaAction, $recaptchaId)
    @endif
    {{ $slot }}
</form>
