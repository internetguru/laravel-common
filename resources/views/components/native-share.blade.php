<a
    href="{{ $url }}"
    data-testid="native-share"
    @if ($title !== null) data-share-title="{{ $title }}" @endif
    data-share-error="{{ __('ig-common::layouts.native_share.error') }}"
    x-data="nativeShare"
    x-bind:class="{ 'd-none': ! supported }"
    x-on:click.prevent="share()"
    {{ $attributes->class('d-none') }}
>@if ($icon)<x-ig::icon :name="$icon" />@endif{{ $slot->isNotEmpty() ? $slot : __('ig-common::layouts.native_share.link') }}</a>
