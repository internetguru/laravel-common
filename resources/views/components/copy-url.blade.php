<a
    href="{{ $url }}"
    data-testid="copy-url"
    x-data="{
        url: @js($url),
        error: @js(__('ig-common::layouts.copy_url.error')),
        copied: false,
        async copy() {
            try {
                await navigator.clipboard.writeText(this.url)
                this.copied = true
                setTimeout(() => this.copied = false, 2000)
            } catch (e) {
                console.error(e)
                if (window.Livewire) {
                    window.Livewire.dispatch('ig-message', { type: 'error', message: this.error })
                    return
                }
                window.alert(this.error)
            }
        },
    }"
    x-on:click.prevent="copy()"
    {{ $attributes->merge($iconOnly ? ['title' => __('ig-common::layouts.copy_url.link'), 'class' => 'link-ico-only'] : []) }}
>@if ($icon)<x-ig::icon :name="$icon" x-show="! copied" /><x-ig::icon :name="$copiedIcon" x-show="copied" x-cloak /> @endif<span @class(['visually-hidden' => $iconOnly])>{{ $slot->isNotEmpty() ? $slot : __('ig-common::layouts.copy_url.link') }}</span></a>
