<span data-testid="share-page">
    @if ($link)
        <a
            href="javascript:void(0)"
            aria-controls="{{ $id }}"
            data-testid="share-page-link"
            onclick="window.igModal.open('{{ $id }}'); return false;"
            {{ $attributes->merge(['class' => $icon ? 'link-ico' : '']) }}
        >@if ($icon)<x-ig::icon :name="$icon" />@endif{{ $slot->isNotEmpty() ? $slot : $linkText }}</a>
    @endif

    <x-ig::modal :id="$id" :title="$title" :hash="$id" title-tag="h2" centered class="ig-share-modal" data-testid="share-page-modal">
        <div class="d-flex flex-wrap column-gap-4 row-gap-3" data-testid="share-page-items">
            @foreach ($items as $name => $item)
                @if (! $loop->first && $isBuiltIn($name) !== $isBuiltIn($previous))
                    <hr class="w-100 my-0">
                @endif
                {{ $item }}
                @php $previous = $name; @endphp
            @endforeach
        </div>
    </x-ig::modal>
</span>
