{{-- A click is kept from the label around the tooltip, which would otherwise move focus to the field instead of showing it. --}}
<span
    class="input-tooltip"
    tabindex="0"
    role="button"
    aria-label="{{ $text }}"
    data-bs-toggle="tooltip"
    data-bs-title="{{ $text }}"
    x-data
    x-on:click.prevent
><x-ig::icon name="fa-regular fa-circle-question" /></span>
