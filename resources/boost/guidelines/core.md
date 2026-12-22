# Laravel Common (internetguru/laravel-common)

Shared foundation of every Internet Guru application: Blade components, input sanitization, middleware, macros, labels, Base32 codes (`Uuid32`), notifications and error pages. The full reference is `vendor/internetguru/laravel-common/README.md`; read the relevant section before using a feature for the first time.

## Components (`x-ig::`)

- Build forms with `x-ig::form` (it adds a reCAPTCHA v3 field whenever laravel-recaptchav3 is enabled, which it is not locally, in tests or for signed-in users; pass `:recaptcha="false"` to turn it off), `x-ig::input` (the slot is the label; `type` is any native input type, or `textarea`, `checkbox`, or `select` with `:options` as a list of values, `id`/`name` pairs, or a keyed array with `useoptionkeys`; `:defaultToday="true"` fills an empty `type="date"` with today, except under `wire:model`; `tooltip="…"` adds an info icon after the label, a Bootstrap tooltip) and `x-ig::submit`. They render labels, validation errors and old input.
- Other components: `card`, `card-row` (a carousel that overflows shows drag handles between cards; ←/→ page the carousel on screen, so no key handling of its own is needed), `modal` (opened with `window.igModal.open(id)`), `label`, `page-heading` (the `h1` with a remark in the slot: with `badge`, a label above the heading with the remark as its tooltip, or below the heading with `:tooltip="false"`, where `description-variant` may give it a variant of its own; without it, the remark below the heading; a `badge` slot replaces the label with markup of your own; `variant` info, success, warning or danger colors the badge (info when empty) and gives the remark below the heading its icon, which a remark without one lacks; styles from `ig::common/page-heading`), `breadcrumb` (folds into a menu on a phone; `mark` takes a small logo URL, `items` replaces the parsed levels; styles from `ig::common/breadcrumb`), `print-button`, `share-page`, `copy-url`, `tag-cloud`, `editable`, `association-history`, `footer`, `lang-switch`. Check a component's class in `src/View/Components` for its props before using it.
- Session flashes (`success`, `errors`) are shown by `<livewire:ig-messages />`. From a Livewire component, show a message with `$this->dispatch('ig-message', type: 'success', message: __('…'))`.
- Package views are namespaced `ig-common::`, translations `ig-common::file.key`. An application overrides a view in `resources/views/vendor/ig-common`. Error pages are one self-contained view, `ig-common::errors.page`, without the application layout; restyle them by overriding `resources/views/vendor/ig-common/errors/page.blade.php` and keep it free of layouts, components and assets. To show a reason of your own on an error page, throw `InternetGuru\LaravelCommon\Exceptions\ShownHttpException` with the status and a translated message; the message of `abort()` or a plain `HttpException` is never shown. The package's own pages (error list, i18n) render `ig-common::layouts.base`, which applications override to wrap it in their layout; its props are in the README under "Wrapping package pages in the application layout".
- Sass and JS come in through Vite aliases: `@import 'ig::common/variables'`, `'ig::common/card'` and so on in `app.scss`, and `import 'ig::common-js'` in `app.js`, which registers the Alpine components `editable`, `print`, `clearable`, `cardRow`, `tagCloud`, `igWatch` and `igPageWatch`.
- The notices above the header (demo, read-only, laravel-user's system message and hints) are Bootstrap alert bars unless `app.scss` imports `ig::common/notice`, which draws them as an icon and a short centered line; tune them with the `$notice-*` variables rather than restyling `.alert` in the application.

## Icons

- Render icons with `<x-ig::icon name="fa-solid fa-fw fa-phone" />` (the classes an `<i>` would have; other attributes go on the `<svg>`; `Icon::html()` from PHP) and import `ig::common/icon` in `app.scss`. It needs no Font Awesome registration and fails the render on an unknown icon outside production. The package's components already use it.
- Link the favicons, Apple touch icon and web app manifest with `<x-ig::app-icons />` in the head, instead of hand-written `<link>` tags or a static `public/site.webmanifest`. Icon files go in `public/` under standard names (`favicon.ico`, `favicon.svg`, `favicon-32x32.png`, `favicon-16x16.png`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`); the package serves `/site.{locale}.webmanifest` named from `layouts.app_name` in that language, without a session. Icons from elsewhere, such as uploads: bind `Contracts\ProvidesAppIcons`.

## Keeping pages current

- Never use `wire:poll` or a focus `$refresh` to keep data current. A Livewire component that draws everything that can change uses the `WatchesForChanges` trait with `watchFingerprint()` and `<x-ig::watch />` in its view; it refreshes in place, and only when the fingerprint changed. A page not drawn by one Livewire component registers what it shows with `WatchedPage::add($model, …)` (models or static `[Class::class, 'method', [scalars]]`, never closures) and the layout carries `<x-ig::page-watch />` once.
- A fingerprint covers everything the view shows, including states that change with time alone (a model implements `HasPageFingerprint` for those).
- An application's own Livewire `request` fail hook skips background checks with `window.igWatch.isWatchRequest(payload)`. A push asks for an immediate check with `window.dispatchEvent(new Event('ig-watch:check'))`.

## Labels

- A fixed set of values (status, role, payment type) is a backed string enum implementing `InternetGuru\LaravelCommon\Contracts\HasLabel` with the `RendersLabel` trait. It defines `label()` (a `match` with literal translation keys) and `variant()` (a theme color drawn in its palette tone, or null), and renders with `toLabelHtml()`. Cases without a variant get distinct colors from `Support\Palette`; override `labelColor()` to force a slot (integer) or a color of its own on a case.
- A value without a fixed set, such as a branch name from the database, is rendered with `InternetGuru\LaravelCommon\View\Components\Label::html($text, seed: $stableValue)`. The color is hashed from the seed, so seed on something that does not change with the locale. Two values may share a color; when a set must differ, give each `color` its slot from `Palette::colors()`.
- In Blade, use `<x-ig::label text="…" variant="success" />`. In PHP that returns markup (model browser formatters), use `toLabelHtml()` or `Label::html()`.

## Input sanitization

- Every validation (`$request->validate()`, Livewire `$this->validate()`, `validator()`) sanitizes input first, driven by `config/ig-common.php` → `sanitize`. That is why applications validate in controllers and Livewire components without Form Requests.
- **A new input field must resolve to a pipeline.** It is matched by field name (exact or glob such as `*_email`) or by one of its validation rules. Otherwise `UnmappedInputException` is thrown while `APP_DEBUG` is on, and the `strict` pipeline plus a log entry apply in production. When adding a field whose name and rules don't identify it, add it to `sanitize.types`. Requests matching `sanitize.except_paths` (the debugbar's `_debugbar/*` by default) are left alone.
- Livewire components with dynamic property names use the `SanitizesInput` trait (`sanitizeTypes()`), and read the cleaned values from what `validate()` returns.
- Passwords, `_token` and `#[Locked]` properties are never touched.

## Behavior to keep in mind

- All middleware is registered in the `web` group automatically. Unknown addresses reach the 404 page through a package `Route::fallback` in that group, so start the session in `web`, not globally.
- `CheckPostItemNames` rejects POST field names containing a dot outside production. `PreventDuplicateSubmissions` rejects an identical POST within a minute. `TimezoneMiddleware` stores `display_timezone` in the session.
- **Throttling:** `ThrottleRequests` counts every request per account or guest address in a `read` and a `write` budget (`ig-common.throttle`, log-only until `IG_THROTTLE_MODE=enforce`, off in unit tests).
  - Limit a page or value more strictly with a named budget in `ig-common.throttle.budgets`: its `routes`, `Throttle::exceeded('name')` in code, and its own `mode` to enforce before the global budgets do.
  - Let staff past one with `Throttle::exemptUsing()` at boot, and list webhooks in `ig-common.throttle.except`.
  - Never re-enable an application `throttle:web` limiter.
- **Logging:** `LogRequest` logs every non-GET request at debug when `IG_LOG_REQUESTS=true`, and is off by default.
  - Log what happened as an audit line instead (`Log::info('Order paid', ['order' => $order->id])`), with ids rather than names, e-mails or input, since `JsonDailyLogger` adds only the user id, a session hash, IP, method, path, host, branch and commit.
  - `JsonDailyLogger` masks only secret URL query parameters (`key`, `*_key`, `*token`, `*secret`, `*password`, `*signature`, `code`, `pin`) in messages and exception messages, so never put other secrets into a log message.
- **Images:** give every image both dimensions and an alt, and serve local photos through `<x-ig-images::img>`, never `Vite::asset()`. `ReportImageProblems` logs local photos not served by laravel-images (error), images missing `width`/`height` (warning) or `alt` (notice), and `alt=""` (info), and outlines them in debug mode (`/image-check` shows each kind).
- The queue connection must not be `sync` outside unit tests; the provider throws at boot.
- With the package's `TranslationServiceProvider` in place, a missing translation key or parameter throws `TranslatorException` outside production. A missing key fails the page and its tests.
- `ReadOnlyServiceProvider` (when registered and `app.readonly` is true) blocks write queries with `DbReadOnlyException`.

## Helpers

- 26-character Base32 codes: the `HasUuid32Key` trait for a random key generated on creation (referenced with `foreignUuid32For()` or `foreignUuid32()` in migrations), the `HasUuid32` trait on models (`uuid32()`, `uuid32ForHumans()`, `shortUuid32ForHumans()`, `uuid32Url()`, `uuid32Link()`, read from the route key column), `Support\Uuid32` without a model (`generate()`, `isValid()`, `normalize()`, `forHumans()`, `shortForHumans()`, `toUuid()`, `fromUuid()`), validated with the `uuid32` rule or `new Uuid32`.
- When the application registers the `SetAppLocale` middleware (`Http\Middleware\SetAppLocale`, not registered automatically), it picks the locale from `?lang=`, the session, `Accept-Language`, then `app.locale`. `LANG_DOMAINS` maps languages to domains. Don't set the locale by hand in controllers; laravel-user's subclass adds the signed-in user's language.
- Phone numbers are stored in E.164: validate with `new Phone` (`Rules\Phone`), cast with `E164PhoneCast`, show with `<x-ig::phone :number="…" />` and fill edit fields with `Support\PhoneNumber::format()`, which drops the country code of a local number on a page in the region's language. Input without a country code takes `IG_PHONE_DEFAULT_REGION`, else the region of `app.locale`.
- Macros: `Str::ref()`, `Number::currencySymbol()`, `$date->dateForHumans()`, `dateTimeForHumans()`, `timeForHumans()`, `toDisplayTimezone()`. `Number` follows the app locale, so format money with `Number::currency($amount, precision: …)`.
- Notifications extend `BaseNotification` (queued, retried) and build mail with `InternetGuru\LaravelCommon\Mail\MailMessage`. Sent mail is logged to `mail_logs`, whose rows the package prunes after `IG_MAIL_LOG_DAYS` (90) days through the scheduler.
- `AssociationHistory` trait plus `$associationHistoryTracked` records field changes, shown by `<x-ig::association-history :model="…" />`.
- Shared tests: `CommonTests::register(languages: […], demo: …)` (`breadcrumb: false` for a site designed without one) (`InternetGuru\LaravelCommon\Testing`) in one Pest file, e.g. `tests/Feature/CommonTest.php`, checks the layout, language switch, error and i18n pages. Components carry `data-testid` attributes (`breadcrumb`, `lang-switch`, `input-{id}`, `submit-button`, `form-{testid}`, `system-message-{type}`); select them in browser tests as `@input-email`.
