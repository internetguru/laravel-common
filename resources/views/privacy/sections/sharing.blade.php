<section data-testid="privacy-sharing">
    <h2>@lang('ig-common::privacy.sharing.title')</h2>
    <p>@lang('ig-common::privacy.sharing.body')</p>
    @if (config('ig-common.human_check.enabled'))
        <p>@lang('ig-common::privacy.sharing.human_check')</p>
    @endif
</section>
