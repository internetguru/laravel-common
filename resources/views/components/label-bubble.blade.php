{{-- Spans only: a label may stand in a paragraph --}}
<span {{ $attributes->class('ig-label-bubble') }} style="--ig-label-dot: {{ $dotColor }}" @if ($rememberKey !== null) data-remember="{{ $rememberKey }}" @endif x-data="labelBubble{{ $open ? '(true)' : '' }}" x-on:keydown.escape="closeBubble()" x-on:resize.window="fitBubble()">
    <button type="button" @class(['ig-label', 'ig-label-slim' => $slim, 'ig-label-icon' => $icon]) aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="isBubbleOpen" x-on:click="toggleBubble()" x-ref="bubbleToggle">{!! $iconMarkup !!}{{ $text }}</button>
    <span class="ig-label-bubble-body" {{ $open ? '' : 'hidden' }} x-bind:hidden="! isBubbleOpen" x-ref="bubble">
        {{ $slot }}
        <button type="button" class="btn-close ig-label-bubble-close" aria-label="@lang('ig-common::layouts.close')" x-on:click="closeBubble()"></button>
    </span>
</span>
