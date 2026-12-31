{{-- Once a page, as an application may still place both the demo and the read-only notice --}}
@if ($notices)
    @once('ig-mode-info')
        <div class="container-fluid alert alert-{{ $variant }} mb-0 rounded-0" data-testid="demo-info">
            <p class="my-0">
                @foreach ($notices as $testid => $notice)
                    <span data-testid="{{ $testid }}">{!! \Illuminate\Support\Str::inlineMarkdown($notice) !!}</span>
                @endforeach
            </p>
        </div>
    @endonce
@endif
