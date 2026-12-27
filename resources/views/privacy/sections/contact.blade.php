<section data-testid="privacy-contact">
    <h2>@lang('ig-common::privacy.contact.title')</h2>
    <p>@lang('ig-common::privacy.contact.body') @if ($emailProvided)<a href="mailto:{{ $email }}">{{ $email }}</a>@else{{ $email }}@endif</p>
</section>
