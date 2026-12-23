<button
    x-data="print"
    x-on:click="printElement('{{ $selector }}')"
    {{ $attributes->merge(['class' => $buttonClass]) }}
>
    <x-ig::icon :name="$icon" />{{ $text }}
</button>
