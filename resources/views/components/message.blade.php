@props([
    'type',
    'message',
    'class' => '',
])

@php
    $type = $type ?? 'info';
    $variant = $type == 'error' ? 'danger' : $type;
    $label = "ig-common::messages.toast.$variant";
@endphp

<div class="toast ig-toast ig-toast-{{ $variant }} m-3 border-0 {{ $class ?? '' }}"
    data-testid="system-message-{{ $type }}"
    role="alert"
    aria-live="assertive"
    aria-atomic="true"
    data-bs-autohide="{{ $type == 'success' ? 'true' : 'false' }}"
    data-bs-delay="8000">
    @if (trans()->has($label))
        <span class="visually-hidden">{{ __($label) }}</span>
    @endif
    <div class="d-flex">
        <div class="toast-body flex-grow-1">
            {!! $message !!}
        </div>
        <button type="button" class="btn-close btn-close-white toast-close" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
</div>
