<section data-testid="privacy-sharing">
    <h2>@lang('ig-common::privacy.sharing.title')</h2>
    <p>@lang('ig-common::privacy.sharing.body')</p>
    @if (config('ig-common.human_check.enabled') || (config('ig-common.human_check.in_safe_mode') && app(\InternetGuru\LaravelCommon\Support\Turnstile::class)->hasKeys()))
        <p>@lang('ig-common::privacy.sharing.human_check')</p>
    @endif
</section>
