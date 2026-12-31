@props(['inactive' => null])
@if ($inactive)
<x-ig::inactive :hint="$inactive" :attributes="$attributes->filter(fn ($value, $name) => $name === 'wire:key' || ! Str::startsWith($name, ['disabled', 'x-bind:disabled', ':disabled', 'x-on:', '@', 'wire:', 'onclick']))->merge(['class' => 'btn btn-primary mt-3'])" data-testid="submit-button">{{ strlen($slot) ? $slot : 'Odeslat' }}</x-ig::inactive>
@else
<button type="submit" {{ $attributes->merge(['class' => 'btn btn-primary mt-3']) }} data-testid="submit-button">
    {{ strlen($slot) ? $slot : 'Odeslat' }}
</button>
@endif
