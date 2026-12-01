@php
    $link = ' <a href="#">' . e(__('ig-common::layouts.toasts.link')) . '</a>';
@endphp
<div class="toasts">
    <p>{{ __('ig-common::layouts.toasts.intro') }}</p>
    <div class="toast-container position-static">
        {{-- Two messages per type, from the shortest to the longest; every second one ends with a link --}}
        @foreach (['success', 'success', 'error', 'error', 'warning', 'warning', 'info', 'info'] as $index => $type)
            @php($message = e(__('ig-common::layouts.toasts.message.' . ($index + 1))) . ($index % 2 ? $link : ''))
            <x-ig::message :type="$type" message="{!! $message !!}" class="message-item show" />
        @endforeach
    </div>
</div>
