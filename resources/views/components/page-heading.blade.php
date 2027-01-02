@php
    $description = trim($slot);
    $descriptionBelow = $description !== '' && ($badge === null || ! $tooltip);
    $hasBubble = $description !== '' && $tooltip;
@endphp
@if ($badge instanceof Illuminate\View\ComponentSlot)
    <p class="ig-page-heading-badge" data-testid="page-heading-badge">{{ $badge }}</p>
@elseif ($badge !== null)
    <p class="ig-page-heading-badge">
        @if ($hasBubble)
            <x-ig::label-bubble :text="$badge" :variant="$badgeVariant" :icon="$badgeIcon" :remember="$remember" data-testid="page-heading-badge">{{ $slot }}</x-ig::label-bubble>
        @else
            <x-ig::label :text="$badge" :variant="$badgeVariant" :icon="$badgeIcon" data-testid="page-heading-badge" />
        @endif
    </p>
@endif
<h1{{ $attributes->isEmpty() ? '' : ' ' }}{{ $attributes }}>{{ $heading }}</h1>
@if ($descriptionBelow)
    <p @class(['ig-page-heading-desc', "ig-page-heading-desc-{$descriptionVariant}" => $descriptionVariant !== null]) data-testid="page-heading-desc">{{ $slot }}</p>
@endif
