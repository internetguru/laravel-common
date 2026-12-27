@php
    $demo = (bool) config('app.demo');
    $captured = \InternetGuru\LaravelCommon\Support\Helpers::isMailCaptured();
@endphp

@if ($demo || $captured)
    @php
        // Warn on any mismatch between the demo flag and whether mail is caught.
        $variant = $demo && $captured ? 'info' : 'warning';

        $parts = [];
        if ($demo) {
            $parts[] = __('ig-common::messages.demo.warning');
        }
        if ($captured) {
            $parts[] = __('ig-common::messages.mail.captured', ['url' => \InternetGuru\LaravelCommon\Support\Helpers::mailpitInboxUrl()]);
        } elseif ($demo) {
            $parts[] = __('ig-common::messages.mail.delivered');
        }
    @endphp
    <div class="container-fluid alert alert-{{ $variant }} mb-0 rounded-0" data-testid="demo-info">
        <p class="my-0">
            {!! \Illuminate\Support\Str::inlineMarkdown(implode(' ', $parts)) !!}
        </p>
    </div>
@endif
