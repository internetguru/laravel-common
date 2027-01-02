<button
    type="button"
    aria-haspopup="dialog"
    aria-controls="{{ $for }}"
    data-testid="share-button"
    onclick="window.igModal.open(@js($for))"
    {{ $attributes->merge(['class' => $buttonClass]) }}
>@if ($icon)<x-ig::icon :name="$icon" />@endif<span @class(['visually-hidden' => $iconOnly])>{{ $slot->isNotEmpty() ? $slot : $text }}</span></button>
