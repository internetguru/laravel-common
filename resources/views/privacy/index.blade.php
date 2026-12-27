<div class="privacy">
    @foreach (\InternetGuru\LaravelCommon\Support\PrivacyPolicy::sections() as $section)
        @include($section)
    @endforeach
</div>
