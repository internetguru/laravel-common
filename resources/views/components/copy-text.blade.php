<button
    type="button"
    data-testid="copy-text"
    data-copy-text="{{ $text }}"
    data-copy-error="{{ __('ig-common::layouts.copy_text.error') }}"
    x-data="copyButton"
    x-on:click="copy()"
    {{ $attributes->merge(['class' => ($iconOnly ? 'link-ico-only' : 'btn btn-link') . ' d-print-none', ...($iconOnly ? ['title' => __('ig-common::layouts.copy_text.link')] : [])]) }}
>@include('ig-common::components.partials.copy-label', ['label' => $slot->isNotEmpty() ? $slot : __('ig-common::layouts.copy_text.link')])</button>
