{{-- Self-contained on purpose: a visitor without the pass gets no other file of the application --}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('ig-common::human.title', [], $locale) }}</title>
    <style>
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 1.5rem;
            box-sizing: border-box;
            background: #fff;
            color: #212529;
            font: 1.125rem/1.6 system-ui, sans-serif;
            text-align: center;
        }
        body::before { content: ''; flex: 3; }
        body::after { content: ''; flex: 7; }
        h1 { margin: 0 0 .5rem; font-size: 1.75rem; line-height: 1.3; }
        p { margin: 0 0 1.5rem; }
        a { color: #0a58ca; }
    </style>
</head>
<body>
    <main data-testid="human-check">
        <h1>{{ __('ig-common::human.title', [], $locale) }}</h1>
        <p>{{ __('ig-common::human.message', [], $locale) }}</p>
        <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-action="human-check" data-language="{{ $locale }}" data-theme="light" data-callback="igHumanPassed" data-error-callback="igHumanFailed"></div>
        <p id="failed" role="alert" data-testid="human-check-failed" hidden>
            {{ __('ig-common::human.failed', [], $locale) }}
            <a href="">{{ __('ig-common::human.retry', [], $locale) }}</a>
        </p>
        <noscript><p>{{ __('ig-common::human.no_script', [], $locale) }}</p></noscript>
    </main>
    <script>
        // Turnstile finds its callbacks on window, where const does not put them
        window.igHumanFailed = () => { document.getElementById('failed').hidden = false; };
        window.igHumanPassed = async (token) => {
            try {
                // Back here right after passing means the browser lost the pass, and it would reload forever
                if (Date.now() - Number(sessionStorage.getItem('ig-human-check')) < 10000) {
                    igHumanFailed();
                    return;
                }
                const response = await fetch('/{{ \InternetGuru\LaravelCommon\Http\Middleware\HumanCheck::PATH }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token }),
                });
                if (! response.ok || ! navigator.cookieEnabled) {
                    igHumanFailed();
                    return;
                }
                sessionStorage.setItem('ig-human-check', String(Date.now()));
                @if ($isReloadable)
                    location.reload();
                @else
                    // A reload would ask to resend the form
                    location.replace(location.href.split('#')[0]);
                @endif
            } catch {
                igHumanFailed();
            }
        };
    </script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer onerror="igHumanFailed()"></script>
</body>
</html>
