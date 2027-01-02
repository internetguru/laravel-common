# Laravel Common

> This package provides handy utilities for Laravel applications.

| Branch  | Status | Code Coverage |
| :------------- | :------------- | :------------- |
| Main | ![tests](https://github.com/internetguru/laravel-common/actions/workflows/phpunit.yml/badge.svg?branch=main) | ![coverage](https://raw.githubusercontent.com/internetguru/laravel-common/refs/heads/badges/main-coverage.svg) |

## Table of Contents

- [Installation](#installation)
  - [Vite](#vite)
  - [Request counters](#request-counters)
- [Run Tests Locally](#run-tests-locally)
- [Shared Tests](#shared-tests)
- [Service Providers](#service-providers)
  - [CommonServiceProvider](#commonserviceprovider)
  - [ReadOnlyServiceProvider](#readonlyserviceprovider)
  - [TranslationServiceProvider](#translationserviceprovider)
- [Middleware](#middleware)
  - [CheckPostItemNames](#checkpostitemnames-middleware)
  - [HumanCheck](#humancheck-middleware)
  - [InjectMetaRobots](#injectmetarobots-middleware)
  - [InjectUmamiScript](#injectumamiscript-middleware)
  - [PreventDuplicateSubmissions](#preventduplicatesubmissions-middleware)
  - [ReportImageProblems](#reportimageproblems-middleware)
  - [SecurityHeaders](#securityheaders-middleware)
  - [SetAppLocale](#setapplocale-middleware)
  - [SetPrevPage](#setprevpage-middleware)
  - [ThrottleRequests](#throttlerequests-middleware)
  - [TimezoneMiddleware](#timezonemiddleware)
  - [VerifyCsrfToken](#verifycsrftoken)
- [Safe Mode](#safe-mode)
- [Sanitization](#sanitization)
- [Helper Methods](#helper-methods)
- [Helper Macros](#helper-macros)
- [Blade Components](#blade-components)
  - [Icon](#icon-blade-component)
  - [App Icons](#app-icons-blade-component)
  - [Breadcrumb](#breadcrumb-blade-component)
  - [System Messages (Livewire)](#system-messages-livewire-component)
  - [Form & Inputs](#form-blade-components)
  - [Language Switch](#language-switch-blade-component)
  - [Print Button](#print-button-blade-component)
  - [Footer Copy](#footer-copy-blade-component)
  - [Footer](#footer-blade-component)
  - [Modal](#modal-blade-component)
  - [Share Page](#share-page-blade-component)
  - [Share Button](#share-button-blade-component)
  - [Native Share](#native-share-blade-component)
  - [Inactive](#inactive-blade-component)
  - [Copy URL](#copy-url-blade-component)
  - [Copy Text](#copy-text-blade-component)
  - [Card](#card-blade-component)
  - [Card Row](#card-row-blade-component)
  - [Tag Cloud](#tag-cloud-blade-component)
  - [Label](#label-blade-component)
  - [Label Bubble](#label-bubble-blade-component)
  - [Page Heading](#page-heading-blade-component)
  - [Email Configuration](#email-configuration)
  - [Mode Info](#mode-info-blade-component)
  - [Notice Bar](#notice-bar-blade-component)
  - [Notice Styles](#notice-styles)
  - [Email Feedback](#email-feedback-blade-component)
  - [Editable](#editable-blade-component)
  - [Association History](#association-history-blade-component)
  - [Component Signatures](#component-signatures-blade-component)
- [Casts](#casts)
  - [CarbonIntervalCast](#carbonintervalcast)
  - [E164PhoneCast](#e164phonecast)
- [Phone Numbers](#phone-numbers)
- [Keeping Pages Current](#keeping-pages-current)
  - [WatchesForChanges Trait](#watchesforchanges-trait)
  - [Page Watch](#page-watch)
- [Traits](#traits)
  - [HasUuid32 Trait](#hasuuid32-trait)
  - [HasUuid32Key Trait](#hasuuid32key-trait)
  - [Uuid32 Support Class](#uuid32-support-class)
- [Rules](#rules)
  - [Uuid32 Validation Rule](#uuid32-validation-rule)
  - [Phone Validation Rule](#phone-validation-rule)
- [Services](#services)
  - [GeolocationService](#geolocationservice)
- [Notifications](#notifications)
  - [BaseNotification](#basenotification)
  - [MailMessage](#mailmessage)
  - [Mail Logging](#mail-logging)
- [Exception Handling](#exception-handling)
- [Logging](#logging)
  - [JsonDailyLogger](#jsondailylogger)
- [Localization](#localization)
- [Publishing Assets](#publishing-assets)

## Installation

You can install the package via Composer:

```bash
composer require internetguru/laravel-common
```

The `CommonServiceProvider` is auto-discovered via `composer.json` `extra.laravel.providers`. No manual registration is needed for the core provider.

### Vite

Register the dev watch plugin in the application's `vite.config.js`:

```js
import igDevWatch from './vendor/internetguru/laravel-common/resources/js/vite-dev-watch.js';

plugins: [laravel({ ... }), igDevWatch()],
```

The dev server then skips what it never bundles: `vendor/` apart from the Internet Guru packages, and `storage/framework` and `storage/logs`. Watching them uses up the Linux limit on watched files that every application on the machine shares. A build never loads the plugin.

Pages load their styles and scripts from the address in `APP_WWW` of the local `.env`, or from `localhost` without it, so they also work on a phone in the same network. An application needs no `server` block for that; its own `server.hmr.host` still wins.

### Request counters

The package counts every web request (see [`ThrottleRequests`](#throttlerequests-middleware)). Keep the counts in files by adding the store to the application's `config/cache.php`:

```php
'limiter' => env('CACHE_LIMITER', 'file'),
```

Without it they go to the default store. Laravel's `database` store keeps their expired rows, and `octane` counts in each worker separately on FrankenPHP, so the limits are looser than set. An application on several servers needs a store they share, such as Redis.

Set `<env name="CACHE_LIMITER" value="array"/>` in `phpunit.xml`, so that counts do not carry over between test runs.

## Run Tests Locally

To run the tests manually, you can use the following command:

```sh
./test.sh
```

It runs the JavaScript tests (Vitest, `tests/js`) and then the PHPUnit tests in Docker. To run only the JavaScript tests, use `npm test`.

## Shared Tests

The package ships [Pest](https://pestphp.com/) tests that every application built on it should pass. Register them from one test file, e.g. `tests/Feature/CommonTest.php`:

```php
use InternetGuru\LaravelCommon\Testing\CommonTests;

CommonTests::register(languages: ['en', 'cs'], demo: false, subpage: '/login');
```

They are HTTP tests and run with the application's `TestCase`.

| Option | Default | Description |
| --- | --- | --- |
| `languages` | `['en', 'cs']` | The languages the switch offers; the switch tests are skipped for a single language. |
| `demo` | `false` | Expect the demo banner. |
| `subpage` | `'/login'` | A page one breadcrumb level below the homepage; `null` skips the check. |
| `breadcrumb` | `true` | `false` skips the breadcrumb tests, for a site designed without one. |
| `privacy` | `true` | Asserts a visible footer privacy link; pass `false` for an application with no public `/privacy` page. |

| Group | What is tested |
| --- | --- |
| layout | `header`, `main` and `footer`; the `charset`, `viewport` and CSRF meta tags; a title; `<html lang>`; one `h1`; the messages wrapper. |
| breadcrumb | The last item is active; a subpage adds an item. |
| language switch | Every language is offered and the current one highlighted; `?lang=` switches the page and the next one keeps it. |
| error pages | The error index; 401, 403, 404, 500 and 503 with their status and `h1`; 404 for an unknown code or page. |
| i18n pages | `/i18n` and its subpages render. |
| toast page | `/toasts` shows two toasts of each type. |
| vite config | `vite.config.js` registers the dev watch plugin (see [Vite](#vite)); skipped without a `vite.config.js`. |
| demo mode | The demo banner. |

## Service Providers

### CommonServiceProvider

Auto-registered via package discovery. It provides:

- Custom [exception handler](#exception-handling) registration.
- Loading of package routes, views (`ig-common` namespace), translations, and Blade components (`ig` namespace).
- Registration of the [Livewire Messages](#system-messages-livewire-component) component.
- Listener for [mail logging](#mail-logging) (`NotificationSent` event).
- Registration of the [`uuid32` validation rule](#uuid32-validation-rule).
- Registration of all [helper macros](#helper-macros) (String, Number, Carbon, Schema).
- Automatic registration of all [middleware](#middleware) into the `web` middleware group.
- Queue connection safety check — throws an exception at boot if the queue connection is set to `sync` (except during unit tests).
- SQLite defaults — every `sqlite` connection that leaves them unset gets `busy_timeout` 5000, `journal_mode` `wal` and `transaction_mode` `IMMEDIATE` (`DEFERRED`, the Laravel skeleton default, counts as unset), so concurrent writers wait for the lock instead of failing with `database is locked`. They are not applied while unit tests run. Set a value in the connection to keep your own, or `IG_SQLITE_DEFAULTS=false` to leave all of them alone.
- SQLite check — `ig-common:check-database` runs every hour with the scheduler and logs the error `Database is damaged` when `PRAGMA integrity_check` on the default connection finds damage. Other databases are not checked.
- Masked query values — every connection in `database.connections` gets `mask_bindings_in_exception_messages`, so the SQL in a failed query's exception message, and in the log, shows `?` in place of each value, such as an email address, a PIN or a token. The database's own error text is left as it is, and MySQL or PostgreSQL may quote a value there, e.g. `Duplicate entry '…'`. It overrides `DB_MASK_BINDINGS`, is off while unit tests run, and does not reach a connection added at runtime. Set `IG_MASK_QUERY_BINDINGS=false` to keep the values, e.g. for local debugging.

### ReadOnlyServiceProvider

> Intercepts all write database queries and throws `DbReadOnlyException` when `config('app.readonly')` is `true`.

Read-only operations (`SELECT`, `SHOW`, `DESCRIBE`, `EXPLAIN`, `PRAGMA`) are always allowed. Queries targeting `sessions`, `pin_logins`, `mail_logs`, `users`, and `socialites` tables are whitelisted.

To use, register the provider in your `config/app.php`:

```php
'providers' => ServiceProvider::defaultProviders()->merge([
    InternetGuru\LaravelCommon\ReadOnlyServiceProvider::class,
])->toArray(),
```

Then set `readonly` to `true` in `config/app.php` (or via environment variable) to activate read-only mode.

### TranslationServiceProvider

> Logs missing translations and translation variables in the current language. Throws an exception when not in production environment. In debug mode, checks all available languages.

- **Logs warning** when a translation key is missing or a variable required in a translation string is not provided.
- **Checks all languages** in debug mode from all available locales.
- **Throws exception** `InternetGuru\LaravelCommon\Exceptions\TranslatorException` instead of logging when the app is not in production mode.

To use the provider, replace the default `TranslationServiceProvider` in `config/app.php`:

```php
use Illuminate\Support\ServiceProvider;

'providers' => ServiceProvider::defaultProviders()->replace([
    Illuminate\Translation\TranslationServiceProvider::class => InternetGuru\LaravelCommon\TranslationServiceProvider::class,
])->toArray(),
```

## Middleware

All middleware listed below is automatically registered in the `web` middleware group by the `CommonServiceProvider`. No manual registration is needed.

To bypass a specific middleware on a route, use the `withoutMiddleware` method:

```php
Route::get('/example', ExampleController::class)
    ->withoutMiddleware(\InternetGuru\LaravelCommon\Http\Middleware\PreventDuplicateSubmissions::class);
```

### `CheckPostItemNames` Middleware

> Checks for invalid POST parameter names containing dots `"."`. Helps prevent issues with Laravel's input handling. Throws an exception in non-production environments and logs a warning in production.

Example:

- When a POST request contains parameter names with dots:

    ```http
    POST /submit-form
    Content-Type: application/x-www-form-urlencoded

    username=johndoe&user.email=johndoe@example.com
    ```

- **In Non-Production Environments**: The middleware will throw an HTTP 400 exception:

  ```
  Invalid POST parameter names containing dots: user.email
  ```

- **In Production Environment**: The middleware will log a warning:

  ```
  [WARNING] Invalid POST parameter names containing dots: user.email
  ```

### `InjectMetaRobots` Middleware

> Automatically injects a `<meta name="robots">` tag into HTML responses before `</head>` when `META_ROBOTS` is set.

Set the following environment variable to enable:

| Variable | Description | Default |
| --- | --- | --- |
| `META_ROBOTS` | Robots directive (e.g. `noindex`, `noindex,nofollow`). | `null` (disabled) |

Example `.env`:

```dotenv
META_ROBOTS=noindex,nofollow
```

The injected tag:

```html
<meta name="robots" content="noindex,nofollow"/>
```

### `InjectUmamiScript` Middleware

> Automatically injects the [Umami](https://umami.is/) analytics tracking script into HTML responses when `UMAMI_WEBSITE_ID` is set.

The script is injected before the closing `</head>` tag. Set the following environment variables to enable:

| Variable | Description | Default |
| --- | --- | --- |
| `UMAMI_WEBSITE_ID` | Your Umami website ID (required to enable tracking). | `''` (disabled) |
| `UMAMI_SRC` | URL to the Umami tracking script. | `https://umami.internetguru.io/script.js` |
| `UMAMI_IDENTIFY` | Send user identity data (`id`, `user_type`, optional `user_role`) on page load. | `true` |
| `UMAMI_IDENTIFY_HASH` | Hash the user ID with SHA-256 before sending. | `false` |

Example `.env`:

```dotenv
UMAMI_WEBSITE_ID=0d38f931-afdc-4a99-a913-5c601fc95629
```

The injected script:

```html
<script defer src="https://umami.internetguru.io/script.js" data-website-id="0d38f931-afdc-4a99-a913-5c601fc95629"></script>
```

### `LogRequest` Middleware

> Logs `Incoming request` at the `debug` level for every request except GETs, when turned on with `IG_LOG_REQUESTS=true`. Livewire requests that only refresh components (polls, refreshes on focus) are not logged.

It is off by default: the line carries no request input, so it repeats the web server's access log. Log what happened instead, as an audit line such as `Log::info('Order paid', ['order' => $order->id])`. An application that has its own copy of this middleware should remove it.

### `PreventDuplicateSubmissions` Middleware

> Prevents duplicate POST form submissions by caching a hashed request fingerprint (IP, account or session, path, input minus reCAPTCHA). Livewire update requests are excluded.

- **In the page:** the package script (`ig::common-js`) ignores a second submit of a POST form for 10 seconds or until the page changes, and shows its submit buttons as disabled meanwhile, so a double click sends the form once and the person sees its result. Forms with another `target`, and forms another script stopped, are left alone.
- **On the server:** an identical submission within 3 seconds goes back without a word; after that it goes back with its input and "Please wait between form resubmissions." for 5 seconds when signed in and 30 seconds as a guest (`ig-common.duplicate_submissions`).
- **Failures do not count:** a submission answered with an error status or sent back with validation errors is forgotten, so it can be retried at once.

### `ReportImageProblems` Middleware

> Checks every `<img>` on an HTML page for both dimensions and an alt.

| Problem | Severity | Log level |
| :-- | :-- | :-- |
| a local photo (`jpg`, `png`, `webp`, `gif`, `avif`) not served by laravel-images | critical | `error` |
| `width` or `height` missing | severe | `warning` |
| `alt` missing | medium | `notice` |
| `alt=""` | low | `info` |

- Each page logs one `Image problems` line with its URL and the problems per image `src`, at the level of the most severe. The same problems on the same page are logged at most once a day.
- In debug mode the images are also outlined: critical double red, severe solid red, medium solid orange, low dotted orange. Hovering one shows its problems unless it has a title of its own.
- An attribute bound in the browser (`:alt`, `x-bind:width`) counts as present.
- The critical check runs only where laravel-images is installed. It covers photos bundled by Vite (`Vite::asset()`) too, and skips SVGs, other hosts and `data:` URIs.
- `/image-check` shows one image of each kind, as a quick look at the outlines; not in production.
- Turn it off with `IG_IMAGE_WARNINGS=false`.

### `SecurityHeaders` Middleware

> Sets baseline security headers on every web response.

- Registered in the `web` group, so every response (including the 404 fallback page) carries the headers. Sent:

| Header | Default | Config key |
| :-- | :-- | :-- |
| `X-Content-Type-Options` | `nosniff` | `x_content_type_options` |
| `X-Frame-Options` | `SAMEORIGIN` | `x_frame_options` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | `referrer_policy` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | `permissions_policy` |
| `Strict-Transport-Security` | `max-age=31536000` (HTTPS only) | `hsts` |

- Values live under `ig-common.security_headers` (env: `IG_HEADER_NOSNIFF`, `IG_HEADER_FRAME_OPTIONS`, `IG_HEADER_REFERRER_POLICY`, `IG_HEADER_PERMISSIONS_POLICY`, `IG_HEADER_HSTS`). Set a value to `null` or `''` to drop that header — for example `x_frame_options` when the app is embedded in a third-party iframe.
- `Permissions-Policy` denies the camera, microphone and geolocation by default. An app that uses one of them allows it instead of dropping the header — app-wide via `IG_HEADER_PERMISSIONS_POLICY` (for example `camera=(self), microphone=(), geolocation=()`), or on just the routes that need it by setting the header there (the middleware is set-if-absent, so it leaves a route's own value alone).
- HSTS is sent only over HTTPS. The default omits `includeSubDomains`, since it is cached for the full `max-age` and would force every sibling subdomain onto HTTPS; add it only where every subdomain is served over TLS.
- A Content-Security-Policy is deliberately not set here; add one per application (report-only first), as its directives depend on the app's inline scripts.

### `SetAppLocale` Middleware

> Picks the locale for each request and serves languages on domains of their own. Unlike the middleware above, it is not registered automatically; an application with laravel-user registers laravel-user's subclass instead.

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [\InternetGuru\LaravelCommon\Http\Middleware\SetAppLocale::class]);
})
```

It needs the session. To translate pages outside the `web` group too, such as error pages, prepend it globally together with the session middleware it needs, and take those out of the `web` group so they do not run twice.

The languages offered are the keys of `config('languages')`, which the application provides in `config/languages.php` (`'cs' => 'Česky'`, …). The locale comes from, in this order:

1. The `?lang=` query parameter, which is then kept in the session and dropped from the URL.
2. A preferred locale of a subclass, see below.
3. The session.
4. The `locale` cookie, which a `?lang=` choice sets for `IG_LOCALE_COOKIE_DAYS` days (30 by default, `0` turns it off). A detected language is never stored in it.
5. The browser's `Accept-Language`; Slovak falls back to Czech when only Czech is offered.
6. `app.locale`.

Map languages to domains of their own with `LANG_DOMAINS` (`ig-common.lang_domains`):

```env
LANG_DOMAINS=cs:example.cz,da:example.dk
```

- A request on a language domain always gets that domain's language.
- Choosing a language with a domain of its own redirects there; choosing one without a domain while on a language domain redirects to `app.www`.

A subclass can put a locale ahead of the session by overriding `preferredLocale()`, and keep a chosen one beyond it by overriding `rememberLocale($lang)`; laravel-user does both with the signed-in user's `lang` column.

### `HumanCheck` Middleware

> Lets in only people: a browser without a pass gets a check page with a 403 instead of any address, and opens the address it wanted once it passes [Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/).

- **Turn it on** with `IG_HUMAN_CHECK=true`, `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`. Without the keys it lets nobody in and logs an error. It also hides the site from search engines and link previews.
- It runs globally, before routing, so unknown addresses are covered too. Files the web server serves from `public/` are not.
- **The pass** is an encrypted cookie for `IG_HUMAN_CHECK_MINUTES` (1440), valid for one host and one browser. Forms and Livewire requests of a page already open work for the same time again after it expires. It allows `IG_HUMAN_CHECK_REQUESTS` (300) requests a minute.
- **Let through:** path patterns in `human_check.except` (`orders/*/status`, not route names), such as payment notifications and pages a gateway returns the customer to by POST, which comes without the pass, and addresses in `IG_HUMAN_CHECK_ALLOW_IPS`, such as monitoring (comma separated). The web app manifest is always open.
- **When Cloudflare is down** nobody new gets in; `IG_HUMAN_CHECK=false` opens the site.
- **Try it locally** with [Cloudflare's test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/). Never deploy them, they let everyone in.

### `SetPrevPage` Middleware

> Tracks the current and previous page URLs in the session for GET requests. Used internally by the exception handler to redirect users back to meaningful pages on errors.

Ignores AJAX requests and image (`img/*`) requests. Prevents tracking the same URL consecutively.

### `ThrottleRequests` Middleware

> Counts every request against a per-minute budget, per account for a signed-in user and per address for a guest, and refuses it with 429 once the budget is spent.

- **`read`** counts page views and Livewire requests that only sync or re-render (`$commit`, `$refresh`, `$set`, `$sync`); **`write`** counts form submissions, PUT, PATCH and DELETE, and Livewire requests that call a component method. A request counts as Livewire only when it is a POST to Livewire's update route. The background change checks of `<x-ig::watch />` and `<x-ig::page-watch />` never count.
- **Mode** (`IG_THROTTLE_MODE`): `enforce` (the default) refuses; `log` refuses no one, to calibrate the limits from real traffic; both log `Request throttled` once per counter and window; `off` counts nothing. Any other value, an empty one included, throws an exception. Off in unit tests: a test switches it on with `config(['ig-common.throttle.mode' => 'enforce'])`.
- **Limits** per minute: `read` 120 and `write` 60, the same for a guest and a signed-in user, each with a counter of their own (`IG_THROTTLE_READ_GUEST`, `IG_THROTTLE_READ_USER`, `IG_THROTTLE_WRITE_GUEST`, `IG_THROTTLE_WRITE_USER`). They are a backstop against scripts, set well above what a person does.
- **`except`** lists route names or paths that never count, such as payment webhooks and gateway callbacks.
- **Named budgets** limit a page or a value more strictly. Declare one under `throttle.budgets`; an application's `throttle` keys are merged into the package's, so the rest keeps its defaults. Its routes spend from it, and so does code through `Throttle::exceeded()`, which counts one attempt and tells whether the budget is spent and enforced. A named budget follows the global mode unless it sets its own, so a strict limit can enforce while `read` and `write` still only log; a global `off` switches every budget off, including in unit tests. The names `read` and `write` are taken, and a name must not contain a dot.

```php
// config/ig-common.php
'throttle' => [
    'budgets' => [
        'gift-card-lookup' => ['limit' => 30, 'per' => 60, 'routes' => ['voucher.show', 'voucher.svg'], 'mode' => 'enforce'],
    ],
],

// a typed code spends from the same budget as opening the page
if (Throttle::exceeded('gift-card-lookup')) {
    // refuse
}
```

  Code that calls `Throttle::exceeded()` on a route the budget already lists spends twice per request.
- **Shared budgets:** a named budget with `'scope' => 'shared'` has one counter for the whole application, so spreading requests over many addresses does not get around it. One visitor can spend it for everyone, so answer a spent one with an extra check, such as reCAPTCHA, rather than a refusal, and give it no `routes`.
- **Counting only failures:** `Throttle::hit('name')` records an attempt, and `Throttle::isSpent('name')` tells whether the budget is spent and enforced without counting one. `hit()` counts under a lock where the cache store supports it, and logs `Request throttled` once per window when the limit is reached.

```php
// 'budgets' => ['code-failed' => ['limit' => 30, 'per' => 3600, 'scope' => 'shared', 'mode' => 'enforce']]
if (Throttle::isSpent('code-failed')) {
    // ask for reCAPTCHA
}
if (! $valid) {
    Throttle::hit('code-failed');
}
```

- **Exemptions:** register a closure once at boot to let some requests past a budget, e.g. staff past a lookup budget. It gets the request and the budget name; keep it free of request state of its own, since it lives as long as the worker.

```php
Throttle::exemptUsing(fn (Request $request, string $budget): bool => $budget === 'gift-card-lookup' && $request->user()?->isOperatorPlus());
```

- **Refused:** a page view and a Livewire request get the 429 error page, a form goes back with the error and its input, JSON gets a 429 message; each with `Retry-After`. The middleware runs before the package's others, so a refused form takes no slot in the duplicate check. A route's own `throttle:` middleware still applies on top.
- **Counters** live in the `cache.limiter` store, the default cache store unless set. The file store deletes an expired entry only when it reads it again, so the package schedules `ig-common:prune-file-cache` hourly to delete expired entries from that store, and visitors' locations an older version stored forever, which needs the scheduler running; it does nothing for other stores. On a very busy public site a database or redis `cache.limiter` store is cheaper than files.
- Guests are counted by address, and those on IPv6 by their /64 network, since one connection holds all of its addresses. `Throttle::guestAddress($request)` returns what is counted, for a limiter of your own; Laravel's `throttle:` middleware still counts single addresses. The address comes from `$request->ip()`, so the proxy in front of the application must set `X-Forwarded-For` itself, or a guest picks a fresh address for every request.

### `TimezoneMiddleware`

> Detects the user's timezone via IP geolocation and stores it in the session as `display_timezone`.

Uses the [GeolocationService](#geolocationservice) to resolve the IP address. Falls back to `config('geoip.default_location.timezone')` on failure. Resolves only once per session.

### `VerifyCsrfToken`

> Extends Laravel's CSRF verification with HMAC-based request signature verification. Requests containing a valid `X-Signature` and `X-Timestamp` header pair bypass CSRF checks. Livewire routes are also excluded by default.

The signature is validated using the app key with a 60-second freshness window.

It takes the place of Laravel's own CSRF check in the `web` group (`ValidateCsrfToken`, `PreventRequestForgery` or `VerifyCsrfToken`), which would reject the signed requests it lets through. An application's own subclass in the group stays, with its exceptions.

## Safe Mode

> Restricts the application while it is under attack or being abused: its users keep working, and what is open to strangers gets stricter.

```bash
php artisan ig:safe on                              # until it is turned off
php artisan ig:safe on --for=2h                     # m, h or d
php artisan ig:safe on --until="2027-01-02 08:00"   # in UTC
php artisan ig:safe off
php artisan ig:safe                                 # tells whether it is on
```

- **The switch** is the file `storage/framework/cache/ig-safe`, so neither clearing the cache nor a deployment that keeps `storage` ends it, and it works in read-only mode. It applies from the next request. The containers of an application, including the queue, must share the `storage` directory; with several servers, run the command on each.
- **Automatic:** `IG_SAFE_AUTO` (config `ig-common.safe.auto`) says what signs of an attack do: `on` turns safe mode on for an hour, `log`, the default, only logs `Safe mode would have turned on` with the reason, once an hour, and `off` does not look for them. Safe mode that is already on is never changed. After a person turns it off, nothing turns it on for the rest of the hour. Any of these is a sign:
  - `shared-limits`: two throttle budgets with `'scope' => 'shared'`, such as those of sign-in PINs, run out within an hour. A budget named after another with a suffix, such as `pin-login-sent-new` and `pin-login-sent`, is part of it, so the two count as one.
  - `blocked-visitors`: a limit refuses more than 100 different visitors in the same ten minutes.
  - `recaptcha`: reCAPTCHA refuses more than half of at least 50 different visitors in the same ten minutes, each counted by the first check, with laravel-recaptchav3 1.13 or later.
- **Log:** each change is a warning, `Safe mode turned on` with its `until` and, when automatic, its `reason`, or `Safe mode turned off`. Reaching the end is not logged.
- **In tests**, turn it on with `config(['ig-common.safe.enabled' => true])`, which works nowhere else.
- **In code**, ask `SafeMode::active()` at the time of use, not at boot.
- **Throttling:** what is only logged is enforced (`off` stays off), and every limit becomes `min(limit, max(limit / 2 rounded up, floor))`. The floor is what a real visitor or a shared office needs: `read` 60, `write` 30, and `'floor' => 10` in a named budget, 0 by default. Laravel's own `throttle:` limits do not change.
- **Emails:** list the notifications still mailed in `ig-common.safe.essential_notifications`, by class or interface. The rest is dropped, not sent later, and logged as `Email not sent in safe mode`. Without a list nothing is held back. Notifications implementing `EssentialNotification`, such as sign-in PINs, are always mailed.
- **Human check:** `IG_HUMAN_CHECK_IN_SAFE_MODE=true` turns on [`HumanCheck`](#humancheck-middleware) while safe mode is on, if its keys are set. List payment notifications in `human_check.except` first.
- **Notice:** [`<x-ig::mode-info />`](#mode-info-blade-component) tells visitors.
- It runs together with read-only mode; each restriction applies.
- laravel-recaptchav3, laravel-user, laravel-model-browser and laravel-feedback adjust on their own; see their READMEs.

## Sanitization

> Normalizes input before it is validated, driven by what a value is rather than by where it was submitted from. One registration covers controllers, Livewire components and bare `validator()` calls - no per-call-site opt-in, and no Form Requests required.

Both `$request->validate()` and a Livewire component's `$this->validate()` reach `Illuminate\Validation\Factory::resolve()`, and the `CommonServiceProvider` claims its resolver. Everything below follows from that single hook.

```php
// Controller - the email is normalized in the validated array *and* in the request
$validated = $request->validate(['email' => 'required|email']);
$validated['email'];        // "foo@example.com"
$request->input('email');   // "foo@example.com"
```

```php
// Livewire - the property itself is rewritten, which is what the component reads next
public string $email = '  Fóo@Example.COM  ';

$this->validate(['email' => 'required|email']);

$this->email;               // "foo@example.com"
```

### How a value is typed

Configuration lives in `config/ig-common.php` under `sanitize`, in two maps:

- **`pipelines`** names sequences of operations. A bare pipeline name used inside another pipeline expands in place, so `base` composes into the rest.
- **`types`** says what a value is. A key is either a **field name** (exact or a glob such as `*_email`) or a **validation rule name / rule class FQN** (`numeric`, `Uuid32::class`). Its value is always a pipeline name.

Resolution order for each string value, first match wins:

1. `sanitize.except` - untouched, and never reported
2. a map passed at the call site, or declared earlier in the request by the [`SanitizesInput`](#sanitizesinput-trait) trait
3. `types` matched as a **field name**
4. `types` matched as a **validation rule**
5. nothing matched - see [Unmapped input](#unmapped-input)

Field names are matched segment by segment, from the deepest outwards, so the innermost name that means something wins: `items.3.to_email` is typed by `to_email`, while `recipients.jan@example.com` falls back to `recipients` because its own key is an address rather than a name. Each segment is normalized with `Str::snake()` and lowercased, so one entry covers the camelCase spelling Livewire properties use and the snake_case one request fields use: `toEmail`, `to_email` and `items.0.to_email` all match `*_email`.

Names are matched before rules because a name is usually more specific - `last_name` and `note` are both `string|max:255`, and only the name separates a person's name from free text.

### What is never touched

- **`sanitize.except`** - matched on the whole path or on any segment, so `password` also covers `user.password`. It ships with the password fields plus `_token`, `_method`, `_previous` and `g-recaptcha-response`: machine-generated values that carry a signature or address the framework itself, where normalizing can only break them.
- **`sanitize.except_paths`** - whole requests, as path patterns for `$request->is()`. It ships with `_debugbar/*`: the debugbar validates its own machine values, such as `?type=js` for its scripts, and reporting them as unmapped would keep it from loading.
- **`#[Locked]` Livewire properties** - a locked property cannot be written by the client, so it holds what the server put there. Sanitizing it would rewrite the application's own configuration, and reporting it would bury the fields that really do come from a form. `laravel-model-browser` alone carries sixteen locked properties against four writable ones.
- **Anything that is not a string** - arrays are walked into, and everything else passes through.

### Operations

| Operation | Effect |
| --- | --- |
| `trim` | `Str::trim()` - unicode-aware, unlike `trim()`. |
| `strip_invisible` | Drops C0/C1 control characters (keeping tab and newline), zero-width characters, the BOM, the soft hyphen, and the `U+202A`-`U+202E` bidi overrides used for display spoofing. |
| `normalize_newlines` | `CRLF`/`CR` to `LF`, and runs of blank lines to one. |
| `collapse_spaces` | Runs of *horizontal* whitespace to one space, and horizontal whitespace next to a newline dropped. Line breaks survive. |
| `squish` | `Str::squish()` - collapses *all* whitespace including newlines, then trims. For values known to be single-line. |
| `lower` / `upper` | `Str::lower()` / `Str::upper()`. |
| `ascii` | Folds to ASCII with ICU's `Any-Latin; Latin-ASCII` when the `intl` extension is available, falling back to `Str::ascii()`. |
| `digits` | Keeps `0-9`. |
| `keep:<class>` / `strip:<class>` | Whitelist / blacklist by character class; the text after `:` is spliced into `/[…]/u`. A slash in the class does not need escaping. |
| `normalize_list` | Comma-separated value to one space after each comma, empty entries dropped. |
| `max:<n>` | Hard cut at `<n>` characters. |
| `nullify` | Empty string to `null` - the `ConvertEmptyStringsToNull` equivalent Livewire never gets. |

Anything else in a pipeline is treated as a callable or an invokable class resolved from the container, which is how an app adds behaviour without registering anything.

Two rules the built-in pipelines follow, worth keeping when adding your own:

- **Normalize, do not strip character sets.** Stripping characters can turn invalid input into valid input and quietly defeat the rule that follows. `strip:\s`, `lower`/`upper` and `ascii` are safe under that test; `keep:` is not, so only `uuid32` and `subdomain` use it - values transcribed by hand, where dropping what the user typed around them is the point.
- **Collapse horizontal whitespace, not line breaks.** `base` deliberately leaves newlines alone so a textarea keeps its paragraphs. Pipelines for values known to be single-line add `squish` themselves.

### Adding your own type

```php
// config/ig-common.php
'sanitize' => [
    'pipelines' => [
        'account_number' => ['base', 'strip:\s', 'upper'],
        'tel' => ['base', App\Sanitizers\PhoneNumber::class],
    ],

    'types' => [
        'account_number' => 'account_number',
        '*_account' => 'account_number',
        'mobile' => 'tel',
    ],
],
```

### Unmapped input

There is no silent fallback: a string that resolves to no pipeline is reported rather than passed through, because a fallback nobody sees is a coverage gap nobody fixes.

- **While debugging** (`APP_DEBUG=true`), an `UnmappedInputException` is thrown naming the field and the ways to declare it.
- **Otherwise**, the `strict` pipeline runs and the key is logged once per request, so the request still succeeds and the gap stays findable.

Set `IG_SANITIZE_STRICT=false` to warn instead of throwing - useful for a staged rollout on an application that has not declared its fields yet. `IG_SANITIZE=false` disables sanitization entirely.

### Request Macros

| Macro | Description |
| --- | --- |
| `$request->sanitizedData($rules = [], $map = [])` | Returns the sanitized input array without validating and without modifying the request. For a controller that reads `$request->input()` rather than the validated array. |
| `$request->sanitize($rules = [], $map = [])` | Merges the sanitized values into the request in place. |

`Request::validate()` and `Request::validateWithBag()` are also overridden to sanitize first, so the request itself carries the normalized values after validating.

### `SanitizesInput` Trait

> Lets a Livewire component name the pipeline for properties whose type cannot be read from the configuration.

Most properties need nothing - the resolver types them by name or by their validation rules. A dynamic form is the exception: when properties are built as `formData.0 … formData.N`, the name carries no meaning and the rules are generic, so only the component knows what each field holds.

Declare the types in `sanitizeTypes()` and read the result of `validate()`:

```php
use InternetGuru\LaravelCommon\Traits\SanitizesInput;

class Feedback extends Component
{
    use SanitizesInput;

    public array $formData = [];

    protected function sanitizeTypes(): array
    {
        return [
            'formData.0' => 'email',
            'formData.1' => 'text',
        ];
    }

    public function send(): void
    {
        $data = $this->validate($rules);

        $data['formData'][0];   // "foo@example.com"
        $this->formData[0];     // "  Fóo@Example.COM  " - as it was typed
    }
}
```

The trait hooks Livewire's own `prepareForValidation()`, so the cleaning happens on the way into both `validate()` and `validateOnly()` with nothing to call. The declaration also reaches the validator resolver for the rest of the request, so a property typed this way is not then reported as unmapped.

**The properties themselves are left alone**, which is why the component reads what `validate()` returned. Rewriting a field mid-edit - when validation has just failed on some *other* field - is a surprise nobody asked for, and the person keeps seeing what they typed. A component that would rather have the cleaned value on the property can leave `sanitizeTypes()` empty and let the resolver write it back instead, which is what happens for every property the configuration can already type.

Both methods are `protected` on purpose: Livewire exposes a component's public methods to the client, and these decide what gets written where.

A package or an application can declare types for its own fields from a service provider, which is how `laravel-user`, `laravel-feedback` and `laravel-model-browser` cover theirs:

```php
$types = $this->app['config']->get('ig-common.sanitize.types');

if (is_array($types)) {
    $this->app['config']->set('ig-common.sanitize.types', [
        'register' => 'flag',
        'remember' => 'flag',
        ...$types,   // entries the application already set win
    ]);
}
```

### Notes

- **`Validator::resolver()` holds one closure.** An application that registers its own resolver after this package boots silently replaces this one and disables sanitization.
- **`Request::validate()` mirrors framework internals.** The override copies the body Laravel registers in `FoundationServiceProvider::registerRequestValidation()`, including its Precognition handling, because there is no public accessor for an existing macro. Keep it in sync when upgrading the framework.
- **Lowercasing email changes lookups.** On a database with a case-sensitive collation, a user stored as `Foo@Example.com` will no longer be found by a login form that now sends `foo@example.com`. Normalize existing rows before enabling this on an application with such data.

## Helper Methods

> The `Helpers` class provides useful static methods for Laravel applications.

Configuration and example usage:

1. Add the following lines to `config/app.php`:

    ```php
    use Illuminate\Support\Facades\Facade;

    'aliases' => Facade::defaultAliases()->merge([
        'Helpers' => InternetGuru\LaravelCommon\Support\Helpers::class,
    ])->toArray(),
    ```

2. Use `Helpers` class methods in your application:

    ```html
    <meta name="generator" content="{{ Helpers::getAppInfo() }}"/>
    ```

Available methods:

| Method | Description |
| --- | --- |
| `getAppInfoArray()` | Returns app name, environment, version, git branch, and commit as an array. |
| `getAppInfo()` | Returns app info as a single string. |
| `parseUrlPath($homeRoute, $skipFirst)` | Parses the current URL path into breadcrumb segments with translations. |
| `createTitle($separator, $homeRoute)` | Generates a page title from breadcrumb segments (reversed, separated). |
| `getEmailClientLink()` | Returns a link to the Mailpit inbox when using Mailpit mailer. |
| `isMailCaptured()` | Whether outgoing mail is caught by Mailpit instead of delivered. |
| `mailpitInboxUrl()` | The Mailpit inbox URL for this instance, or `null` when mail is not captured or [the email configuration is illegal](#email-configuration). |
| `verifyRequestSignature(Request $request)` | Verifies HMAC-SHA256 request signature (`X-Signature` + `X-Timestamp` headers). |

For full implementation details, see the [Helpers](src/Support/Helpers.php) class.

## Helper Macros

> The package registers a set of useful macros for `Str`, `Carbon`, `Number` and the schema `Blueprint`. See [macros.php](src/Support/macros.php) for the complete list.

### String Macros

| Macro | Description |
| --- | --- |
| `Str::ref($length)` | Generates a random alphanumeric reference code (excludes ambiguous characters `i`, `l`, `o`, `0`, `1`, `u`). Starts with a letter and contains at least one digit. |

### Number Macros

| Macro | Description |
| --- | --- |
| `Number::currencySymbol($in, $locale)` | The symbol of a currency as the locale writes it. Defaults to `Number::defaultCurrency()` and `Number::defaultLocale()`. |

`Number::defaultLocale()` follows the application's locale: the package sets it on boot and on every `app()->setLocale()`, so `Number::format()`, `Number::currency()` and the other `Number` methods format in the current language.

### Carbon Macros

| Macro | Description |
| --- | --- |
| `$date->dateForHumans()` | Locale-aware date (`L` format). |
| `$date->dateTimeForHumans()` | Locale-aware date and time (`L LT` format). |
| `$date->myDiffForHumans()` | Human-readable time difference with "just now" for <60 seconds and "1 year" normalization. |
| `$date->timeForHumans()` | Clean time format (removes leading zeros and `:00`). |
| `$date->toDisplayTimezone()` | Converts the date to the user's display timezone stored in the session (`display_timezone`), falling back to `config('app.timezone')`. |
| `$date->randomWorkTime($from, $to)` | Sets a random time during work hours (default 9–17). |

### Schema Macros

| Macro | Description |
| --- | --- |
| `$table->foreignUuid32($column)` | A 26-character column for a key of a model using [`HasUuid32Key`](#hasuuid32key-trait). Chain `->constrained('orders')` for its foreign key. |
| `$table->foreignUuid32For($model, $column = null)` | The same, named and constrained after the model like `foreignIdFor()`: `$table->foreignUuid32For(Order::class)->constrained()` makes `order_id` referencing `orders.id`. |

Example usage:

```php
use Carbon\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

echo Str::ref(6);
// Output: "k3mhpq"

Number::useCurrency('USD');
echo Number::currency(1234, precision: 0);
// Output (en locale): $1,234
echo Number::currencySymbol();
// Output (en locale): $
echo Number::currencySymbol('CZK', 'cs');
// Output: Kč

$date = Carbon::parse('2023-12-31');
echo $date->dateForHumans();
// Output (en_US locale): 12/31/2023
$dateTime = Carbon::parse('2023-12-31 18:30:00');
echo $dateTime->dateTimeForHumans();
// Output (en_US locale): 12/31/2023 6:30 PM
```

## Blade Components

All Blade components are registered under the `ig` namespace and can be used with `<x-ig::component-name />`.

### Icon Blade Component

> Renders a Font Awesome Free icon as an inline SVG on the server, so it needs no registration in `fontawesome-init.js`, shows without a flash on page load and stays put through Livewire morphs.

```html
<x-ig::icon name="fa-solid fa-fw fa-phone" class="me-1" />
```

- `name` takes the classes an `<i>` tag would have: a style (`fa-solid`, `fa-regular`, `fa-brands`, or `fas`, `far`, `fab`; solid when left out), exactly one icon and any modifiers such as `fa-fw`, `fa-spin` or `fa-2x`. An icon kept in data or passed to a component as classes works unchanged.
- Other attributes, such as `class`, `x-show` or `x-cloak`, go on the `<svg>`. The icon is hidden from assistive technology unless it has an `aria-label`, which makes it an image.
- The `<svg>` carries `svg-inline--fa`, the icon's own `fa-*` class and the modifiers, but not the style class, so Font Awesome's script leaves it alone where an application still runs it.
- Import `ig::common/icon` in `app.scss` for the sizes, `fa-fw`, `fa-spin` and `fa-pulse`; other animations, stacks and layers are not supported. Font Awesome's script adds the same styles while an application still loads it; without either, an icon is still one line high.
- An unknown icon fails the render outside production; in production it is reported and left out.
- PHP that builds markup calls `Icon::html('fa-solid fa-check', ['class' => 'me-1'])`. `Icon::exists($name)` checks a name from a form or the database without reporting a bad one.
- The icons come from `owenvoke/blade-fontawesome`: Font Awesome 7 with its 3.x (Laravel 12 or later on PHP 8.3 or later), Font Awesome 6 with 2.x. `php artisan icons:cache`, which `artisan optimize` runs, saves scanning the icon sets on each request.
- An empty `name` renders nothing, as an empty icon prop does in the other components.

Every icon of the package's own components is rendered this way.

### App Icons Blade Component

> Links the favicons, the Apple touch icon and the web app manifest in the page head, with the theme color and the app name for iOS. The package serves the manifest at `/site.{locale}.webmanifest`, and the page links the one in its own language.

```html
<head>
    …
    <x-ig::app-icons />
</head>
```

- Put the icon files in `public/` under their standard names: `favicon.ico`, `favicon.svg`, `favicon-32x32.png`, `favicon-16x16.png`, `apple-touch-icon.png` (180×180, on a solid background), `icon-192.png`, `icon-512.png` and `icon-maskable-512.png` (the logo within the middle 80 %, on a solid background). A file that does not exist is left out. Other paths go in `ig-common.app_icons.icons`.
- Chrome offers to install the app only when the manifest lists a 192 px and a 512 px icon.
- The manifest's name comes from the translation key `ig-common.app_icons.name_key` (`layouts.app_name`), else `app.name`; the short name from `short_name_key`, else the name; the description from `description_key` (`layouts.description`), left out when missing. Its language is the one in its path, which the page sets from its own locale, so a language on a domain of its own (`LANG_DOMAINS`) installs as its own app with its own name. A language not in `config('languages')` (or other than `app.locale` without that list) is not found.
- `theme_color` and `background_color` (white), `display` (`standalone`) and `orientation` (none) are set in the same config section.
- The manifest route is outside the `web` group and the browser fetches it without cookies, so it needs no session and is cached for an hour, by shared caches too (`public`) where no session runs. Where an application runs the session or `SetAppLocale` globally, the response is cached only by the browser (`private`), `SetAppLocale` leaves the manifest alone and the `KeepOutOfHistory` middleware marks it as a prefetch, so the session does not remember it as the previous URL that a login or `back()` would return to.
- The route is on in every application, with or without the component.
- `IG_MANIFEST_PATH` moves the manifest, and an empty value turns the route off. A path without `{locale}` runs through the `web` group instead, taking the language from `SetAppLocale` and cached only privately.
- Languages in the path follow `config('languages')`; a page in another language links the manifest of `app.locale` (or the first language). A static manifest file in `public/` is served by the web server before any route; delete it when moving to the component. A route of the application on the same path replaces the package's; one on another domain or with a parameter does not, so turn the package's off there.
- To serve icons from elsewhere, such as uploads, bind your own `InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons` in a service provider; the head and the manifest both read it. Bind it scoped under Octane when it reads data that changes. The manifest is fetched without cookies and may be cached publicly, so its icons may vary by domain, never by user or session.

### Breadcrumb Blade Component

> Renders breadcrumb navigation based on routes matching the current URL segments. Supports translations with short and long labels, custom divider, and segment skipping. On a narrow screen the levels fold into a menu behind the first one.

Key Features:

- **Compact on a Phone** – Below Bootstrap's `sm` breakpoint the breadcrumb is a dropdown toggle with the first item (or the mark) and an arrow, opening a menu of all levels drawn as stops on one line, the current page a filled one.
- **Home Mark** – The `mark` attribute takes an image URL drawn beside the first item and as the menu toggle, e.g. a small logo.
- **Custom Items** – The `items` attribute replaces the items parsed from the URL, as a list of `['uri' => …, 'translation' => …]`.

- **Customizable Divider** – Allows a custom divider symbol between breadcrumb items.
- **Short and Long Labels** – Using `trans_choice` if available shows n-th right translation based on the item position.
- **Segment Skipping** – Skips a specified number of URL segments. Useful for nested routes or routes with prefixes (e.g. language).
- **Skip Prefixes** – Routes whose URI starts with a configured prefix are treated as error pages (no breadcrumb generated), preventing missing translation warnings. Configured via `breadcrumb_skip_prefixes` in `config/ig-common.php`:

    ```php
    'breadcrumb_skip_prefixes' => [
        '_debugbar',
        '_ignition',
        'livewire',
        'storage',
        'telescope',
        'horizon',
    ],
    ```

Usage:

```html
<!-- By default, this will generate breadcrumb items based on the current URL path. -->
<x-ig::breadcrumb/>
<!-- You can change the divider symbol by setting the divider attribute -->
<x-ig::breadcrumb divider="|" />
<!-- If you need to skip certain segments of the URL (e.g., a language prefix), use the skipFirst attribute -->
<x-ig::breadcrumb :skipFirst="1" />
<!-- A small logo beside the first item and as the menu toggle on a phone -->
<x-ig::breadcrumb :mark="asset('logo-small.svg')" />
```

Styles come from `ig::common/breadcrumb`: the mark and the menu's line and stops. The size of the mark and the colors of the line and of the current stop are set by the `$breadcrumb-*` variables, which have to be given before the stylesheet is imported. The arrow of the toggle is rendered by `x-ig::icon`. A mark given as a URL in Sass would be inlined by Vite and lose the custom property, which is why the component hands it over as `--breadcrumb-home-mark`.

Example:

- Assuming you have the following routes defined:
    ```php
    <?php
    Route::get('/', function () {
        // ...
    })->name('home');

    Route::get('/products', function () {
        // ...
    })->name('products.index');

    Route::get('/products/{product}', function ($product) {
        // ...
    })->name('products.show');
    ```
- And your translation files (`resources/lang/en/navig.php`) include:
    ```php
    <?php
    return [
        'home' => 'Long Application Name|LAN',
        'products.index' => 'All Products|Products',
        'products.show' => 'Product Details',
    ];
    ```
- When you visit the `/products/123` URL, the short translation will be used for the `home` and `products.index` routes.
    ```
    LAN > Products > Product Details
    ```
- When you visit the `/products` URL, the short label will be used for the `home` route.
    ```
    LAN > All Products
    ```
- When you visit the `/` URL, the long label will be used for the `home` route.
    ```
    Long Application Name
    ```

### System Messages (Livewire Component)

> Renders system temporary success messages and persistent error messages in different colors, with a close button. Powered by Livewire.

The component automatically picks up session `success` and `errors` data. You can also send messages dynamically via Livewire events.

Include the component in your Blade template:

```html
<livewire:ig-messages />
```

Dispatching messages from other Livewire components:

```php
$this->dispatch('ig-message', type: 'success', message: 'Item saved!');
$this->dispatch('ig-message', type: 'danger', message: 'Something went wrong.');
```

A toast is as wide as its text, between `$ig-toast-min-width` and `$ig-toast-max-width`, and never wider than the screen less its margins; the toast container spans the screen, so set its `left` to move the toasts in. A message that wraps has balanced lines (`text-wrap: balance`), and `ig::common-js` then narrows its toast to the longest line, also when a toast appears later, its text changes, the window is resized or a font finishes loading.

Success and info toasts close on their own 8 s after the page is first in front (visible, with its window focused); the others stay until closed.

`/toasts` shows two toasts of each type, with messages from short to long, as a quick look at how they render; not in production.

**Known issue:** with Laravel Debugbar enabled in an application that starts the session in its global middleware, a message flashed before a Livewire redirect does not show on the next page. Debugbar fetches the data of the Livewire request (`_debugbar/open`) while the browser is still on its way to the next page, and that request uses up the flash. Production without Debugbar is not affected. Locally, set `DEBUGBAR_ENABLED=false` to see the messages.

### Form Blade Components

> The package provides a set of Blade components for forms and various input types.

Notes:

- The [Google reCAPTCHA V3](https://developers.google.com/recaptcha/docs/v3) service is enabled by default. To disable it, set the `recaptcha` attribute to `false`. The action is the name of the form's route with `_` for other characters than letters and digits, e.g. `pin_login_form` for `pin-login.form`; pass it to the validation rule: `'recaptchav3:pin_login_form'`. A form with `wire:submit` gets no field: add `@recaptchaLivewire('action_name')` to it.
- `tooltip="…"` on `x-ig::input` puts an info icon after the label, which shows the text in a tooltip on hover, focus or tap. The icon is an outlined question mark rendered by `x-ig::icon`; the application initializes Bootstrap tooltips on `[data-bs-toggle="tooltip"]`.
- `:defaultToday="true"` on an empty `type="date"` input of `x-ig::input` shows today's date (in the display timezone). It has no effect with `wire:model`, where Livewire sets the value; fill the property instead.

Complete example:

```html
<x-ig::form :action="route('test')" :recaptcha="false">
    <x-ig::input type="text" name="name" required>Name</x-ig::input>
    <x-ig::input type="email" name="email" tooltip="Used only to send the receipt.">Email</x-ig::input>
    <x-ig::input type="select" name="simple-options" :options="['a', 'b', 'c']">Simple Options</x-ig::input>
    <x-ig::input type="select" name="keyed-options" :options="['a' => 'Option A', 'b' => 'Option B']" useoptionkeys>Keyed Options</x-ig::input>
    <x-ig::input type="select" name="advanced-options" value="2" :options="[
        ['id' => '1', 'name' => 'User 1'],
        ['id' => '2', 'name' => 'User 2'],
        ['id' => '3', 'name' => 'User 3'],
    ]">Advanced Options</x-ig::input>
    <x-ig::input type="checkbox" name="checkbox" value="1">Checkbox</x-ig::input>
    <x-ig::input type="radio" name="radio" value="1">Radio</x-ig::input>
    <x-ig::input type="textarea" name="description">Description</x-ig::input>
    <x-ig::submit>Submit Form</x-ig::submit>
</x-ig::form>
```

### Language Switch Blade Component

> Renders a language switcher as a list of links with the current language highlighted.

```html
<x-ig::lang-switch />
```

### Print Button Blade Component

> Renders a print button that triggers the browser's print dialog.

```html
<x-ig::print-button />
<x-ig::print-button selector="#invoice" text="Print the invoice" button-class="dropdown-item" />
```

| Prop | Default | Description |
| --- | --- | --- |
| `selector` | `#print-content` | Selector of the element to print. |
| `text` | `ig-common::layouts.print` | Button text. |
| `icon` | `fa-solid fa-fw fa-print` | Icon class. |
| `button-class` | `btn btn-ico btn-outline-primary` | Classes of the button; those in `class` are added to them. |

### Footer Copy Blade Component

> Renders a copyright footer with provider information and year range.

```html
<x-ig::footer-copy />
<x-ig::footer-copy icon="" />
<x-ig::footer-copy icon="fa-solid fa-fw fa-leaf" />
```

| Prop | Default | Description |
| --- | --- | --- |
| `icon` | `null` | `null` renders the bundled duotone seedling SVG, an empty string omits the icon, any other value is used as an icon class. The icon is coloured by the `provider-ico` class (`$provider-ico-color`). |

### Footer Blade Component

> Renders the default application footer: page QR code, copy link, complaints form link, technical feedback form link, language switch and copyright.

```html
<x-ig::footer />
```

Both feedback forms are [laravel-feedback](https://github.com/internetguru/laravel-feedback) Livewire components declared by the footer itself, with the ids `feedback-form` and `complaints-form`. The technical feedback form is rendered whenever that package is installed and goes to the provider address; the complaints form additionally requires `complaints-email` to be set. Without the package the footer silently drops both forms and their links, everything else is rendered as usual.

Anything passed to the slot is rendered at the top of the footer, above the links. The component's own content is wrapped in a single `div`, so `footer > div` can be styled uniformly when the slot passes block elements too.

```html
<x-ig::footer
    complaints-email="restaurant@example.com"
    :complaints-locations="['Restaurant Downtown', 'Restaurant Airport']"
>
    <ul class="list-inline">
        <li class="list-inline-item"><a href="https://www.facebook.com/example">Facebook</a></li>
    </ul>
</x-ig::footer>
```

| Prop | Default | Description |
| --- | --- | --- |
| `feedback-email` | `ig-common::layouts.provider.email` | Technical feedback recipient. |
| `feedback-name` | `ig-common::layouts.provider.name` | Technical feedback recipient name. |
| `feedback-title` | `ig-common::layouts.support.link` | Link text and modal title. |
| `feedback-subject` | `ig-common::layouts.support.subject` | Email subject. |
| `feedback-description` | `null` | Modal description, falls back to the feedback package default. |
| `feedback-fields` | `message`, `attachments`, `email` | Technical feedback field definitions, overrides the defaults entirely. |
| `complaints-email` | `null` | Complaints recipient; the form is omitted when not set. |
| `complaints-name` | `config('app.name')` | Complaints recipient name. |
| `complaints-title` | `ig-common::layouts.complaints.link` | Link text and modal title. |
| `complaints-subject` | app name + title | Email subject. |
| `complaints-description` | `null` | Modal description. |
| `complaints-fields` | `location`, `occurred_at`, `message`, `email` | Feedback field definitions, overrides the defaults entirely. |
| `complaints-locations` | `[]` | Location names rendered as a required select; the field is omitted when empty. |
| `feedback-icon` | none | Optional technical feedback link icon class. |
| `complaints-icon` | none | Optional complaints link icon class. |
| `share` | `true` | Render the share page link and its modal, which [share buttons](#share-button-blade-component) open too. |
| `lang-switch` | `true` | Render the language switch. |
| `generated` | `false` | Render the page generation time in the display timezone. |

The `location` and `occurred_at` field definitions are registered into `ig-feedback.names` when laravel-feedback is installed, unless the application already defines them.

The technical feedback form declares an optional `attachments` field, so users can attach screenshots of what went wrong (up to 3 images or PDFs, 5 MB each). Limits and accepted types are configurable under `ig-feedback.names.attachments`, and `feedback-fields` replaces the field set altogether.

### Modal Blade Component

> Renders a Bootstrap modal whose markup is on the page from the start and only hidden, so it can be shown without a server round trip.

```blade
<x-ig::modal id="my-modal" title="My title">Body</x-ig::modal>
<a href="javascript:void(0)" onclick="window.igModal.open('my-modal')">Open</a>
```

| Prop | Default | Description |
| --- | --- | --- |
| `id` | slug of the title | Wrapper id, passed to `window.igModal` to open and close it. |
| `title` | `null` | Modal title, next to the close button. |
| `open` | `false` | Render it visible right away. |
| `centered` | `false` | Vertically center the dialog. |
| `hash` | `null` | URL fragment opening the modal on page load; the fragment then follows it. |
| `wire-open` | `null` | Livewire property mirroring the open state, kept in sync so a re-render does not close the modal. |
| `title-tag` | `h5` | Element of the title, sized as the application styles that heading. |

Additional attributes are merged onto the wrapper. The wrapper carries the `ig-modal` class and is hidden with `d-none`; `window.igModal.open(id)`, `close(id)` and `closeAll()` toggle it, the escape key and a click on the backdrop close it. An opened modal takes the keyboard focus, onto the element marked `autofocus` or else the dialog itself, so a phone's keyboard stays shut; Tab and Shift+Tab cycle inside the topmost open modal, and closing it gives the focus back to the element that held it before, unless the focus has moved on, such as into another modal. A modal opened by the address gives it to the first visible element naming the modal in `aria-controls`, as the share buttons do. Every modal registers itself and is watched for class changes, so a Livewire re-render that opens or closes it is handled the same way as a click; opening and closing emit the bubbling `ig-modal-opened` and `ig-modal-closed` events. The helper is a small inline script, free of Alpine.js and Livewire, so the modal responds to the first click without waiting for a bundle to load.

An open modal follows the **visual** viewport. iOS positions `fixed` elements against the layout viewport, so once the page is zoomed — a pinch, or Safari zooming in on a focused field — a plain Bootstrap modal covers only part of what the reader can see and sits shifted up the screen. `window.igModal.syncViewport()` writes the visible area into the `--ig-modal-top`, `--ig-modal-left`, `--ig-modal-width` and `--ig-modal-height` custom properties, which the dialog and the backdrop are sized and placed by; it runs whenever a modal opens or closes and on every `visualViewport` resize and scroll. Browsers without `visualViewport` leave the properties unset and fall back to the Bootstrap defaults.

### Share Page Blade Component

> Renders a link that opens a modal for passing the page on: the device's own share menu, the full URL with a copy icon and a QR code of it.

```html
<x-ig::share-page />
<x-ig::share-page url="https://example.com/menu" title="Share the menu" share-title="Lunch menu" :size="320">Menu QR</x-ig::share-page>
```

| Prop | Default | Description |
| --- | --- | --- |
| `url` | current URL | Encoded and shared content. |
| `title` | title an [item](#items-of-the-share-modal) brings, or `ig-common::layouts.share.title` | Modal title. |
| `share-title` | page title, none for another `url` | Title handed to the device's share menu. |
| `icon` | `fa-solid fa-fw fa-share-nodes` | Link icon class, pass an empty string to omit. |
| `size` | `200` | SVG size in pixels. |
| `id` | slug of a given `title`, or of the default one | Modal id, also the URL fragment opening it. |
| `link` | `true` | Render the link; without it, only the modal for [share buttons](#share-button-blade-component). |
| `page` | `true` without a `url` | Whether the current page is shared, with its title and the items and order it sets. Set it to `true` when the `url` is just another address of the current page. |

Links with an icon get the `link-ico` class, which positions the icon outside the link box so the link underline runs under the text only. The QR code is rendered server-side as an inline SVG, and the modal is the [modal component](#modal-blade-component), so it opens on the first click without waiting for a bundle to load, and linking to `#share-page` opens it on page load. The URL stays on one line, cut with an ellipsis and shown in full on hover, and the [copy](#copy-url-blade-component) icon after it copies it to the clipboard.

#### Items of the share modal

The modal is a list of named items: `native` ([the device's share menu](#native-share-blade-component)), `url` (with the copy icon) and `qr`. An application adds its own to every share modal, or changes their order, in the `boot()` method of a service provider:

```php
use InternetGuru\LaravelCommon\Support\ShareMenu;

ShareMenu::register('newsletter', 'partials.share.newsletter');
ShareMenu::order(['qr', 'native', 'url', '...']);
```

The view of an item gets `$url`, `$svg` (the QR code) and `$shareTitle`. A page adds items and sets the order for itself, anywhere in its view:

```blade
<x-ig::share-item name="csv"><a href="{{ $csvUrl }}">Download CSV</a></x-ig::share-item>
<x-ig::share-order :items="['csv', '...']" />
```

- Without an order, the built-in items come first, then the global ones, then those of the page. A line parts the built-in items from the others wherever they meet; keep `native` next to another built-in item, as it is hidden where the browser has no share menu.
- `'...'` in an order stands for every item the order does not name; in the order of a page, for those the global order shows. Keep it in unless you mean to hide the rest, as packages add items too.
- An order without `'...'` is complete: an item it leaves out is hidden, including a built-in one a later version adds. Only an item the page adds is still shown, last, when just the global order leaves it out.
- The order of the page wins over the global one. Names no item has are skipped, so an order can name an item only some pages add.
- A package adding an item for the page asks `app(ShareMenu::class)->isOnPage('name')` first, so it does not replace one the page added itself.
- An item registered under a name already taken, a built-in one included, replaces that item.
- `title` on `x-ig::share-item` renames the modal, its link and the buttons opening it while the item is shown, such as `title="Share and export"`. The modal keeps its id. The first shown item with a title wins, and a `title` of `x-ig::share-page` wins over the items. A button placed before the item keeps the default text.
- Items sit side by side and wrap; give one the `w-100` class for a line of its own. Other attributes of `x-ig::share-item` go on its wrapper too.
- The page has to be rendered before the modal, as it is when the modal is in the layout, such as in the footer. The items are collected when the page loads, so a Livewire update does not change them, a modal inside a Livewire component loses them when that component re-renders, and `wire:` attributes in them do not reach the component they were written in; use a Livewire component as the item instead.

### Share Button Blade Component

> Renders a button that opens the share modal from anywhere on the page, such as next to the menu icon. The page has one modal and any number of buttons.

```html
<x-ig::share-button />
<x-ig::share-button icon-only />
<x-ig::share-button for="share-the-menu">Share the menu</x-ig::share-button>
```

| Prop | Default | Description |
| --- | --- | --- |
| `for` | modal of a plain `x-ig::share-page` | Id of the modal to open. |
| `icon` | `fa-solid fa-fw fa-share-nodes` | Icon class, pass an empty string to omit. |
| `icon-only` | `false` | Show the icon alone; the text stays for screen readers. |
| `button-class` | `btn btn-ico btn-outline-primary` | Classes of the button, without `btn-ico` when `icon-only`. |

The button needs the modal on the page. The [footer](#footer-blade-component) renders it unless `share` is `false`; a layout without it places `<x-ig::share-page :link="false" />` once.

### Native Share Blade Component

> Renders a link that opens the share menu of the device, with the applications installed on it.

```html
<x-ig::native-share />
<x-ig::native-share url="https://example.com/menu" title="Lunch menu" />
```

| Prop | Default | Description |
| --- | --- | --- |
| `url` | current URL | Shared URL. |
| `title` | page title | Shared title; pass an empty string for none. |
| `icon` | `fa-solid fa-fw fa-arrow-up-from-bracket` | Icon class, pass an empty string to omit. |

The link is shown only where the browser supports sharing; desktop Firefox, for example, does not. Browsers offer it in a secure context only (HTTPS or localhost), so a phone opening a development site at `http://192.168.…` never shows the link. It needs the `nativeShare` Alpine.js component, which `ig::common-js` registers.

### Inactive Blade Component

> An action that is unavailable now. It stays where the button was, grayed out, and tells why in a tooltip on hover, focus or tap, and to screen readers.

```html
@if ($hint)
    <x-ig::inactive :hint="$hint" class="btn btn-link">Edit</x-ig::inactive>
@else
    <button type="submit" class="btn btn-link">Edit</button>
@endif

<!-- A submit button does both; null keeps it active -->
<x-ig::submit :inactive="$hint">Save</x-ig::submit>
```

- `hint` is required. Give it the classes of the button it stands for.
- It does nothing, but anyone can still send the request, so refuse it on the server too.
- For a field use `:disabled` and `tooltip` of `x-ig::input`.
- Its look comes with `ig::common/btn`. The application initializes Bootstrap tooltips, also for elements added by Livewire.

### Copy URL Blade Component

> Renders a link that copies the current page URL to the clipboard, confirming with a check icon for two seconds.

```html
<x-ig::copy-url />
<x-ig::copy-url url="https://example.com/menu">Copy the menu link</x-ig::copy-url>
```

| Prop | Default | Description |
| --- | --- | --- |
| `url` | current URL | Copied value and `href` fallback. |
| `icon` | `fa-regular fa-fw fa-copy` | Idle icon class, pass an empty string to omit both icons. |
| `copied-icon` | `fa-solid fa-fw fa-check` | Icon shown for two seconds after copying. |
| `icon-only` | `false` | Show the icon alone; the text becomes its tooltip and stays for screen readers. |

A failure is reported as an error message. It needs `ig::common-js`.

### Copy Text Blade Component

> Renders a button that copies a plain value, such as a code or an account number, which has no address to link to.

```html
<x-ig::copy-text :text="$code" />
<x-ig::copy-text :text="$account" icon-only title="Copy the account number">Copy the account number</x-ig::copy-text>
```

It takes the props of [Copy URL](#copy-url-blade-component), with the required `text` in place of `url`, and behaves the same. It is a `btn btn-link`, or an icon like the copy link with `icon-only`, styled by `ig::common/global`, and is not printed.

Both use `window.igCopy(text, { html, error })`, which other buttons can call too. It returns a promise telling whether the text was copied, also works over plain HTTP, where browsers offer no clipboard, copies formatted content given as `html` together with its plain `text`, and shows `error`, when given, if the browser refuses. Escape what people wrote in `html`, as it is put into the page for a moment.

### Card Blade Component

> Renders a card: an optional row of chips, a heading, a subtitle and free content, optionally turning its whole surface into a link.

```html
<x-ig::card title="Reduced balls and dual graphs" subtitle="Prague, 2026">
    <p>Content of the card.</p>
</x-ig::card>

<x-ig::card
    title="Higher-dimensional chordality"
    badge="Preprint"
    badge-type="preprint"
    link="https://example.com/paper"
    link-label="Read the paper"
/>

<x-ig::card title="What we do" gray />
```

| Prop | Default | Description |
| --- | --- | --- |
| `title` | – | Card heading. |
| `level` | `4` | Heading level of the title, so a card keeps the outline of the page it sits on. |
| `subtitle` | – | A line of context below the heading, rendered as `p.lead`. |
| `badge` | – | Text of the chip above the heading, or an array of several. |
| `badge-type` | – | Kind of chip, added as the `badge-{type}` class, which colours its dot. |
| `link` | – | Makes the whole card follow this link. |
| `link-label` | `ig-common::layouts.card.open` | Accessible name of the link, since the button itself is only an icon. |
| `icon` | `fa-solid fa-arrow-up-right-from-square` | Icon of the corner link button. |
| `gray` | `false` | Puts the card on a grey surface, with its heading and content centred. |

Styles come from `ig::common/card`. A badge is drawn as the same chip as a [label](#label-blade-component), so the `$ig-label-*` variables style both. The dot colour per badge kind is taken from the `$card-badge-dots` map, keyed by `badge-type`, which is empty by default:

```scss
$card-badge-dots: (
    preprint: $orange,
    article: $green,
    thesis: $indigo,
);

@import 'ig::common/card';
```

Two content classes are styled for use inside the slot: `card-image` for a full-bleed picture reaching over the card's padding, and `card-list` for a list of what the card holds. An `actions` element is pushed to the foot of the card, so buttons line up across cards of unequal height.

### Card Row Blade Component

> Groups cards into a sideways scrolling carousel with paging arrows, or into a grid wrapping onto as many lines as needed.

```html
<x-ig::card-row label="Publications">
    <x-ig::card title="First" />
    <x-ig::card title="Second" />
</x-ig::card-row>

<x-ig::card-row label="Research directions" layout="grid" size="narrow" tinted centered>
    <x-ig::card title="First" />
</x-ig::card-row>
```

| Prop | Default | Description |
| --- | --- | --- |
| `label` | `ig-common::layouts.card_row.label` | Accessible name of the group of cards. |
| `layout` | `carousel` | `carousel` scrolls sideways with arrows, `grid` wraps onto as many lines as needed. |
| `size` | – | In the grid layout, `narrow` fits four cards to a line and `wide` two; omit for three. |
| `tinted` | `false` | Tints each card with a colour derived from the label. |
| `centered` | `false` | Centres the cards instead of pinning them to the left edge. |

Styles come from `ig::common/card-row`; the carousel needs the `cardRow` Alpine.js component, which `ig::common-js` registers. Each card is a direct child of the row, or sits in an element of the application's own that is, such as an item drawing a timeline above its card; the application sizes such an item as the row sizes a card, and the keys, drag handles and snapping work by the items either way. When the carousel overflows, a handle (the solid ellipsis-vertical icon) sits between neighbouring cards for a mouse to drag the row by; touch devices swipe instead and do not show it. The left and right keys step focus card by card through the carousel holding focus, or else the one on screen whose middle is nearest the middle of the screen, paging the row when the next card is out of view; the focused card rises onto a deeper shadow (`$card-row-card-lift`, `$card-row-card-lift-shadow`) and Enter follows its link. The keys are left alone in form fields, with a modifier held and while a modal is open. The row's gap, the widths its cards settle at and the look of the paging buttons are set by the `$card-row-*` variables, which have to be given before the stylesheet is imported. A carousel scrolls sideways, so its track clips downwards too — `$card-row-bleed` is the room the cards' shadows get inside it, and a card with a deeper shadow than the default needs it raised.

The tints are derived from the label, so a row keeps the same palette across requests while different rows get different colours. The palette repeats every eight cards, and neighbouring cards - including the wrap from the eighth back to the first - always sit about 135 degrees apart on the colour wheel.

### Tag Cloud Blade Component

> Shows a list of terms as coloured chips, or as a typographic word cloud whose lines are fitted to the width they have.

```html
<x-ig::tag-cloud :tags="['Research', 'Teaching', 'Awards']" />

<x-ig::tag-cloud typography tags="Research, Teaching, Awards" />
```

| Prop | Default | Description |
| --- | --- | --- |
| `tags` | `[]` | The terms to show, as a list of strings or a comma separated string. |
| `typography` | `false` | Draws the terms as plain coloured words of varying size, not as chips. |

Hues are spread by the golden angle, so neighbouring tags never land on a similar colour however many there are.

Styles come from `ig::common/tag-cloud`; the chips are [labels](#label-blade-component), and the word cloud is set by the `$tag-cloud-*` variables, which have to be given before the stylesheet is imported. A cloud sitting on a card is usually given a negative inline margin through `$tag-cloud-margin`, so it reaches past the card's padding and reads as its own shape rather than as a block of text.

The typographic cloud needs the `tagCloud` Alpine.js component, which `ig::common-js` registers: its sizes are measured in the browser, since every line is packed and then scaled to fill the width of the cloud exactly. The cloud stays hidden until it has been measured, so the fallback sizes rendered server-side never show; without JavaScript those sizes are what is shown.

### Label Blade Component

> Names one value out of a set - a status, a role, a payment type, a branch - as a chip read in plain text on white, with the value carried by a small colored dot.

A label is colored in one of three ways:

- [Specific color](#specific-color): a theme variant or a color of your own, for a value with a fixed meaning.
- [Registered group](#registered-group): a list of keys registered once, for values from the database or a plain list.
- [Enum](#enum): the cases of an enum, with no registration.

In a group or an enum, a value has one color on every page, and no two values share one.

A label given none of these, or given a color, variant, group or key that is not valid, throws a `LabelException` in debug mode. Otherwise it logs a warning and shows a gray dot, as a missing translation is handled. An invalid value is never passed over for the next one, so a typo can't show as some other color.

| Prop | Default | Used by | Description |
| --- | --- | --- | --- |
| `text` | `null` | all | The label itself. The slot is used instead when one is given. |
| `variant` | `null` | specific color | Kind of value, drawn in its palette tone: `primary`, `secondary`, `success`, `danger`, `warning`, `info`, `light` or `dark`. `info`, `success`, `warning` and `danger` take the color of the notice of the same type where `ig::common/label` is loaded. |
| `color` | `null` | specific color | An explicit color in hex, `rgb()`, `hsl()`, `oklch()` or `var()` notation. It takes precedence over the variant. |
| `group` | `null` | group, enum | A group registered in `LabelGroups`, or an enum class using `RendersLabel`. |
| `key` | `null` | group, enum | The value within its group, which picks its color. An enum case stands for its name. |
| `icon` | `null` | all | Font Awesome classes of an icon shown in place of the dot. |
| `slim` | `false` | all | Cuts the padding down, for a label read inside a line of text rather than in a column of its own. |

Other attributes, such as `class`, `id` or `data-*`, are passed on to the chip.

#### Specific color

```html
<x-ig::label text="Paid" variant="success" />

<x-ig::label text="VIP" color="#b8860b" />

<x-ig::label text="Administrator" variant="danger" icon="fa-solid fa-user-gear" />

<x-ig::label text="Hidden" variant="secondary" slim />
```

A `variant` names the kind of value and draws it in that tone of the palette: green for success, red for danger, and so on. A `color` sets the dot to any color and takes precedence over the variant.

#### Registered group

```php
// app/Providers/AppServiceProvider.php
use InternetGuru\LaravelCommon\Support\LabelGroups;

public function boot(): void
{
    LabelGroups::register('payment-types', ['register', 'gateway', 'manual', 'bank']);

    LabelGroups::register(
        'locations',
        fn () => Location::orderBy('id')->pluck('code'),
        forced: ['ost' => 5],
        seed: 40,
    );
}
```

```html
<x-ig::label :text="$location->name" group="locations" :key="$location->code" />
```

Register each group of your own once, in a service provider's `boot()`, so it exists before any view renders it. Each key takes the palette color of its place in the list.

- Keys are an array, or a closure returning any iterable. A closure is read when the group is first used in a request and kept for the rest of it, so a request showing no such label runs no query.
- Keep the order stable, by `id` or a fixed list, not by name. A key added at the end leaves the others their colors.
- `forced` gives a key a slot by hand; the key that slot was taken from moves to the next free one, and forcing one past the end drops the color left over.
- `seed` turns the palette, so different groups start from different colors: a string is hashed, an integer is the angle in degrees. It defaults to the name of the group.
- Registering a name again replaces the group, so an application can override one a package registers.

#### Enum

```php
enum OrderStatus: string implements HasLabel
{
    use RendersLabel;

    case PAID = 'paid';
    case UNPAID = 'unpaid';

    public function label(): string
    {
        return match ($this) {
            self::PAID => __('order.status.paid'),
            self::UNPAID => __('order.status.unpaid'),
        };
    }

    public function variant(): ?string
    {
        return match ($this) {
            self::PAID => 'success',
            self::UNPAID => 'danger',
        };
    }
}
```

```html
{!! $order->status->toLabelHtml() !!}

<x-ig::label :text="$channel->label()" :group="Channel::class" :key="$channel" />
```

An enum implementing the `HasLabel` contract with the `RendersLabel` trait renders each case with `toLabelHtml()`, taking the same `slim` flag. It draws a case in its `variant()`, in a color of its own, or in the palette color of the enum, so it shows a case whatever colors its enum uses.

The enum class is also a label group, with no registration: `LabelGroups` recognizes it when it is first used. Its keys are the names of the cases whose `variant()` is null, in the order they are declared; cases with a variant are not in it. For an enum like that, `<x-ig::label>` with the class as the `group` gives the same chip as `toLabelHtml()`. A group registered under the class name overrides it.

Override these methods of the trait to change how cases are shown:

- `labelColor()`: a palette slot (an integer) or a color of its own (a string) for a case.
- `labelPaletteSeed()`: what turns the palette of the enum; the class name by default.
- `labelIcon()`: Font Awesome classes of an icon shown in place of the dot.

A `HasLabel` value that is not an enum has no set to share, so without a `variant()` or a `labelColor()` it fails as a label does.

#### Palette, PHP and styles

Colors come from `InternetGuru\LaravelCommon\Support\Palette`: one mild tone, each color at least 3:1 against white; the `danger` variant alone is a full red. Slot `n` always has the same color, whatever the size of the group, and the first slots are the furthest apart; after eight, a darker ring follows.

`Label::html()` takes the same arguments as the component and returns the chip as HTML, for the places building their HTML in PHP, such as a model browser column formatter. It passes on no other attributes.

Styles come from `ig::common/label`. Labels, card badges and tag cloud chips are one chip, styled by the `$ig-label-*` variables given before the stylesheets are imported:

- black text on white, with the kind of value carried by the dot
- 1rem wherever it stands, in a heading or in a table alike, set by `$ig-label-font-size`
- the dot, sized by `$ig-label-dot-size`, sits `$ig-label-dot-lift` above the middle of the line and glows softly in its color, set by `$ig-label-dot-glow-*`
- a slim label never makes its line of text taller, and its text sits on the baseline of the words around it
- the border glows in the dot color at the bottom right corner and faintly at the top left, set by `$ig-label-accent-*`
- one line, with a text too long for its place cut short; `$ig-label-wrap: true` lets it wrap instead

### Label Bubble Blade Component

> A [label](#label-blade-component) that opens its description in a bubble under it, as the chips of the [notice bar](#notice-bar-blade-component) do. Unlike a tooltip, the bubble opens on a click and may hold links and buttons.

```blade
<x-ig::label-bubble text="Unpaid" variant="warning">
    Waiting for the payment. <a href="/pay">Pay now</a>
</x-ig::label-bubble>
```

It takes the props of the label; the slot is the description, so the label itself is always given as `text`. The bubble starts closed, or open with `:open="true"`, for a state somebody has to act on. Clicking the label again, the close button or Escape closes it. Other attributes go to the element around both.

- The component may stand in a paragraph, so keep the description to inline elements such as `span`, `a` and `button`.
- It works inside an Alpine component, whose data and methods the description can use.
- Do not use `open` in a view a Livewire component renders again: the update shows the bubble anew after somebody closed it.
- It needs the `labelBubble` Alpine.js component, which `ig::common-js` registers, and the styles of `ig::common/label`.

#### Explain a badge once

To explain what a badge means, give the bubble a `remember` key. It starts open and, once the person closes it, stays closed on every page with the same key; they can still open it by clicking the label.

```blade
<x-ig::label-bubble text="Restricted" remember="restricted">You see only your own records.</x-ig::label-bubble>
```

- Name the key by the meaning, not by the page, and change it when the meaning changes. It replaces `open`.
- Do not use it for a state somebody has to act on, which would start closed the next time it comes, nor for a description that differs by record.
- Give a key to one bubble on a page only: all of them would start open, and closing one leaves the others open until the next page.
- It may be used in a view a Livewire component renders again, unlike `open`.
- The last 50 closed bubbles are kept in the `ig_bubbles` cookie of the browser for a year from the last page that shows one of them.

### Page Heading Blade Component

> Renders the page heading with a remark about the page, such as a list showing only some records.

```html
<x-ig::page-heading :heading="__('order.list')" badge="Restricted" variant="warning">
    You are viewing your own orders.
</x-ig::page-heading>
```

| Attribute | Default | Description |
|-----------|---------|-------------|
| `heading` | required | The text of the `h1`, escaped; pass an `HtmlString` to keep markup. Other attributes go on the `h1`. |
| `badge` | `null` | A label above the heading. A click on it opens the slot in a [bubble](#label-bubble-blade-component). |
| `variant` | `null` | `info`, `success`, `warning` or `danger`. It colors the badge (`info` when empty) and gives the remark below the heading its icon; without it, that remark is plain text. |
| `icon` | `null` | Font Awesome classes that replace the variant's icon on the badge. |
| `tooltip` | `true` | With a badge, the slot opens in its bubble; `false` writes the slot below the heading instead, for a remark that must be read. |
| `remember` | `null` | Starts the bubble of the badge open until the person closes it once, on any page with the same key; see [Explain a badge once](#explain-a-badge-once). Ignored without a bubble, as with a `badge` slot or `tooltip` set to `false`. |
| `description-variant` | `variant` | The variant of the remark below the heading, when it should differ from the badge's, e.g. a warning status with advice in `info`. |

- With a badge, the slot opens in its bubble, which may hold links but only inline elements, and nothing is written below the heading.
- A `badge` slot (`<x-slot:badge>`) stands above the heading in place of the label, for a badge of your own such as a live status; it carries its own explanation, so the default slot is not shown unless `tooltip` is `false`.
- Without a badge, the slot follows the heading as a remark, with the variant's icon when a variant is given, or nothing when the slot is empty.
- Register the solid `faCircleInfo`, `faCircleCheck` and `faTriangleExclamation` icons; warning and danger share the triangle.
- Styles come from `ig::common/page-heading`, and those of the badge from `ig::common/label`. The bubble needs `ig::common-js`.

### Email Configuration

> Demo (`app.demo`) and localhost (`APP_ENV=local`) must capture emails. All other sites must send them.

Emails are captured by Mailpit (`MAIL_HOST=mailpit`) and by the `log` and `array` mailers. Automated tests are exempt, unless a test sets `config(['ig-common.email_rule_in_tests' => true])`. The rule judges the default mailer (`MAIL_MAILER`), so do not send through another one by name. Any other combination is illegal:

- In debug mode every page of the `web` group returns a 500 page stating the rule. Artisan and the queue keep running.
- Otherwise the site runs, every email is blocked and logged as an error, and `<x-ig::mode-info />` shows that emails are blocked.

Where a page tells that an email was sent, let `EmailRule::result()` pick the message. It returns `type` and `message`: the given text with a link to the inbox when there is one, or a warning that the email was not sent.

```php
['type' => $type, 'message' => $message] = EmailRule::result(__('order.emailed'));

return back()->with($type, $message);
```

### Mode Info Blade Component

> Renders the [notice bar](#notice-bar-blade-component) above the header with a notice for each active mode: read-only (`app.readonly`), [safe mode](#safe-mode), demo (`app.demo`), localhost and mail delivery.

```html
<x-ig::mode-info />
```

Place it unconditionally; it renders nothing on a live site that delivers mail. Wrapping it in `@if (config('app.demo'))` suppresses the other notices.

- **Email:** the notices of demo and localhost also say that emails are captured, with a link to the Mailpit inbox (`Helpers::mailpitInboxUrl()`). An [illegal email configuration](#email-configuration) shows that emails are blocked.
- **Type:** blocked emails are danger, read-only and safe mode are warnings, the others are info.
- `<x-ig::demo-info />` and `<x-ig::read-only-mode-info />` are its former names and draw the same bar, once a page even when both are placed.

### Notice Bar Blade Component

> Shows several messages above the header as a row of chips with their icon and label. At most one is open, its description in a bubble under its chip. Clicking a chip opens its message and folds the previous one; clicking the chip again, the close button or Escape folds it.

```blade
<x-ig::notice-bar :notices="[
    new \InternetGuru\LaravelCommon\Support\Notice('warning', e(__('plan.overdue')), label: __('plan.label'), icon: 'fa-solid fa-coins'),
]" />
```

It includes the notices of `<x-ig::mode-info />`, so place only one of the two. Notices are sorted by severity (`danger`, `warning`, `info`, `success`), and the most severe one is open; of one type, `notices` go before the modes. Give each message a notice of its own instead of joining texts.

A `hint` is a tip a person may ignore for good. Hints show only when there is no other notice.

What the person opens or folds is kept in the `ig_notices` cookie for a year, until the set of shown messages changes: a new message starts again with the most severe one open. A message is recognized by its type, `testid` and label, so its description may hold a changing date or amount.

| `Notice` argument | Default | Description |
| --- | --- | --- |
| `type` | – | `danger`, `warning`, `info`, `success` or `hint`; any other value is `info`. |
| `description` | – | HTML of the message, printed as it is, so escape what comes from people. It follows the label, so it should not repeat it. |
| `label` | `null` | Short name of the message. Without one the message is named by its type. |
| `icon` | the type's icon | Font Awesome classes. |
| `testid` | `null` | `data-testid` of the notice. |
| `class` | `''` | Classes a script finds the notice by. |
| `hidden` | `false` | Renders the notice with `d-none`. A script that toggles the class dispatches `ig-notices-changed` on `window`, and the bar follows. |

The bar needs the `noticeBar` Alpine.js component, which `ig::common-js` registers, and the styles below.

### Notice Styles

> Styles the full-width notices above the page header as an icon and a short centred line of text, with no background, border or shadow.

The partial styles the notice bar above and a notice an application writes itself as `div.container-fluid.alert.alert-{type} > p`. Import it after `ig::common/mixins`, together with `ig::common/icon`:

```scss
$notice-max-width: 30em;

@import 'ig::common/notice';
```

The types `info`, `success`, `warning`, `danger` and `hint` each get an icon (circle-info, circle-check, lightbulb for a hint, and triangle-exclamation for both warning and danger) and a color, set by `$notice-{type}-color` and `$notice-{type}-icon`. The `p` markup draws its icon in CSS; the bar takes the icon of each notice. The other `$notice-*` variables set the column width, the icon width, the gap between notices and the text and link colors; give them before the stylesheet is imported.

### Foldable Styles

> A centered pill that folds a panel of secondary details away under a heading, with an animated open.

```scss
@import 'ig::common/foldable';
```

Wrap the panel in a `details.foldable` with the toggle in its `summary`; leave the element without `open` to start collapsed:

```html
<details class="foldable">
    <summary>@lang('…')</summary>
    <div class="foldable-panel">…</div>
</details>
```

The summary renders as a centered pill with a plus icon that turns into a cross while open, and the panel slides open where the browser supports `interpolate-size` (otherwise it just appears). The icon is drawn in CSS, so it needs no Font Awesome registration.

### Email Feedback Blade Component

> Renders a technical support email link with pre-filled subject and diagnostic data.

```html
<x-ig::email-feedback />
```

### Editable Blade Component

> Provides an Alpine.js `editable` data component for inline editing functionality.

```html
<x-ig::editable />
```

### Association History Blade Component

> Renders a chronological edit history for a model, grouped by author and 10-minute time windows. Requires the `AssociationHistory` trait on the model.

**Setup:**

1. Run the migrations; the package loads its own:

    ```bash
    php artisan migrate
    ```

2. Add the trait and declare which fields to track:

    ```php
    use InternetGuru\LaravelCommon\Traits\AssociationHistory;

    class Reservation extends Model
    {
        use AssociationHistory;

        protected array $associationHistoryTracked = ['status', 'note'];
    }
    ```

3. Optionally configure column label and label value translations in `config/ig-common.php`:

    ```php
    'association_history' => [
        'columns' => [
            \App\Models\Reservation::class => 'reservation.history.column',
        ],
    ],
    ```

    With corresponding translation keys like `reservation.history.column.status`, `reservation.history.column.status.pending`, `reservation.history.column.status.confirmed` and `reservation.history.column.note`.

4. Render the component:

    ```html
    <x-ig::association-history :model="$reservation" />
    ```

    Values are cut after 40 characters; `:value-limit="255"` shows longer ones.

    Optional `:limit` attribute (default `10`) controls how many entries are loaded.

The component derives the "new value" for each entry from the current model state and automatically reads the `created_by` field (override via `$associationHistoryCreatedBy`) to prepend a creation entry.

### Component Signatures Blade Component

> Renders an HTML comment listing all installed `internetguru/*` package names and versions. Only active in debug mode.

```html
<x-ig::component-signatures />
```

## Casts

### CarbonIntervalCast

> Casts a string to a `CarbonInterval` and back. Uses `CarbonInterval::fromString()` to parse and `forHumans()` (in English locale) to serialize.

```php
use Illuminate\Database\Eloquent\Model;
use InternetGuru\LaravelCommon\Casts\CarbonIntervalCast;

class Task extends Model
{
    protected $casts = [
        'duration' => CarbonIntervalCast::class,
    ];
}
```

### E164PhoneCast

> Stores a phone number in E.164 (`+420777123456`) whatever format it was given in, and stores an empty value as `null`. A value that is not a phone number throws `InvalidArgumentException`, so nothing that skips validation (a seeder, an `update()` call) can store one. Validate input with the [`Phone` rule](#phone-validation-rule) first.

```php
use InternetGuru\LaravelCommon\Casts\E164PhoneCast;

protected $casts = [
    'phone' => E164PhoneCast::class,
];
```

## Phone Numbers

Phone numbers are stored in E.164 and shown the way people write them. Input may come with a country code (`+420 777 123 456`, `00420777123456`) or without one (`777 123 456`, `777-123-456`), in which case the default region's code is added. Letters, extensions and numbers whose length does not fit their country are refused.

The default region is `ig-common.phone.default_region` (`IG_PHONE_DEFAULT_REGION`, e.g. `CZ`). When it is unset, an application that knows its country can name it, e.g. from a setting:

```php
PhoneNumber::resolveDefaultRegionUsing(fn () => PhoneNumber::regionForTimezone(settings('common.timezone')));
```

The resolver is called whenever the region is needed, so a changed setting applies at once; returning null falls back further. Register it in a service provider's `boot()`. `PhoneNumber::regionForTimezone()` gives a time zone's country (`Europe/Prague` → `CZ`, `UTC` → null), which suits an installation that stores its time zone but not its country. `PhoneNumber::regionForHost()` gives the country of a host's top-level domain when it is in `ig-common.phone.locale_regions` (`www.example.cz` → `CZ`, `.io` → null), so an application served on several country domains can read national numbers in each: `PhoneNumber::resolveDefaultRegionUsing(fn () => PhoneNumber::regionForHost(request()->getHost()))`.

Without either, the region comes from the installation locale, `app.locale` at boot: its own suffix (`en_US` → `US`) or the `ig-common.phone.locale_regions` map (`cs` → `CZ`). It is never the visitor's language, so an English-speaking guest of a Czech business still gets `+420`. Without a region, only numbers with a country code are accepted.

| Method | Description |
| --- | --- |
| `PhoneNumber::toE164($input, $region = null)` | The E.164 number, or `null` when the input is not a phone number. |
| `PhoneNumber::isValid($input, $region = null)` | Whether `toE164()` gives a number. |
| `PhoneNumber::format($number)` | International format, `+420 777 123 456`; North American numbers as `+1 (201) 555-0123`. A number of the default region is shown without its country code, `777 123 456`, when the page language belongs to that region (`cs` for `CZ`). A value that is not a phone number comes back as it is. |
| `PhoneNumber::href($number)` | The `tel:` URI. |
| `PhoneNumber::example($region = null)` | A formatted example number of the region, used in the validation message. |

The class lives in `InternetGuru\LaravelCommon\Support`. Formatting and parsing use [libphonenumber](https://github.com/giggsey/libphonenumber-for-php-lite).

Render a stored number as a dial link with the `phone` component. Without a number it prints the `empty` text, `—` by default:

```html
<x-ig::phone :number="$user->phone" />
<!-- <a href="tel:+420777123456" class="text-nowrap" data-testid="phone">+420 777 123 456</a>, or 777 123 456 on a Czech page -->
```

Fill an edit field with `PhoneNumber::format()` so people see the number the way they typed it; a national value converts back with the default region.

A page's language belongs to the default region when the current locale has that region as its suffix (`cs_CZ`) or maps to it in `ig-common.phone.locale_regions`, one region per language. To show local numbers without the country code on English pages of a US app, or German pages of an Austrian one, add `'en' => 'US'` or `'de' => 'AT'` to that map. Outside a request (console, queue) the locale is `app.locale`, so a number formatted there follows the installation's language.

The region is pinned when the application boots, before middleware sets the visitor's locale. Only model attribute writes go through the cast; `Model::query()->update()` and `DB::table()` bypass it, so convert with `PhoneNumber::toE164()` there.

## Keeping Pages Current

A page often shows data that others change while it is open. Polling with `wire:poll` re-renders and morphs the component on every tick even when nothing changed, which costs a render each time. The watcher asks instead: a cheap fingerprint of what is shown is compared on a shared clock, and only a change does anything on the page.

One clock serves every watcher on the page. Watchers with the same interval check on the same wall-clock seconds, so Livewire bundles their calls into one request. A tab that is hidden checks ten times less often and catches up when it is shown, when the window gets focus, and when the page returns from the back/forward cache. A failed check never replaces the page:

| Failure | What happens |
| --- | --- |
| offline | no checks; after 2 s offline a toast says the connection is lost, and once the browser is back online it hides, a success toast says the connection is restored, and the watchers check at once |
| network error, timeout, 5xx, 429 | retried after 15 s, 30 s, 1 min, 2 min and then every 5 min, back to the normal interval after the first success; from the third failure in a row the connection-lost toast shows, and the first success says the connection is restored |
| 401, 403, 404, 410, 419, or a redirect | the check was refused: signed out, access taken away, the record gone or the page expired. All watchers stop and the page reloads at once, even over an edit or in a background tab, so the server shows the login page (with laravel-user's sign-out notice where it applies), the error page or the fresh page; offline, it reloads once the connection is back. Refused again after that reload, before every watcher on the page has succeeded once, it shows the "changed" toast with a Reload button instead of reloading again |
| 404 while the home page does not answer | a proxy's 404 during a restart. A 404 counts as refused only when the home page answers, or has returned the same client error (4xx) for 30 seconds, as on the 503 page. Until then it is retried like a 5xx, so the page stays and recovers on its own |

A guest's watch check gets a plain 401 from the package's exception handler rather than a redirect to the login page.

These messages are warning toasts that look like every other toast; "Connection restored" is a success toast and "This page was updated." an info toast, both closing on their own 8 s after the page is first in front (visible, with its window focused), or after the pointer or focus leaves them, a newer one replacing the previous one. The browser builds them from templates in `<livewire:ig-messages />`, since they report the very moments a request fails, so a page without that component shows none. Only one warning shows at a time, and the newer state replaces the older, except that a lost connection never replaces a toast with Reload. Each closes with its ×; a closed Reload toast stays closed, and the connection-lost one comes back on the next disconnect. A page without a watcher shows nothing when the browser goes offline, unless its layout asks for the toast on every page with `<livewire:ig-messages :offline-everywhere="true" />`. On any page, a Livewire request that never reaches the server keeps the page and what was typed into it, and shows the connection-lost toast instead of reloading. So does one that gets a 404 or 5xx without an HTML page while the home page does not answer, as from a proxy during a restart.

The package's Livewire error handler leaves failed watch checks alone. An application with a Livewire `request` hook of its own skips them the same way:

```js
Livewire.hook('request', ({ payload, fail }) => {
    fail(({ preventDefault }) => {
        if (window.igWatch?.isWatchRequest(payload)) {
            return;
        }
        // …
    });
});
```

A push or any other script can ask every watcher to check at once with `window.dispatchEvent(new Event('ig-watch:check'))`. When the watching stops, `ig-watch:stopped` is dispatched on `window`, so an application's own background timer can stop too: on a found page change shown with Reload, and on a refused check. A found change the watcher reloads on its own dispatches nothing, so the page changes only once; the reload ends the timers.

No check runs while the user's own action does: a Livewire request, or a page being left by a form or a redirect. What such a check would find is the user's own doing, so a payment just accepted is not announced as a change before its redirect. If the user stays, the watchers check once the action ends. After a form or a redirect that led nowhere, such as a download, they stay quiet for 30 s and then check at their usual time. A check of a `WatchesForChanges` component sent in one request with an action, such as when closing a `wire:confirm` dialog focuses the page, does not report what the action changed.

An application's own background calls (e.g. a sync status) can fail as quietly: register their method names with `window.igWatch.addWatchMethods('syncStatus')`. Use names distinctive enough not to match a user action, since the rule holds for every component on the page. A typed value that rides along with a check, also of another component, counts with it, so its failure is quiet and retried.

A watched page whose sources cannot be rebuilt the same way in a later request (e.g. a model loaded with a partial `select`) would look changed on every check. The page watcher then reloads once and shows the notice instead of reloading again for the same change, or after three reloads in a row that each found another one.

### WatchesForChanges Trait

For a Livewire component that draws everything that can change. It refreshes in place, in one request: an unchanged fingerprint skips the render, so no markup is sent; a changed one renders the component as usual and shows "This page was updated.".

A value typed into a `wire:model` field rides along with the check and comes back, so the component refreshes even while the user types. Only when redrawing would disturb the user (a changed field without `wire:model`, an open modal or dropdown the morph would close, i.e. not under `wire:ignore` or `wire:ignore.self`, or a selection inside the component) does it ask the renderless `watchHasChanged()` instead; on a change it shows "This page changed in the background." with a Reload button and stops, and only Reload updates the page.

```php
use InternetGuru\LaravelCommon\Traits\WatchesForChanges;

class PendingReservations extends Component
{
    use WatchesForChanges;

    protected function watchFingerprint(): string
    {
        return md5(json_encode($this->items()));
    }
}
```

```blade
<div>
    <x-ig::watch :interval="15" />
    …
</div>
```

- The fingerprint must cover everything the view shows, including what changes with time alone, such as a status that turns expired. It is read once per request and stored on every render.
- Override `watchChanged()` to update state before the render a found change causes.
- Place `x-ig::watch` inside the component's root element. The default interval is 15 seconds.
- `message="…"` gives both toasts a text of its own; `:message="false"` shows no toast after an update, for a component that announces changes itself (a notification badge, its own message).

### Page Watch

For a page not drawn by one Livewire component, such as an order detail rendered by a controller. Register what the page shows, from the controller or the view:

```php
use InternetGuru\LaravelCommon\Support\WatchedPage;

WatchedPage::add($order, ...$order->vouchers);
WatchedPage::add([PaymentState::class, 'forOrder', [$order->id]]);
WatchedPage::message(__('order.paid'));
```

and place the watcher once in the layout:

```blade
<x-ig::page-watch />
```

It renders nothing on a page that registered nothing.

- A source must be rebuildable in a later request, so a model (by class, key and `updated_at`) or a static `[Class::class, 'method', [scalar arguments]]` callable. A closure is refused, and a deleted model counts as a change.
- A model implementing `InternetGuru\LaravelCommon\Contracts\HasPageFingerprint` adds `pageFingerprint()`, for a state that changes with time alone and leaves `updated_at` as it is.
- On a change, the page reloads unless that would lose typed text, a chosen file, an open modal or a Livewire change not sent yet. A ticked checkbox, a chosen option, an open menu or selected text does not stop it. It returns to the same scroll position with the same `<details>` open, and the message (or the default "This page was updated.") is flashed as an info toast.
- Otherwise "This page changed in the background." stays with a Reload button instead and watching stops; only Reload updates the page. The browser console says what stopped the reload, e.g. `a changed field: charge-note-4`, never the typed text.
- A change the page makes itself outside Livewire, such as a field saved by `fetch`, goes through `window.igWatch.ownChange(() => fetch(…))`: the page takes the state it sees afterwards for its own, while other pages open on the same record update. It runs the action at once, holds the checks until the action settles, and returns a promise of its result. A change made elsewhere since the page's last check counts as the page's own too, until the next change; call `window.igWatch.checkAll()` when the user starts editing, e.g. on the field's focus, to keep that window short. Give the action a timeout (`AbortSignal.timeout()`), since checks stay held while it runs, and set the saved field's `defaultValue` so it no longer counts as edited.

## Traits

### HasUuid32 Trait

> Formats, links and URLs for a model keyed by a 26-character Crockford Base32 code, such as one printed on a gift card.

```php
use InternetGuru\LaravelCommon\Traits\HasUuid32;

class Order extends Model
{
    use HasUuid32;
}
```

The code is read from the model's route key column (`getRouteKeyName()`). Override `uuid32Column()` when it lives in another column. Call `uuid32()` as a method: as a property, Eloquent would take it for a relation.

| Method | Description |
| --- | --- |
| `$model->uuid32()` | The stored code (e.g. `01jmabcdefghjkmnpqrstvwxyz`). |
| `$model->uuid32ForHumans()` | The code with dashes, uppercase (e.g. `01JM-ABCDEF-GHJKMN-PQRSTV-WXYZ`). |
| `$model->shortUuid32ForHumans()` | The last 7 characters of the dashed code, e.g. `TV-WXYZ`. |
| `$model->uuid32Url($usp)` | A URL to the model's `uuid32RouteName()` route, with the code as its first parameter without a URL default. |
| `$model->uuid32RouteName()` | The route `uuid32Url()` links to: the class name in kebab-case plural, e.g. `gift-cards.show` for `GiftCard`. Override it for another. |
| `$model->uuid32Link($content)` | An HTML link to the model. |
| `$model->uuid32Column()` | The column the code is read from. |

### HasUuid32Key Trait

> Keys a model by a random Uuid32 code, generated on creation, instead of an auto-incrementing number.

```php
use InternetGuru\LaravelCommon\Traits\HasUuid32Key;

class Order extends Model
{
    use HasUuid32Key;
}
```

- The key column holds 26 characters: `$table->char('id', 26)->primary()`. Reference it with `$table->foreignUuid32For(Order::class)->constrained()`, or `$table->foreignUuid32('order_id')`; `foreignIdFor()` would make a 36-character UUID column.
- A model switched from `HasUlids` changes what `foreignIdFor()` makes in the migrations that already exist: on a fresh database they would create 36-character UUID columns, or a native `uuid` type on PostgreSQL and MariaDB. Change them to `foreignUuid32For()` along with the model.
- Codes are random, so two records created at once do not share a prefix, and a printed code does not give away the next one.
- An older time-ordered key of the same format still counts as valid, so such records keep resolving from their routes.
- Route model binding refuses a value that is not a code with a 404 before it queries the database. It takes only the stored form, so a code typed as printed, uppercase and dashed, needs `Uuid32::normalize()` first, e.g. in a middleware that redirects to the stored form.
- Combine it with the `HasUuid32` trait for the formats, links and URLs of the code.

### Uuid32 Support Class

> `InternetGuru\LaravelCommon\Support\Uuid32` works with a code without a model.

| Method | Description |
| --- | --- |
| `Uuid32::generate()` | A new code: a random UUID in Crockford Base32, lowercase. |
| `Uuid32::isValid($value)` | Whether the value is a code: 26 characters of `0-9` and `a-z` without `i`, `l`, `o` and `u`. An older time-ordered key of the same format passes too. |
| `Uuid32::normalize($value)` | A code typed by hand in its stored form: dashes, spaces and case dropped. |
| `Uuid32::forHumans($value)`, `Uuid32::shortForHumans($value)` | The same as the trait's methods. |
| `Uuid32::toUuid($value)` | The RFC 4122 UUID a code made by `generate()` encodes, or `null`. |
| `Uuid32::fromUuid($uuid)` | The code of a version 4 UUID, or `null`. |

`toUuid()` and `fromUuid()` convert only codes made by `generate()`: a time-ordered key has the same format but its bits in other places, so `toUuid()` returns `null` for nearly all of them, and a wrong UUID for about one in 256.

## Rules

### Uuid32 Validation Rule

> Validates a 26-character Crockford Base32 code (no `I`, `L`, `O`, `U` characters), lowercase.

Can be used as a class-based rule or via the globally registered `uuid32` rule:

```php
// Class-based
use InternetGuru\LaravelCommon\Rules\Uuid32;

$request->validate([
    'code' => ['required', new Uuid32],
]);

// String-based (registered globally by CommonServiceProvider)
$request->validate([
    'code' => 'required|uuid32',
]);
```

### Phone Validation Rule

> Passes a value that `PhoneNumber::toE164()` can convert, and fails with an example of the default region's numbers. A field validated with it is sanitized with the `phone` pipeline whatever its name. Combine it with [`E164PhoneCast`](#e164phonecast) to store the number.

```php
use InternetGuru\LaravelCommon\Rules\Phone;

$request->validate([
    'phone' => ['nullable', new Phone],
]);
```

## Services

### GeolocationService

> Resolves an IP address to a geographic location using the `torann/geoip` package. Results are cached for 30 days and rate-limited (5 lookups per 60 seconds).

```php
use InternetGuru\LaravelCommon\Services\GeolocationService;

$geoService = app(GeolocationService::class);
$location = $geoService->getLocation('8.8.8.8');

echo $location->timezone; // "America/Chicago"
echo $location->country;  // "US"
```

Throws `GeolocationServiceException` on failure or rate limit.

## Notifications

### BaseNotification

> Abstract queued notification class that captures the requester (IP, user ID, URL) at creation time and sends via the `mail` channel.

Features:

- **Queued** with 10 retries and 2-minute backoff.
- **Retry middleware** via `LogNotificationFailure` — logs warnings on transient failures.
- Captures the requester's IP, authenticated user ID and current page URL; the footer names the IP and its time zone, looked up by geolocation when the mail is built.
- Raised in a queue job or by the scheduler, it has no requester, and the footer leaves the line out.
- Raised on someone else's behalf, e.g. staff accepting a customer's payment, call `->withoutRequester()` so the recipient does not see the staff member's address: `$order->notify((new PaymentReceived)->withoutRequester())`.
- Logs permanently failed notifications.

Extend this class to create your own notifications:

```php
use InternetGuru\LaravelCommon\Notifications\BaseNotification;

class OrderConfirmation extends BaseNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new \InternetGuru\LaravelCommon\Mail\MailMessage)
            ->setExtraMailData($this->getExtraMailData())
            ->subject('Order Confirmed')
            ->view(['html' => 'emails.order-confirmed', 'text' => 'emails.order-confirmed-text']);
    }
}
```

### MailMessage

> Extends Laravel's `MailMessage` with automatic reference number generation, no-reply detection, and extra mail data injection.

Features:

- Appends a random reference code (`Ref XXXXX`) to every subject line for tracking.
- Automatically detects no-reply addresses and adds a "replies not delivered" note.
- Supports arbitrary extra data (`setExtraMailData`) passed to email views (IP, timezone, user ID, etc.).

Available methods:

| Method | Description |
| --- | --- |
| `->to($address, $name)` | Set one or multiple recipients. Accepts a single address or an array of `[email => name]` pairs. |
| `->withoutRefNumber()` | Suppress the `Ref XXXXX` suffix from the subject and footer. |
| `->setRefNumber($ref)` | Override the auto-generated reference code. |
| `->setExtraMailData($data)` | Merge additional data passed to the email view. |

### Mail Logging

> All sent mail notifications are automatically logged to the `mail_logs` database table via the `LogSentNotification` listener.

`php artisan migrate` creates the `mail_logs` table from the package's own migrations. A failure to write the log is logged as an error and never fails the sent mail.

Logged fields: `to`, `replyto`, `subject`, `notification` (the notification class), `created_at`, `updated_at`. The body is not kept, because it can carry sign-in PINs and links; the `body` column stays only for older rows and is emptied by the 2026-11-14 migration.

Rows older than 90 days are deleted once a day by `model:prune`, which the package schedules itself, so the application only needs the scheduler running. Set `IG_MAIL_LOG_DAYS` (config `ig-common.mail_log_days`) to keep them for another number of days, or to `0` to keep every row.

## Exception Handling

> The package registers a custom exception handler that provides user-friendly error pages and JSON responses for common HTTP errors (401, 402, 403, 404, 419, 429, 500, 503).

Features:

- **Read-only mode**: `DbReadOnlyException` returns a 503 response (JSON or redirect with error).
- **Connection errors**: A failed connection or a timeout of Guzzle or Laravel's HTTP client returns a friendly error message.
- **Rate limiting (429)** and **session expiration (419)**: Handled with translated messages.
- **Forged Livewire requests**: A request the component cannot take (an unknown component or event, a missing or mistyped argument) gets the error page with 400, without a reload. It is logged at debug, a refused argument as a warning, since a visitor can cause one too, e.g. by clearing a number field bound to an `int` argument. An error inside a component's own code, or in a job it runs, stays a 500 and is reported. Livewire's own 419 for an unknown method is kept.
- **Debug mode**: Uses `dd()` for detailed exception inspection.
- **JSON support**: Returns JSON responses when the request expects JSON. A server error (5xx) carries a general message, unless it is a `ShownHttpException`.
- Redirects to the previously tracked page (via `SetPrevPage` middleware) on error.
- **Unknown addresses**: A `Route::fallback` in the `web` group answers 404, so the error page has the session. An application's own fallback route takes precedence.
- **503 background refresh**: The 503 error page says it refreshes itself and checks the home page every 5 seconds, each check limited to 4 seconds; it never polls its own address, so a single-use link is not used up. It reloads at once when the home page answers, or after the same client error (4xx) there has lasted 30 seconds, so a proxy's 404 during a restart is waited out. It keeps waiting on a server error or a network failure, and without JavaScript it reloads every 30 seconds. When the address still answers 503 right after such a reload, it waits out the rest of the minute before checking again, so it reloads at most once a minute. The `Retry-After` of `artisan down --retry` is kept.
- **Testing**: Exceptions are left to Laravel, except HTTP errors on HTML pages, which render the styled error page as in production.
- **A message of your own**: `throw new ShownHttpException(404, __('cards.hidden'))` renders the error page with its status and title but that message instead of the status's default text. Pass only text written for the visitor; the message of a plain `HttpException` or `abort()` is never shown, so technical details stay off the page.

The test pages `/error` and `/error/<code>` show each error page, except in production, where they answer 404.

Every error page is one self-contained view, `ig-common::errors.page`: inline styles, the status code and title, the message and a link home, with no application layout, components, assets, Livewire or session. The response reaches the web middleware without a `Content-Type`, so they inject no reCAPTCHA, Umami or robots tag into it. It renders even when what the layout needs is what failed. A client error (4xx) is shown in the locale the application resolved; a server error (5xx) follows the browser's `Accept-Language` among the application's `languages` that have translations, falling back to English, as it may come before the locale middleware. To restyle the pages, override `resources/views/vendor/ig-common/errors/page.blade.php` and keep it self-contained.

### Wrapping package pages in the application layout

`ig-common::layouts.base` renders the package's own pages, such as the error list and the i18n page: their heading, description and the page itself, with no page frame. Error pages do not use it; see above. Applications override it in `resources/views/vendor/ig-common/layouts/base.blade.php` to put it inside their own layout component, with whatever slots that layout has. The view receives these props:

- `view`: the page to include, relative to `prefix`, e.g. `i18n.index`.
- `prefix`: the view namespace of the page, `ig-common::` by default.
- `props`: the data for the included page.
- `title` and `description`: the heading and the line under it. When null, they fall back to the `layouts.{view}.title` and `layouts.{view}.description` translations of `prefix`.

```blade
@props([
    'view',
    'prefix' => 'ig-common::',
    'props' => [],
    'title' => null,
    'description' => null,
])

@php
    $title = $title ?? __("{$prefix}layouts.$view.title");
    $description = $description ?? __("{$prefix}layouts.$view.description");
@endphp

<x-app>
    <h1>{{ $title }}</h1>
    @if ($description)
        <p class="lead">{{ $description }}</p>
    @endif

    @include("$prefix$view", $props)
</x-app>
```

## Logging

The package defines the `deprecations` log channel at boot from `logging.deprecations.channel` (`LOG_DEPRECATIONS_CHANNEL`, `null` by default), unless `logging.channels.deprecations` is already set. Laravel would otherwise add it only on the first deprecation, which under Octane misses the request's config copy and ends in the emergency logger.

Under phpunit and Pest, the default log channel is `null`, so test runs stay out of `storage/logs`, which they share with the running application. `LOG_CHANNEL` does not change this, because an application's `.env` usually sets it to `stack`. Tests that check logging use `Log::spy()` or `Log::shouldReceive()`, which are not affected.

### JsonDailyLogger

> A custom Monolog logger that writes JSON-formatted daily rotating log files enriched with request context.

Each log entry includes, under `extra.context`:

- **User**: `user.id` (if authenticated).
- **Session**: `session`, the first 12 hex digits of the session ID's SHA-256, so lines of one visit can be grouped (null without a started session).
- **App info**: Git `branch` and `commit`.
- **Request info**: `request_info` with `url` (the path), `ip`, `http_method` and `server`.

It deliberately leaves out names, email addresses, request input, the raw session ID, the referrer and the user agent, so the log holds no personal data or secrets on its own. Pass what a line is about in its context, as ids: `Log::info('Settings updated', ['setting_ids' => $ids])`.

Configuration in `config/logging.php`:

```php
'channels' => [
    'json_daily' => [
        'driver' => 'custom',
        'via' => InternetGuru\LaravelCommon\Logging\JsonDailyLogger::class,
        'path' => storage_path('logs/app.log'),
        'days' => 14,
        'level' => 'debug',
    ],
],
```

## Localization

The package includes translations in **English** (`en`), **Czech** (`cs`), and **Danish** (`da`) for:

- **Error pages** (`errors.php`) – HTTP status messages and descriptions.
- **Layout strings** (`layouts.php`) – Footer, email templates, support links, and UI labels.
- **System messages** (`messages.php`) – Validation messages, email labels, and demo mode warnings.
- **Navigation** (`navig.php`) – Breadcrumb labels for routes.

## Publishing Assets

You can publish package assets to customize them. The migrations cannot be published: `migrate` runs the package's own.

```bash
# Publish configuration
php artisan vendor:publish --tag=ig-common:config

# Publish views for customization
php artisan vendor:publish --tag=ig-common:views

# Publish language files
php artisan vendor:publish --tag=ig-common:lang
```

## Considerations

Changes worth considering that were not carried out yet: what to do and why.

- **Label bubble: keep its state over a Livewire update.** An update restores `hidden` and `aria-expanded` from the server, so a bubble opened by the user closes and one started with `open` shows again, while `isBubbleOpen` stays as it was. Set both again after a morph, then drop the note at `open` in this README.
- **Notice bar: keep its state in Safari for longer than a week.** Safari drops a cookie written by a script after 7 days, so the bar forgets what was folded. Let `NoticeBar` send `ig_notices` again from the server, as `LabelBubble::renewCookie()` does. Nothing in the applications to remove.
- **Label bubble: align it with a chip at the left edge of a panel.** Centered under the chip, the bubble reaches over what is left of the panel, such as the tabs of giftcarder's settings. Offer a bubble that starts where its chip does.
- **giftcarder, ohana-laravel: use `<x-ig::inactive>`.** Both have a component of their own for an unavailable action, `<x-inactive-button>` with `.btn-inactive` and `<x-no-permission>` with `.is-inactive`. Replace and delete them once they update to laravel-common 15.2. In ohana-laravel also let the provider styles in `_users.scss` and `_sign-in.scss` match a `button`, as laravel-user's do, or paused provider buttons look different.
- **Applications: show tooltips.** `<x-ig::inactive>` tells its reason in a Bootstrap tooltip, which an application has to initialize itself (see giftcarder's `resources/js/bootstrap-init.js`). When they update to 15.2: steakgrill and bookshelf initialize none on their own, and giftcarder_www, martapavelka and internetguru-laravel only those on the page at load, not those Livewire adds. Consider initializing them in `ig::common-js`.
- **Safe mode: turn it on more precisely and keep it on longer.** First read `Safe mode would have turned on` in the logs for a few weeks, then set `IG_SAFE_AUTO=on`. Only if the log shows a need: turn it on also when registrations, feedback or orders reach five times the usual hour and at least 50, and end it only after 15 quiet minutes, doubling its length up to 4 days when it returns within 24 hours of the last end. Nothing in the applications to remove.
- **Safe mode: close the application (503) on proof of harm.** Never because of traffic alone, and until a person runs `artisan up`, which should turn safe mode on and accept the current state. Conditions, each only logged first: a damaged database (`ig-common:check-database` logs it already), a lost order, card, payment or user, code that differs from the deployed one, and a manager or admin whose role the application never granted. Needed first: docker-ansible must not end this 503 on a deploy, which now runs `artisan up`, and Grafana must alert on it, as no email is sent.
- **Safe mode: routes open only from a role up.** Let an application list routes that answer 403 below a role in safe mode. This package knows no roles, so laravel-user would supply the check. Sign-in and sign-out must stay open, and open Livewire pages need the check on their updates too.
- **Safe mode: mask emails and phones.** Add a shared helper that masks them below a manager, except one's own. Sorting and filtering by a masked column would still reveal it.
- **Applications: update to laravel-common 15 together with its packages.** Raise the constraints to laravel-common `^15.0` and, where used, laravel-user `^12.0`, and update laravel-feedback (8.18), laravel-model-browser (10.9) and laravel-recaptchav3 (1.10) in the same step, as older releases do not allow it. laravel-user 12 also brings a migration. Remove this note once the applications are updated.
- **Human check: try it in a real browser before switching it on.** The script of the check page has no automated test. In one application, set Cloudflare's test keys and pass the check from a page and from a form, before the first application sets `IG_HUMAN_CHECK=true`. Also consider a text of its own for too many tries (429), which now blames cookies and content blockers, and comparing the `hostname` Cloudflare returns if applications ever share the keys. Nothing in the applications to remove.
- **Human check: Czech for Slovak browsers.** The check page (`HumanCheck`) is in English or the application's default language for a browser that asks only for Slovak, while pages and server errors fall back to Czech. Share the rule of `Handler::serverErrorLocale()` with it. Nothing in the applications to remove.
- **Applications: check the throttle mode when updating to 15.0.0.** An empty `IG_THROTTLE_MODE`, or a `throttle.mode` in `config/ig-common.php` without a default, now fails every web request, and tests do not catch it because they turn the throttle off. Check each application and its server's `.env`, then remove this note.
- **Applications: drop the throttle mode override.** internetguru-laravel, martapavelka and ohana-laravel set `throttle.mode` to `enforce` in `config/ig-common.php`, which is the package's default since 15.0.0. Once an application updates to it, and not before, as 14 only logs by default, remove the `mode` line and its comment, and the whole `throttle` key where nothing else is in it.
- **laravel-user, giftcarder: count IPv6 guests by network in route limits too.** Laravel's own `throttle:` middleware counts single addresses, so a guest on IPv6 can still reset the PIN verification limit (laravel-user, `throttle:5,10`) and the order resend limit (giftcarder, `throttle:3,1`) by changing the address. Once `Throttle::guestAddress()` is released, replace both with a named limiter or budget that counts by it.
- **Mail log: store the bare address.** `LogSentNotification` stores the whole header in `mail_logs.to` and `replyto`, e.g. `To: jane@example.com`. Store only the addresses, from `getAddresses()`, and decide whether to strip the prefix from the rows already stored.
- **Applications: update to 9.6.2 or later.** Apps on an older version still log names, email addresses and form input on every line, and keep email texts with sign-in PINs. giftcarder, steakgrill and martapavelka are updated; the other apps deployed by docker-ansible (moss, petrolbusiness, cut-tech, ak-beranek, vokom and the rest in its `group_vars`) are not. Each needs `migrate` in the same deploy as the update, since mail fails without the `notification` column; do not publish the migrations, `migrate` runs the package's own.
- **Security: keep values out of database error texts in the log.** Query values are masked in the SQL of a failed query since 14.0.0, but MySQL and MariaDB quote the value in their own error text (`Duplicate entry 'jane@example.com' for key 'users_email_unique'`), and PostgreSQL does too (`Key (email)=(…) already exists`). Mask quoted values in the message of a `QueryException` and of the driver exception it wraps in `RedactingJsonFormatter` and `RedactSecrets`, keeping the constraint name. Nothing in the applications to remove.
- **Applications: try the device's share menu on an Android phone.** Automated tests replace `navigator.share`, and only an iPhone has opened the real menu so far. Over HTTPS, open "Share via…" on Android, check the shared title and URL, and that closing the menu shows no error. Nothing in the applications to remove.
- **giftcarder_www: keep the footer's link styles off buttons.** Its `resources/sass/layout/_footer.scss` styles every link in the footer (`.site-footer a`, `.frow a`), which holds the share modal too, so the "Share via…" button would get dark text on blue, aligned left. Scope both rules to `a:not(.btn)` when that application updates to the version with the button.
- **Remember a guest's language.** laravel-user's `SetAppLocale` keeps a guest's chosen language only in the session, so it is lost when the session expires or the browser closes, and the guest gets the browser-detected language again. Also store it in a long-lived cookie (for example five years, renewed on each switch), read it after the session and before browser detection, and keep it out of cookie encryption if it should be readable without the app key. Signed-in users already keep theirs in `users.lang` and are not affected.
- **MCP server for customers' AI assistants.** Let a customer's AI assistant use an application the way the customer would in the browser, for example to book a table or buy a gift card. Each application registers its customer actions as MCP tools that reuse the existing validation, permissions and checkout. The assistant signs in as the customer (for example through OAuth), and payments and other binding steps still need the customer's confirmation. Remove any application endpoints built only for AI or chatbot access once it is in place.
- **JS API to embed the frontend on third-party websites.** Provide a small JS loader and API so a third-party website can show a tailored part of an application, such as a widget, form or listing, with its own configuration, sign-in and styling. Settle CORS and CSRF on foreign domains, and consider sharing action definitions with the MCP server so each customer flow is described once. Replace any iframe or copy-paste embeds in applications once it is in place; laravel-scripts may take the bundle's build step.
- **Modal: let a pop-up attached to `<body>` keep the focus.** The modal keeps Tab inside the topmost open modal, so a date picker, Tom Select or Popper dropdown that a widget inside a modal renders at the end of `<body>` has its focus pulled back to the modal's first control. Nothing in the packages does this yet. When an application needs such a widget, add an opt-out the Tab handler in `modal-script.blade.php` respects, such as a `data-ig-modal-focus` attribute on the pop-up, document it in the modal section, and drop any workaround the application added.
- **Toasts: keep a success or info toast when another message arrives.** `messages.blade.php` removes a self-closing toast from the server's list as soon as it shows, so the next `ig-message` re-renders the list without it and it disappears early, also unseen in a background tab. Remove it from the list only once it has closed, without meeting a sign-in that has just replaced the session.
- **Toasts: a subtle type icon in the background.** The letter-sized type icon before a toast's message was dropped in favor of the colored border alone. Consider instead a big, dark icon of the type (a check in a circle for success, an exclamation mark in a triangle for an error or warning) drawn faintly in the toast's background, perhaps only part of it, cut off by the toast's edge, so the type reads at a glance without taking space from the text. The dropped version, in `resources/sass/_messages.scss` up to 10.12.0, has the Font Awesome shapes cropped to their bounds and drawn as a CSS mask, which a background icon could reuse.
- **docker-ansible: serve the maintenance page while a container restarts.** Traefik has no route for a restarting application and answers its own bare 404, so a page opened or refreshed at that moment stays on it. An open page already waits the restart out through `resources/js/site-check.js`. Add a low-priority fallback route for the hosted domains that serves `templates/maintenance.html` with a 503. Keep the check here, since it also covers other proxies; nothing in the applications to remove.
- **Applications: enable the privacy page or opt out of its test.** The shared `CommonTests` suite now checks the footer privacy link for every application by default, so each one must enable the `/privacy` page (`IG_PRIVACY_PAGE`) and set its contact email (`IG_PRIVACY_EMAIL`, or `PrivacyPolicy::resolveEmailUsing()`), or pass `CommonTests::register(privacy: false)` when it has no public privacy page. The apps deployed by docker-ansible (moss, petrolbusiness, cut-tech, ak-beranek, vokom and the rest in its `group_vars`) have not enabled it yet; coordinate it with the mail-log update above. Drop this item once every application has enabled the page or opted out.
- **reCAPTCHA notice: a real visibility check needs a browser test.** The `CommonTests` reCAPTCHA test now rejects the usual CSS hiding (`d-none`, inline `display:none`, etc.) by parsing the static HTML, but it computes no styles, so an off-screen, zero-size or transparent notice still passes. For a true guarantee, add browser-test infrastructure to the package and assert computed visibility there; drop the static-HTML heuristic in `CommonTests::visible()` (covers the reCAPTCHA notice and the privacy link) once that exists.
- **giftcarder, steakgrill: drop the applications' own submit scripts.** `resources/js/form-submit.js` (giftcarder) and `resources/js/submit-form.js` (steakgrill) enable a clicked button again after a second, although the submit guard still ignores it. Once the application uses 14.17.1, delete the script and its import, and check a form sent by a click.

## License & Commercial Terms

### License

Copyright © 2026 **Internet Guru**

This software is licensed under the [Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International (CC BY-NC-SA 4.0)](http://creativecommons.org/licenses/by-nc-sa/4.0/) license.

> **Disclaimer:** This software is provided "as is", without warranty of any kind, express or implied. In no event shall the authors or copyright holders be liable for any claim, damages or other liability.

### Commercial Use

The standard CC BY-NC-SA license prohibits commercial use. If you wish to use this software in a commercial environment or product, we offer **flexible commercial licenses** tailored to:

* Your company size.
* The nature of your project.
* Your specific integration needs.

**Note:** In many instances (especially for startups or small-scale tools), this may result in no fees being charged at all. Please contact us to obtain written permission or a commercial agreement.

**Contact for Licensing:** [info@internetguru.io](mailto:info@internetguru.io)

### Professional Services

Are you looking to get the most out of this project? We are available for:

* **Custom Development:** Tailoring the software to your specific requirements.
* **Integration & Support:** Helping your team implement and maintain the solution.
* **Training & Workshops:** Seminars and hands-on workshops for your developers.

Reach out to us at [info@internetguru.io](mailto:info@internetguru.io) — we are more than happy to assist you!
