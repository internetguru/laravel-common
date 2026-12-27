<section data-testid="privacy-data">
    <h2>@lang('ig-common::privacy.data.title')</h2>
    <p>@lang('ig-common::privacy.data.body')</p>
    <ul>
        <li>@lang('ig-common::privacy.data.logs')</li>
        <li>@lang('ig-common::privacy.data.cookies')</li>
        <li>@lang('ig-common::privacy.data.mail', ['days' => config('ig-common.mail_log_days')])</li>
    </ul>
</section>
