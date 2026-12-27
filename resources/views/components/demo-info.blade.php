@php
    $demo = (bool) config('app.demo');
    $local = config('app.env') === 'local';
    $captured = \InternetGuru\LaravelCommon\Support\Helpers::isMailCaptured();
    // Demo and localhost must never send real mail, so capturing is the expected state there.
    $shouldCapture = $demo || $local;
@endphp

@if ($demo || $local || $captured)
    @php
        $variant = $shouldCapture && $captured ? 'info' : 'warning';

        $parts = [];
        if ($demo) {
            $parts[] = __('ig-common::messages.demo.warning');
        }
        if ($local) {
            $parts[] = __('ig-common::messages.mail.local');
        }
        if ($captured) {
            $parts[] = __('ig-common::messages.mail.captured', ['url' => \InternetGuru\LaravelCommon\Support\Helpers::mailpitInboxUrl()]);
        } else {
            $parts[] = __('ig-common::messages.mail.delivered');
        }
    @endphp
    <div class="container-fluid alert alert-{{ $variant }} mb-0 rounded-0" data-testid="demo-info">
        <p class="my-0">
            {!! \Illuminate\Support\Str::inlineMarkdown(implode(' ', $parts)) !!}
        </p>
    </div>
@endif
