@php
    $attributes = $attributes->class([
        'card-row',
        'card-row-grid' => ! $isCarousel,
        'card-row-tinted' => $isTinted,
        'card-row-narrow' => $size === 'narrow',
        'card-row-wide' => $size === 'wide',
        'card-row-centered' => $isCentered,
    ]);

    if ($tints !== []) {
        $attributes = $attributes->style($tints);
    }
@endphp

<div
    {{ $attributes }}
    @if ($isCarousel)
        x-data="cardRow"
        x-on:resize.window.debounce.100="update()"
        x-bind:class="{
            'card-row-shadow-start': overflowing && !atStart,
            'card-row-shadow-end': overflowing && !atEnd,
        }"
    @endif
    role="group"
    aria-label="{{ $label }}"
>
    <div
        class="card-row-track"
        @if ($isCarousel)
            x-ref="track"
            x-on:scroll.passive="onScroll()"
            tabindex="0"
            x-on:keydown.enter="openCard($event)"
            x-on:pointerdown="releaseCard()"
        @endif
    >
        {{ $slot }}

        @if ($isCarousel)
            <template x-for="grip in grips">
                <span
                    class="card-row-grip"
                    aria-hidden="true"
                    x-bind:style="`left: ${grip.left}px; width: ${grip.width}px`"
                    x-on:pointerdown="startDrag($event)"
                    x-on:pointermove="drag($event)"
                    x-on:pointerup="endDrag($event)"
                    x-on:pointercancel="endDrag($event)"
                >
                    <x-ig::icon name="fa-solid fa-ellipsis-vertical" />
                </span>
            </template>
        @endif
    </div>

    @if ($isCarousel)
        <div class="card-row-nav" x-show="overflowing" x-cloak>
            <div class="card-row-dots" aria-hidden="true">
                <template x-for="dot in dotCount" x-bind:key="dot">
                    <button
                        type="button"
                        class="card-row-dot"
                        tabindex="-1"
                        x-bind:class="{ 'active': dot - 1 === activeIndex }"
                        x-on:click="goTo(dot - 1)"
                    ></button>
                </template>
            </div>
            <div class="card-row-btns">
                <button
                    type="button"
                    class="card-row-btn"
                    aria-label="{{ __('ig-common::layouts.card_row.previous') }}"
                    x-bind:disabled="atStart"
                    x-on:click="page(-1)"
                >
                    <x-ig::icon name="fa-solid fa-chevron-left" />
                </button>
                <button
                    type="button"
                    class="card-row-btn"
                    aria-label="{{ __('ig-common::layouts.card_row.next') }}"
                    x-bind:disabled="atEnd"
                    x-on:click="page(1)"
                >
                    <x-ig::icon name="fa-solid fa-chevron-right" />
                </button>
            </div>
        </div>
    @endif
</div>
