{{-- Not disabled, as a disabled button gets neither focus nor a tooltip; it submits and does nothing --}}
<button type="button" aria-disabled="true" data-bs-toggle="tooltip" data-bs-title="{{ $hint }}" {{ $attributes->class('ig-inactive') }}>{{ $slot }}<span class="visually-hidden"> ({{ $hint }})</span></button>
