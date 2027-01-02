@props([
    'type' => 'text',
    'name',
    'id' => null,
    'value',
    'options' => [],
    'useoptionkeys' => false,
    'rows' => 10,
    'disabled' => false,
    'checked' => false,
    'clearable' => true,
    'showError' => true,
    'tooltip' => null,
    'defaultToday' => false,
])

@php
    // Several copies of the same form can share a page - one per row, one per dialog - and
    // only the element id has to tell them apart. It follows the field name unless the
    // caller has something more specific to say.
    $id = $id ?? $name;
    // Other types have nothing to clear. They keep an Alpine scope all the same, which Alpine
    // directives passed to the field may rely on outside a Livewire component.
    $hasClearButton = in_array($type, ['text', 'search', 'email', 'url', 'tel', 'password', 'textarea']);
@endphp

<div
    @class(["mt-3", "form-floating" => $type !== "checkbox"])
    @if($clearable) x-data="{{ $hasClearButton ? 'clearable' : '' }}" @endif
>
    @if ($type === 'textarea')
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            placeholder="{{ $slot }}"
            style="min-height: {{ $rows }}rem; max-height: {{ $rows * 3 }}rem; overflow-y: auto;"
            data-testid="input-{{ $id }}"
            @if ($disabled) disabled @endif
            x-data
            x-init="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'"
            x-on:input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'"
            {{ $attributes->merge(['class' => 'form-control' . ((isset($errors) && $errors->has($name)) ? ' is-invalid' : '')]) }}
        >{{ old($name) ?? $value ?? '' }}</textarea>
    @elseif ($type === 'select')
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            placeholder="{{ $slot }}"
            data-testid="input-{{ $id }}"
            @if ($disabled) disabled @endif
            {{ $attributes->merge(['class' => 'form-control' . ((isset($errors) && $errors->has($name)) ? ' is-invalid' : '')]) }}
        >
            @foreach($options as $key => $option)
                @if (is_array($option))
                    <option value="{{ $option['id'] }}" @if($option['id'] == (old($name) ?? $value ?? '')) selected @endif>{{ $option['name'] }}</option>
                @elseif ($useoptionkeys)
                    <option value="{{ $key }}" @if($key == (old($name) ?? $value ?? '')) selected @endif>{{ $option }}</option>
                @else
                    <option value="{{ $option }}" @if($option == (old($name) ?? $value ?? '')) selected @endif>{{ $option }}</option>
                @endif
            @endforeach
        </select>
        <span class="select-arrow" aria-hidden="true">▼</span>
    @elseif ($type == 'checkbox')
        <label><input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            data-testid="input-{{ $id }}"
            @if (isset($value) && $value !== '') value="{{ $value }}" @endif
            @if (old($name) ?? $checked) checked @endif
            @if ($disabled) disabled @endif
            {{ $attributes->merge(['class' => 'form-check-input me-2' . ((isset($errors) && $errors->has($name)) ? ' is-invalid' : '')]) }}
        />{{ $slot }}@if ($tooltip)@include('ig-common::components.partials.input-tooltip', ['text' => $tooltip])@endif</label>
    @else
        @php
            $autocomplete = match($type) {
                'url', 'tel', 'email' => $type,
                'password' => 'current-password',
                default => 'off',
            };
            $inputValue = old($name) ?? $value ?? '';
            if ($type === 'date' && $defaultToday && (string) $inputValue === '') {
                $inputValue = now()->toDisplayTimezone()->toDateString();
            }
            $isEmptyDate = in_array($type, ['date', 'datetime-local', 'month', 'week', 'time']) && (string) $inputValue === '';
        @endphp
        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            placeholder="{{ $slot }}"
            data-testid="input-{{ $id }}"
            @if ($type !== 'password') value="{{ $inputValue }}" @endif
            @if ($isEmptyDate) data-empty @endif
            @if ($disabled) disabled @endif
            {{ $attributes->merge(['autocomplete' => $autocomplete, 'class' => 'form-control' . ((isset($errors) && $errors->has($name)) ? ' is-invalid' : '')]) }}
        />
    @endif
    @if ($type !== 'hidden')
        @if ($type !== 'checkbox')
            <label for="{{ $id }}">{{ $slot }}@if ($tooltip)@include('ig-common::components.partials.input-tooltip', ['text' => $tooltip])@endif</label>
        @endif
        @if ($showError)
            @error($name)
                {{-- A checkbox sits inside its label, out of reach of Bootstrap's .is-invalid ~ .invalid-feedback --}}
                <span @class(["invalid-feedback", "d-block" => $type === "checkbox"]) role="alert" data-testid="input-error-{{ $id }}">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        @endif
    @endif
</div>
