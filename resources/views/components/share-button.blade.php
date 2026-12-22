<button
    type="button"
    aria-haspopup="dialog"
    data-testid="share-button"
    onclick="window.igModal.open(@js($for))"
    {{ $attributes->merge(['class' => $buttonClass]) }}
>@if ($icon)<x-ig::icon :name="$icon" />@endif<span @class(['visually-hidden' => $iconOnly])>{{ $slot->isNotEmpty() ? $slot : __('ig-common::layouts.share.link') }}</span></button>
