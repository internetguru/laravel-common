<span data-testid="share-page">
    @if ($link)
        <a
            href="javascript:void(0)"
            data-testid="share-page-link"
            onclick="window.igModal.open('{{ $id }}'); return false;"
            {{ $attributes->merge(['class' => $icon ? 'link-ico' : '']) }}
        >@if ($icon)<x-ig::icon :name="$icon" />@endif{{ $slot->isNotEmpty() ? $slot : __('ig-common::layouts.share.link') }}</a>
    @endif

    <x-ig::modal :id="$id" :title="$title" :hash="$id" centered data-testid="share-page-modal">
        <div class="d-flex flex-wrap column-gap-4 row-gap-3" data-testid="share-page-items">
            @foreach ($items as $item)
                {{ $item }}
            @endforeach
        </div>
    </x-ig::modal>
</span>
