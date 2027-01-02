@if ($hasFeedback)
    @if ($complaintsEmail)
        <livewire:ig-feedback
            :id="InternetGuru\LaravelCommon\View\Components\Footer::COMPLAINTS_FORM_ID"
            :email="$complaintsEmail"
            :name="$complaintsName"
            :subject="$complaintsSubject"
            :title="$complaintsTitle"
            :description="$complaintsDescription"
            :fields="$complaintsFields"
        />
    @endif

    <livewire:ig-feedback
        :id="InternetGuru\LaravelCommon\View\Components\Footer::FEEDBACK_FORM_ID"
        :email="$feedbackEmail"
        :name="$feedbackName"
        :subject="$feedbackSubject"
        :title="$feedbackTitle"
        :description="$feedbackDescription"
        :fields="$feedbackFields"
    />

    @if ($inquiry)
        <livewire:ig-feedback
            :id="InternetGuru\LaravelCommon\View\Components\Footer::INQUIRY_FORM_ID"
            :email="$inquiryEmail"
            :name="$inquiryName"
            :subject="$inquirySubject"
            :title="$inquiryTitle"
            :description="$inquiryDescription"
            :fields="$inquiryFields"
        />
    @endif
@endif

<footer {{ $attributes->merge(['class' => 'container-fluid']) }} data-testid="footer">
    {{ $slot }}

    <div>
        @if ($langSwitch)
            <x-ig::lang-switch />
        @endif

        <ul class="list-inline ig-footer-tools" data-testid="footer-tools">
            @if ($share)
                <li class="list-inline-item"><x-ig::share-page /></li>
            @endif
            @if (config('ig-common.privacy.enabled'))
                <li class="list-inline-item"><a class="link-ico" href="{{ route('privacy') }}" data-testid="footer-privacy"><x-ig::icon name="fa-regular fa-fw fa-file-lines" />@lang('ig-common::privacy.title')</a></li>
            @endif
            {{-- Resolved at runtime: the ig-feedback components only exist when the optional package is installed --}}
            @if ($hasFeedback)
                @if ($complaintsEmail)
                    <li class="list-inline-item">
                        <x-dynamic-component
                            component="ig-feedback::link"
                            :form-id="InternetGuru\LaravelCommon\View\Components\Footer::COMPLAINTS_FORM_ID"
                            :class="$complaintsIcon ? 'link-ico' : ''"
                        >@if ($complaintsIcon)<x-ig::icon :name="$complaintsIcon" />@endif{{ $complaintsTitle }}</x-dynamic-component>
                    </li>
                @endif
                <li class="list-inline-item">
                    <x-dynamic-component
                        component="ig-feedback::link"
                        :form-id="InternetGuru\LaravelCommon\View\Components\Footer::FEEDBACK_FORM_ID"
                        :class="$feedbackIcon ? 'link-ico' : ''"
                    >@if ($feedbackIcon)<x-ig::icon :name="$feedbackIcon" />@endif{{ $feedbackTitle }}</x-dynamic-component>
                </li>
            @endif
        </ul>

        <ul class="list-inline ig-footer-copy">
            {{-- The inquiry link follows the copyright in the same sentence, so it must not be broken onto its own line. --}}
            <li class="list-inline-item" data-testid="footer-copy"><x-ig::footer-copy />@if ($hasFeedback && $inquiry) <x-dynamic-component
                    component="ig-feedback::link"
                    :form-id="InternetGuru\LaravelCommon\View\Components\Footer::INQUIRY_FORM_ID"
                    data-testid="footer-inquiry-link"
                >{{ $inquiryLink }}</x-dynamic-component>@endif</li>
        </ul>

        @if ($generated)
            <ul class="list-inline" data-testid="footer-generated">
                <li class="list-inline-item">@lang('ig-common::layouts.generated', [
                    'datetime' => \Carbon\Carbon::now()->toDisplayTimezone()->dateTimeForHumans(),
                    'timezone' => config('app.display_timezone'),
                ])</li>
            </ul>
        @endif

        {{-- Google requires the reCAPTCHA branding where the badge is hidden; since laravel-recaptchav3 1.9.1 notice() also says when reCAPTCHA is off --}}
        @php($recaptchaNotice = app(\InternetGuru\LaravelRecaptchaV3\RecaptchaV3::class)->notice())
        @if ($recaptchaNotice !== '')
            <p data-testid="recaptcha-notice">{!! $recaptchaNotice !!}</p>
        @endif
    </div>
</footer>
