{{-- Self-contained on purpose: an error page must not need the layout, session or assets that may be what failed --}}
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @if ($refresh)
        <noscript><meta http-equiv="refresh" content="30"></noscript>
    @endif
    <title>{{ $code }} {{ $title }} – {{ config('app.name') }}</title>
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
        p { margin: 0; }
        a { color: #0a58ca; }
        p + p { margin-top: 1.5rem; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $code }} {{ $title }}</h1>
        <p>{{ $message }}</p>
        @if ($refresh)
            <p>{{ $refresh }}</p>
        @endif
        @if ($home)
            <p><a href="{{ url('/') }}">{{ $home }}</a></p>
        @endif
    </main>
    @if ($refresh)
        <script data-testid="ig-error-refresh">
            // Checking the home page leaves single-use addresses alone; a 4xx there counts once it holds 30 s, past the proxy's 404 while the container restarts
            (() => {
                const key = 'ig-error-refresh:' + location.pathname + location.search;
                const remember = (value) => {
                    try {
                        value ? sessionStorage.setItem(key, value) : sessionStorage.removeItem(key);
                    } catch {}
                };
                let reloadedAt = 0;
                try {
                    reloadedAt = Number(sessionStorage.getItem(key));
                } catch {}
                remember(null);
                // This address failed again right after a reload while the site answers, so its 503 is its own
                if (Date.now() - reloadedAt < 60000) {
                    return;
                }
                const reload = () => {
                    remember(String(Date.now()));
                    location.replace(location.pathname + location.search);
                };
                let status = null;
                let since = 0;
                // The next check waits for this one, so a hung server does not pile them up
                const check = async () => {
                    let response;
                    try {
                        const signal = typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(4000) : undefined;
                        response = await fetch('/', { cache: 'no-store', redirect: 'manual', signal });
                    } catch {
                        status = null;
                        setTimeout(check, 5000);
                        return;
                    }
                    if (response.ok || response.type === 'opaqueredirect') {
                        reload();
                        return;
                    }
                    if (response.status < 400 || response.status >= 500) {
                        status = null;
                    } else if (response.status !== status) {
                        status = response.status;
                        since = Date.now();
                    } else if (Date.now() - since >= 30000) {
                        reload();
                        return;
                    }
                    setTimeout(check, 5000);
                };
                setTimeout(check, 5000);
            })();
        </script>
    @endif
</body>
</html>
