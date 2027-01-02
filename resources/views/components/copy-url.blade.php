<a
    href="{{ $url }}"
    data-testid="copy-url"
    data-copy-text="{{ $url }}"
    data-copy-error="{{ __('ig-common::layouts.copy_url.error') }}"
    x-data="copyButton"
    x-on:click.prevent="copy()"
    {{ $attributes->merge($iconOnly ? ['title' => __('ig-common::layouts.copy_url.link'), 'class' => 'link-ico-only'] : []) }}
>@include('ig-common::components.partials.copy-label', ['label' => $slot->isNotEmpty() ? $slot : __('ig-common::layouts.copy_url.link')])</a>
