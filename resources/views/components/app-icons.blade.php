@foreach ($favicons as $icon)
    <link rel="icon"{{ $icon }}>
@endforeach
@if ($appleTouchIcon)
    <link rel="apple-touch-icon" href="{{ $appleTouchIcon }}">
@endif
@if ($manifestUrl)
    <link rel="manifest" href="{{ $manifestUrl }}" crossorigin="use-credentials">
@endif
@if ($themeColor)
    <meta name="theme-color" content="{{ $themeColor }}">
@endif
<meta name="apple-mobile-web-app-title" content="{{ $appName }}">
