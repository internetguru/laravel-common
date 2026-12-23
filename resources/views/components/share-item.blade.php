@php
    app(\InternetGuru\LaravelCommon\Support\ShareMenu::class)
        ->addToPage($name, new \Illuminate\Support\HtmlString("<div {$attributes}>{$slot}</div>"), $title);
@endphp
