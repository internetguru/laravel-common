@php
    $long = e(__('ig-common::layouts.toasts.long')) . ' <a href="#">' . e(__('ig-common::layouts.toasts.link')) . '</a>';
@endphp
<div class="toasts">
    <p>{{ __('ig-common::layouts.toasts.intro') }}</p>
    <div class="toast-container position-static">
        @foreach (['success', 'error', 'warning', 'info'] as $type)
            <x-ig::message :type="$type" :message="e(__('ig-common::layouts.toasts.short'))" class="message-item show" />
            <x-ig::message :type="$type" message="{!! $long !!}" class="message-item show" />
        @endforeach
    </div>
</div>
