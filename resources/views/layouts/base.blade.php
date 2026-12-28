@props([
    'view',
    'prefix' => 'ig-common::',
    'props' => [],
    'title' => null,
    'description' => null,
    'refresh' => null,
])

@php
    $title = $title ?? __("{$prefix}layouts.$view.title");
    $description = $description ?? __("{$prefix}layouts.$view.description");
@endphp

<h1>{{ $title }}</h1>
@if (filled($description))
    <p class="lead">{{ $description }}</p>
@endif

@include("$prefix$view", $props)
