# Change Log
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [15.14.1] - 2027-01-02

### Fixed

- A message of the notice bar once closed stays closed on every page, whatever else is shown there; closing one on a page with other messages opened it again. An error stays closed for a day, the others for a year. A message opened from its chip is open on that page only. Every message opens once more after the update.

## [15.14.0] - 2027-01-02

_Stable release based on [15.14.0-rc.1]._

## [15.14.0-rc.1] - 2027-01-02

### Fixed

- The bubble of `<x-ig::label-bubble>` stays open or closed as the person left it when Livewire updates the page.
- The notice bar remembers for a year in Safari too, instead of a week, which message is open.

## [15.13.0] - 2027-01-02

_Stable release based on [15.13.0-rc.1]._

## [15.13.0-rc.1] - 2027-01-02

### Added

- `<x-ig::label-bubble>` and `<x-ig::page-heading>` take `remember`, a key of what the badge means: the bubble starts open and, once closed, stays closed on every page with that key. The `ig_bubbles` cookie keeps it.
- `<x-ig::copy-text>` is a button that copies a plain value, such as a code or an account number.
- `window.igCopy(text, { html, error })` copies a text or formatted content, tells whether it worked and shows the error.

### Changed

- `<x-ig::copy-url>` needs `ig::common-js`.

### Fixed

- `<x-ig::copy-url>`, as in the share modal, also copies over plain HTTP, where it always failed.

## [15.12.0] - 2027-01-01

_Stable release based on [15.12.0-rc.1]._

## [15.12.0-rc.1] - 2027-01-01

### Fixed

- The hourly cleanup of a file cache also deletes the visitors' locations stored before 15.11.0, which never expired. Do not run `cache:clear` for it, as 15.11.0 advised at first: it also deletes tokens, locks and counters an application keeps in the cache.

## [15.11.0] - 2027-01-01

_Stable release based on [15.11.0-rc.1]._

## [15.11.0-rc.1] - 2027-01-01

### Changed

- The installation instructions recommend keeping the request counters in files, with `cache.limiter` in the application's `config/cache.php`.
- A visitor's location is cached for 30 days instead of forever.

### Fixed

- A cached location loads where `cache.serializable_classes` is `false`, which failed on its second use.

## [15.10.0] - 2027-01-01

_Stable release based on [15.10.0-rc.1]._

## [15.10.0-rc.1] - 2027-01-01

### Added

- `Icon::exists()` tells whether a name is a known icon, without reporting a bad one.
- The lists of the footer have the classes `ig-footer-tools` and `ig-footer-copy`.

### Changed

- The badge of `<x-ig::page-heading>` opens its description in a bubble on a click instead of a tooltip, so it may hold links, but only inline elements. It needs `ig::common-js`.

### Fixed

- A timeout after the connection is made shows the connection error again instead of a general 500, which Guzzle 8 caused.
- A checkbox of `<x-ig::input>` keeps its `value`, so ticking one of a group no longer ticks them all.
- A page behind an ability without a model, such as `can:manage-settings`, is no longer missing in the breadcrumb, and an ability gets all models of its route.
- A page opened with the address of a dialog, such as `#share-page`, no longer scrolls to the footer. Remove an application's own `position` of `.ig-modal`.
- Closing a dialog with no element to give the focus back to, such as one the address opened, gives it to the button that opens the dialog, named by `aria-controls`.
- A link styled as a button keeps its own bottom border instead of a link's underline.

## [15.9.1] - 2027-01-01

### Fixed

- The open message of the notice bar shows above a sticky or fixed page header, which hid its text. Remove an application's own `z-index` of `.ig-notice-bubble`.

## [15.9.0] - 2027-01-01

_Stable release based on [15.9.0-rc.1]._

## [15.9.0-rc.1] - 2027-01-01

### Added

- Safe mode can turn itself on for an hour at signs of an attack: two spent shared limits, more than 100 blocked visitors or mostly refused reCAPTCHA checks. `IG_SAFE_AUTO` is `log` by default, which only logs it; set it to `on` to turn it on, or `off`.
- A damaged SQLite database is logged as an error, `Database is damaged`, by `ig-common:check-database`, which runs every hour.

## [15.8.0] - 2027-01-01

_Stable release based on [15.8.0-rc.1]._

## [15.8.0-rc.1] - 2027-01-01

### Added

- `<x-ig::label-bubble>` takes `open` to show its bubble from the start.

## [15.7.0] - 2027-01-01

_Stable release based on [15.7.0-rc.1]._

## [15.7.0-rc.1] - 2027-01-01

### Changed

- A watched page reloads after a change also over a ticked checkbox, a chosen option, an open menu or selected text; only typed text, a chosen file, an open modal or another Livewire change not sent yet still gets the notice with Reload instead.
- The browser console says why a changed page showed the notice with Reload.
- Success and info toasts close 8 s after the page is first visible with its window focused, instead of also in a background tab.
- Server error pages, such as 500 and 503, are in Czech for Slovak browsers when the application offers Czech but not Slovak.

## [15.6.0] - 2026-12-31

_Stable release based on [15.6.0-rc.1]._

## [15.6.0-rc.1] - 2026-12-31

### Added

- `<x-ig::label-bubble>` is a label that opens its description in a bubble on a click; the description may hold links and buttons.

### Changed

- The demo and localhost notices say themselves that emails are captured, instead of a separate notice, and the latter is titled just "Localhost".
- The notice bar always shows all its chips; the open message is in a bubble under its chip, closed by its close button, Escape or another click on the chip.
- The chips of the notice bar do not change on hover.

## [15.5.0] - 2026-12-31

_Stable release based on [15.5.0-rc.1]._

## [15.5.0-rc.1] - 2026-12-31

### Added

- Demo and localhost must capture emails and all other sites must send them. With any other configuration pages return 500 in debug mode; otherwise every email is blocked and logged, and the notice bar says so.
- `EmailRule::result()` picks the message after sending an email: the given one, or a warning that the email was not sent.

### Changed

- The notices of the modes use the default icon of their type, and those for localhost and captured emails have clearer titles.
- English texts spell "email" without a hyphen.

## [15.4.0] - 2026-12-31

_Stable release based on [15.4.0-rc.1]._

## [15.4.0-rc.1] - 2026-12-31

### Added

- `<x-ig::notice-bar>` shows several messages above the header in one line: the most severe is open, the others are chips with an icon and a label. Each opens and folds on click, and the browser remembers it in the `ig_notices` cookie until the messages change.
- A notice of type `hint` shows only when there is no other message.

### Changed

- `<x-ig::mode-info>` shows each mode as a notice of its own, with its own type and icon, instead of joining them into one sentence.
- The texts `layouts.readonly_mode`, `layouts.safe_mode`, `messages.demo.warning` and `messages.mail.local` hold only the description; the name moved to the same key with `.label`. Shorten them where an application overrides them.

## [15.3.0] - 2026-12-31

_Stable release based on [15.3.0-rc.1]._

## [15.3.0-rc.1] - 2026-12-31

### Added

- `artisan ig:safe on --until="2027-01-02 08:00"` ends safe mode at a time in UTC.
- Turning safe mode on or off is logged as a warning.

### Changed

- `artisan ig:safe` tells the end of safe mode in UTC.

### Removed

- `APP_SAFE` and `ig-common.safe.enabled` no longer turn safe mode on; use `artisan ig:safe on`, which `ig:safe off` always ends.

## [15.2.0] - 2026-12-31

_Stable release based on [15.2.0-rc.1]._

## [15.2.0-rc.1] - 2026-12-31

### Added

- `<x-ig::inactive>` shows an unavailable action grayed out, with the reason in a tooltip. `<x-ig::submit :inactive="…">` does the same for a submit button.

### Changed

- The label of a disabled checkbox is gray.
- The switch of `ig:safe` is kept in `storage/framework/cache/ig-safe`, which git ignores. If safe mode is on while you update, turn it on again and delete `storage/framework/ig-safe`.

## [15.1.0] - 2026-12-30

_Stable release based on [15.1.0-rc.1]._

## [15.1.0-rc.1] - 2026-12-30

### Added

- Safe mode, turned on by `artisan ig:safe on --for=2h` or `APP_SAFE=true`, restricts the application during an attack. It enforces and halves the throttle limits, down to the `floor` of each budget. It can mail only essential notifications (`ig-common.safe.essential_notifications`) and turn on the human check (`IG_HUMAN_CHECK_IN_SAFE_MODE`).
- `<x-ig::mode-info>` shows read-only, safe mode, demo and mail notices in one bar.

### Changed

- `<x-ig::demo-info>` and `<x-ig::read-only-mode-info>` draw that same bar, once a page. Overrides of their views no longer apply.

## [15.0.0] - 2026-12-30

_Stable release based on [15.0.0-rc.1]._

## [15.0.0-rc.1] - 2026-12-30

### Added

- The human check (`IG_HUMAN_CHECK`, off by default) lets in only people: before any page a browser has to pass Cloudflare Turnstile, and scripts and bots get 403.
- A named throttle budget with `'scope' => 'shared'` counts all visitors together, so changing the address does not get around it.
- The error page has its own text for the status 400.
- `Throttle::hit()` records an attempt and `Throttle::isSpent()` checks a budget without counting one, for a limit on failures only.

### Changed

- **Breaking:** Requests over the throttle limits are refused with 429 by default instead of only logged. List webhooks and gateway callbacks in `ig-common.throttle.except`, or set `IG_THROTTLE_MODE=log` to keep only logging. Recommended: remove a `throttle.mode` line from the application's `config/ig-common.php` in the same update if it only repeats this default; `IG_THROTTLE_MODE` keeps working without it.
- **Breaking:** An unknown or empty throttle mode, global or of a named budget, throws an exception instead of only logging. Use `enforce`, `log` or `off`.
- Signed-in users have the same default request limits as guests, 120 reads and 60 writes a minute instead of 300 and 120. Set `IG_THROTTLE_READ_USER` and `IG_THROTTLE_WRITE_USER` to keep the higher ones.

### Fixed

- A Livewire request the component cannot take, such as one with an unknown event or a missing or mistyped argument, gets a 400 error page instead of 500. A refused argument is logged as a warning, the rest at debug, instead of as an error.

## [14.19.0] - 2026-12-30

_Stable release based on [14.19.0-rc.1]._

## [14.19.0-rc.1] - 2026-12-30

### Fixed

- Changing the language by `?lang=` keeps the other parameters of the address, so a page opened with them is the same after a demo sign-in or a press on the language switch.

## [14.18.0] - 2026-12-30

_Stable release based on [14.18.0-rc.1]._

## [14.18.0-rc.1] - 2026-12-30

### Security

- A JSON answer to an unexpected error (5xx) carries a general message instead of the exception's own, which could tell a database query or a path. A `ShownHttpException` still shows its message.

## [14.17.1] - 2026-12-29

### Fixed

- The submit buttons of a POST form look disabled while it is being sent, for 10 seconds at most, also when `requestSubmit()` sends it, as after the last digit of a sign-in PIN.
- A notice closing just as a person signs in no longer replaces the page with "CSRF token mismatch" or reloads it with an expired session.

## [14.17.0] - 2026-12-29

_Stable release based on [14.17.0-rc.1]._

## [14.17.0-rc.1] - 2026-12-29

### Changed

- With `laravel-recaptchav3` 1.9.1 or newer, the footer also says when reCAPTCHA is off, for example to signed-in users.

## [14.16.0] - 2026-12-29

_Stable release based on [14.16.0-rc.1]._

## [14.16.0-rc.1] - 2026-12-29

### Added

- `Throttle::guestAddress()` returns the address a guest is counted by, for an application's own limiters.

### Changed

- The `/privacy` page says that server and request logs with IP addresses are kept for 30 days; an application hosted with a different log retention must override `ig-common::privacy.data.logs` in `lang/vendor/ig-common/<locale>/privacy.php`.

### Security

- Guests on IPv6 are counted by their /64 network in the request budgets, so changing the address within it no longer resets a limit.
- The test pages `/error/*`, `/i18n/*`, `/image-check` and `/toasts` answer 404 in production, so visitors can no longer raise error alerts with them; their named routes do not exist there. An application that caches its routes must rebuild the cache.

## [14.15.1] - 2026-12-29

### Fixed

- A Livewire request with an unknown value type in its payload, which only a scanner sends, is logged at debug instead of reported as an error.

## [14.15.0] - 2026-12-27

_Stable release based on [14.15.0-rc.1]._

## [14.15.0-rc.1] - 2026-12-27

### Added

- A `privacy` Sass partial (`@import 'ig::common/privacy'`): a readable width, even spacing between sections and a calm heading scale for the `/privacy` page, themed from the Bootstrap variables. Import it where the privacy page is shown.

## [14.14.1] - 2026-12-27

### Changed

- The base page layout (`layouts.base`) renders the `<p class="lead">` subtitle only when the page has a description, instead of always emitting it (empty under the heading when there is none).

## [14.14.0] - 2026-12-27

_Stable release based on [14.14.0-rc.1]._

## [14.14.0-rc.1] - 2026-12-27

### Changed

- The shared `/privacy` page is now on by default. Because almost any site processes personal data and must publish a policy, the route and footer link are registered unless an application opts out with `IG_PRIVACY_PAGE=false` (previously it was off until opted in). This matches the `CommonTests` default, which already requires the footer privacy link.

## [14.14.0-rc.1] - 2026-12-27

### Added

- A `foldable` Sass partial (`@import 'ig::common/foldable'`): a centered pill that folds a panel of secondary details away under a heading, with an animated open. Reusable across packages and applications; import it wherever a `.foldable` toggle is rendered.

## [14.13.0] - 2026-12-27

_Stable release based on [14.13.0-rc.1]._

## [14.13.0-rc.1] - 2026-12-27

### Changed

- The shared `CommonTests` reCAPTCHA test now also fails when the footer notice is present but hidden (via `d-none`, `visually-hidden`, `invisible`, `hidden` or inline `display:none`/`visibility:hidden`), so applications cannot quietly suppress the Google-required notice.
- The shared `CommonTests` suite now asserts, for every application by default, that the footer privacy link is present and not hidden. An application that does not expose a public `/privacy` page opts out with `CommonTests::register(privacy: false)`.

## [14.12.0] - 2026-12-27

_Stable release based on [14.12.0-rc.1]._

## [14.12.0-rc.1] - 2026-12-27

### Added

- A composable `/privacy` page: enable it with `IG_PRIVACY_PAGE` and set the contact e-mail with `IG_PRIVACY_EMAIL`. Packages and the application add their own sections through `Support\PrivacyPolicy::register()`; the footer shows a privacy link when the page is enabled. The package contributes the generic baseline (intro, the data it processes, sharing, security, rights, changes, contact). A missing contact email fails the page in debug (like a missing translation) and, in production, logs a warning and shows a localized placeholder instead of silently substituting an address. An application can supply the contact e-mail at request time with `Support\PrivacyPolicy::resolveEmailUsing()` (e.g. from the account that owns the installation), falling back to `IG_PRIVACY_EMAIL`.
- The footer renders the reCAPTCHA notice automatically wherever reCAPTCHA is active, so applications no longer place `@recaptchaNotice` themselves.

### Changed

- The demo/mail bar is now localhost-aware: on a local instance it shows a blue info notice when mail is captured ("Running on localhost…") and a warning when mail would be delivered to real addresses. Capturing on a non-demo, non-local host still warns.

## [14.11.1] - 2026-12-26

### Changed

- The demo bar's mail-capture notice links the words "captured here" to the inbox, instead of only "captured".

## [14.11.0] - 2026-12-26

_Stable release based on [14.11.0-rc.1]._

## [14.11.0-rc.1] - 2026-12-26

### Added

- `Helpers::isMailCaptured()` and `Helpers::mailpitInboxUrl()` report whether outgoing mail is caught by Mailpit and give the inbox URL.

### Changed

- `<x-ig::demo-info>` also reports when Mailpit catches outgoing mail, linking the word "captured" to the inbox, and turns into a warning when that disagrees with the demo flag. It now shows on non-demo instances that capture mail. Adds `messages.mail.captured` and `messages.mail.delivered`.

## [14.10.0] - 2026-12-24

_Stable release based on [14.10.0-rc.1]._

## [14.10.0-rc.1] - 2026-12-24

### Added

- `SecurityHeaders` now also sets `Permissions-Policy` (default `camera=(), microphone=(), geolocation=()`), configurable under `ig-common.security_headers.permissions_policy` or `IG_HEADER_PERMISSIONS_POLICY`. An app that uses the camera, microphone or geolocation allows it there (for example `camera=(self)`) or on the routes that need it; the middleware is set-if-absent.

## [14.9.0] - 2026-12-23

_Stable release based on [14.9.0-rc.1]._

## [14.9.0-rc.1] - 2026-12-23

### Added

- A `SecurityHeaders` middleware sets baseline response headers as defaults on every web response: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, and HSTS over HTTPS. It never overrides a header a route or proxy already set. Each is configurable under `ig-common.security_headers`, and setting one to null drops it — for example `x_frame_options` for an app that must be framed cross-origin. `X-Frame-Options: SAMEORIGIN` is new and blocks cross-origin framing by default.

## [14.8.0] - 2026-12-22

_Stable release based on [14.8.0-rc.1]._

## [14.8.0-rc.1] - 2026-12-22

### Fixed

- A `WatchesForChanges` component no longer reports the user's own action as a change made elsewhere when a check is sent along with it, such as right after confirming a `wire:confirm` dialog; rebuild the application's assets.

## [14.7.0] - 2026-12-22

_Stable release based on [14.7.0-rc.1]._

## [14.7.0-rc.1] - 2026-12-22

### Changed

- The URL in the share modal stays on one line, cut with an ellipsis; the copy icon still copies it in full.

### Fixed

- `<x-ig::print-button>` takes `button-class`, which it ignored; `buttonClass` still works.

## [14.6.0] - 2026-12-22

_Stable release based on [14.6.0-rc.1]._

## [14.6.0-rc.1] - 2026-12-22

### Added

- `title` on `<x-ig::share-item>` renames the share modal, its link and its buttons while the item is shown.
- `icon-only` on `<x-ig::copy-url>` shows the icon alone.
- `title-tag` on `<x-ig::modal>` sets the element of its title, `h5` by default.

### Changed

- The share modal starts with the device's share menu as a button, then comes the URL with a copy icon and a smaller QR code with a caption, in a narrower modal. The items an application or a package adds follow under a line.
- The title of the share modal is an `h2` with the application's heading styles.
- `igDevWatch()` serves the assets of the Vite dev server from `APP_WWW` of the `.env`, so local pages also work on external devices; drop `server.host` and `server.hmr` from `vite.config.js`.
- The `copy` item of the share modal is part of `url`; an order that names `copy` shows `url` in its place.

### Fixed

- The page behind an open modal no longer scrolls on a phone, and does not shift on a computer.
- A page left open across two restarts of the site no longer reloads onto a proxy's 404 in the second one.
- The Vite dev server notices changes in the Internet Guru packages again, such as in one mounted over `vendor/`; restart it once.

## [14.5.0] - 2026-12-22

_Stable release based on [14.5.0-rc.1]._

## [14.5.0-rc.1] - 2026-12-22

### Added

- The share modal offers the device's own share menu where the browser supports it, also available alone as `<x-ig::native-share>`; rebuild the application's assets to get its script.
- `ShareMenu::register()` and `ShareMenu::order()` add, replace, move and hide the items of every share modal; `<x-ig::share-item>` and `<x-ig::share-order>` do so for one page. `'...'` in an order stands for the items it does not name.
- `<x-ig::share-button>` opens the share modal from anywhere on the page, as a full button or an icon only.
- `<x-ig::share-page>` takes `share-title`, `link` and `page` props.

### Fixed

- Opening a modal that has a URL fragment no longer scrolls the page to where the modal stands in it, such as the footer.

## [14.4.0] - 2026-12-22

_Stable release based on [14.4.0-rc.1]._

## [14.4.0-rc.1] - 2026-12-22

### Fixed

- An open page no longer ends on a proxy's 404 or 502 while the site restarts: it checks the home page first, as the 503 page does, and until the site answers it stays, says the connection is lost and recovers on its own.

## [14.3.0] - 2026-12-21

_Stable release based on [14.3.0-rc.1]._

## [14.3.0-rc.1] - 2026-12-21

### Changed

- `x-ig::form` names its reCAPTCHA action after the form's route, without a random ending, so a controller can check it and Google's statistics add up; e.g. `pin_login_form` for `pin-login.form`.
- `x-ig::form` with `wire:submit` renders no reCAPTCHA field, which Livewire never read; use `@recaptchaLivewire`.
- A second click on a POST form is ignored in the page, so the form is sent once and the person sees what it did instead of being sent back to the form.
- A submission that failed, with an error status or validation errors, can be sent again at once instead of being refused as a duplicate.
- An identical submission is refused for 5 seconds when signed in and 30 as a guest, down from 10 and 60.

## [14.2.0] - 2026-12-21

_Stable release based on [14.2.0-rc.1]._

## [14.2.0-rc.1] - 2026-12-21

### Added

- `ig-common:prune-file-cache` deletes expired entries from the rate limiter's file cache store, scheduled hourly, so guests' throttle counters do not pile up.

## [14.1.0] - 2026-12-21

_Stable release based on [14.1.0-rc.1]._

## [14.1.0-rc.1] - 2026-12-21

### Added

- Every request is counted per account or guest address in a `read` and a `write` budget, with stricter named budgets for pages or values (`ig-common.throttle`, `Throttle::exceeded()`, `Throttle::exemptUsing()`). It only logs whom it would refuse until `IG_THROTTLE_MODE=enforce`; a named budget may enforce on its own.

### Fixed

- A page view or Livewire request refused for its rate gets the 429 page with `Retry-After`, instead of being sent back or reloaded, where it would count again.

## [14.0.0] - 2026-12-20

_Stable release based on [14.0.0-rc.1]._

## [14.0.0-rc.1] - 2026-12-20

### Added

- The `HasUuid32Key` trait keys a model by a random Uuid32 code generated on creation, and still accepts older time-ordered keys of the same format.
- The `foreignUuid32()` and `foreignUuid32For()` schema methods make a 26-character column that references a model keyed by `HasUuid32Key`.

### Changed

- **Breaking:** Requires Laravel 13.27 or later, the first to mask query values; stay on version 13 for an older Laravel.
- **Breaking:** The `Uuid32` trait is `HasUuid32`, and its methods all start with `uuid32`: rename `uuidForHumans()`, `shortUuidForHumans()`, `uuidUrl()`, `uuidLink()` and `uuidRouteName()` to `uuid32ForHumans()`, `shortUuid32ForHumans()`, `uuid32Url()`, `uuid32Link()` and `uuid32RouteName()`, and the `uuid-link` view to `uuid32-link`.

### Removed

- **Breaking:** The `ulid` sanitizer pipeline, and its use for fields validated with the `ulid` rule. Such a field now falls back like any undeclared one, which throws in debug mode: map it to another pipeline in `ig-common.sanitize.types`, or define the pipeline again in `ig-common.sanitize.pipelines`.

### Fixed

- A checkbox's validation error shows below it; `x-ig::input type="checkbox"` used to keep it hidden.
- A slim label inside a line of text stands on the baseline of the words around it instead of slightly below it.

### Security

- A failed query's exception message, and so the log, shows its SQL with `?` in place of the values, outside unit tests; set `IG_MASK_QUERY_BINDINGS=false` to keep them.

## [13.0.0] - 2026-12-20

_Stable release based on [13.0.0-rc.1]._

## [13.0.0-rc.1] - 2026-12-20

### Added

- `ShownHttpException` renders the error page with its own message for the visitor in place of the status's default text, while the message of `abort()` and a plain `HttpException` stays hidden.

### Changed

- **Breaking:** Every error page is one self-contained page, without the application layout and without injected reCAPTCHA, Umami or robots tags, so it renders even when the layout, session or assets are what failed. An application's `layouts.base` override no longer wraps error pages: restyle them by overriding `errors/page`, and drop any error-page handling from the `layouts.base` override. Server errors follow the browser's language, with English as the fallback.
- `Uuid32::normalize()` reads a typed O as 0 and I or L as 1, so a gift card code copied with letters for digits still finds the card.
- The 503 page says it refreshes itself, checks the home page in the background and reloads once the site answers, waiting out a proxy's temporary 404, instead of the `Refresh` header.

## [12.8.1] - 2026-12-19

### Fixed

- Error pages are served as HTML from the start, so the web middleware add reCAPTCHA, Umami and the robots meta tag to them too; before, forms on an error page failed with `grecaptcha is not defined`.

## [12.8.0] - 2026-12-19

_Stable release based on [12.8.0-rc.1]._

## [12.8.0-rc.1] - 2026-12-19

### Changed

- The 503 error page reloads through a `Refresh` response header instead of a script in `layouts.base`, so it reloads under any application override of that view; overrides can drop their own reload script. The reload is a GET, so it no longer resubmits a form, and it follows the `--refresh` and `--retry` of `artisan down`.

## [12.7.0] - 2026-12-19

_Stable release based on [12.7.0-rc.1]._

## [12.7.0-rc.1] - 2026-12-19

### Fixed

- `VerifyCsrfToken` replaces Laravel's own CSRF check in the `web` group instead of running after it, so signed requests are no longer rejected with 419 in applications using the default group.

## [12.6.0] - 2026-12-19

_Stable release based on [12.6.0-rc.1]._

## [12.6.0-rc.1] - 2026-12-19

### Added

- `<x-ig::app-icons />` links the favicons, the Apple touch icon and the web app manifest, which the package serves without a session at `/site.{locale}.webmanifest`, named in that language; icons come from standard files in `public/` or from an application's own `ProvidesAppIcons`.
- Every application serves `/site.{locale}.webmanifest` unless `IG_MANIFEST_PATH` is empty; a route of its own on the same path takes precedence, and `SetAppLocale` leaves that path alone.

### Changed

- The demo notice says plainly that all data is for illustration only and may be changed or reset at any time.

## [12.5.0] - 2026-12-16

_Stable release based on [12.5.0-rc.1]._

## [12.5.0-rc.1] - 2026-12-16

### Added

- `window.igWatch.ownChange(action)` runs a change the page makes itself outside Livewire, such as a field saved by `fetch`, so that `x-ig::page-watch` does not report it as a change in the background.

## [12.4.0] - 2026-12-16

_Stable release based on [12.4.0-rc.1]._

## [12.4.0-rc.1] - 2026-12-16

### Changed

- `x-ig::page-watch` updates a scrolled page as well, and returns to the same scroll position with the same `<details>` open.
- The Reload notice of `x-ig::page-watch` always says that the page changed in the background; the text of `WatchedPage::message()` shows only once the page has reloaded.

### Deprecated

- `window.igWatch.allowReload()` does nothing, since a scrolled page reloads anyway; remove its calls.

### Fixed

- The watchers no longer announce the user's own action, such as a payment just accepted, as a change before its redirect.
- `x-ig::page-watch` updates the page again for another change found right after its own reload, instead of showing the Reload notice.

## [12.3.0] - 2026-12-16

_Stable release based on [12.3.0-rc.1]._

## [12.3.0-rc.1] - 2026-12-16

### Added

- `x-ig::association-history` takes `:value-limit`, the number of characters after which it cuts a listed value (40 by default).

## [12.2.1] - 2026-12-16

### Security

- `x-ig::association-history` escapes the values it lists, so HTML typed into a tracked field, such as a name or a note, shows as text instead of running in the page.

## [12.2.0] - 2026-12-13

_Stable release based on [12.2.0-rc.1]._

## [12.2.0-rc.1] - 2026-12-13

### Added

- `x-ig::card-row` carousels show a dot per card next to the paging buttons, marking where the row stands; clicking a dot scrolls to its card. Styled with the `$card-row-dot-*` Sass variables.

## [12.1.0] - 2026-12-12

_Stable release based on [12.1.0-rc.1]._

## [12.1.0-rc.1] - 2026-12-12

### Added

- `SetAppLocale` remembers a language chosen with `?lang=` in a `locale` cookie for 30 days (`IG_LOCALE_COOKIE_DAYS`, `0` turns it off), read after the session.

## [12.0.0] - 2026-12-12

_Stable release based on [12.0.0-rc.1]._

## [12.0.0-rc.1] - 2026-12-12

### Removed

- **Breaking:** `x-ig::admin-button-text` and its `ig-common::layouts.submit-admin` text; write the condition in the application's view.
- **Breaking:** `keepUnchangedIcons()` (`ig::common-js/keep-unchanged-icons`) and the console error for an unregistered Font Awesome icon; render icons with `x-ig::icon`, which a morph does not swap and which fails the render on an unknown icon.

## [11.3.0] - 2026-12-12

_Stable release based on [11.3.0-rc.1]._

## [11.3.0-rc.1] - 2026-12-12

### Added

- `x-ig::icon` renders a Font Awesome icon as an inline SVG on the server from the classes an `<i>` tag would have, with no registration in the application; `ig::common/icon` styles it.

### Changed

- The package's components render their icons as an `<svg>` through `x-ig::icon` instead of an `<i>` tag, so the application no longer registers them in Font Awesome; an icon passed to a component must be a Font Awesome Free icon, and CSS or tests that match the `<i>` need updating.

### Deprecated

- `x-ig::admin-button-text` and its `submit-admin` text, to be removed in 12.0; laravel-feedback labels its own button.
- `keepUnchangedIcons()` and the console error for an unregistered icon, together with `<i>` icons converted by Font Awesome's script, to be removed in 12.0; use `x-ig::icon`.

### Fixed

- `x-ig::admin-button-text` shows its slot for a signed-in user whose model has no `isAdmin()`, such as in an application without laravel-user, instead of failing the page.

## [11.2.0] - 2026-12-12

_Stable release based on [11.2.0-rc.1]._

## [11.2.0-rc.1] - 2026-12-12

### Added

- The `SetAppLocale` middleware picks the locale from `?lang=`, the session, `Accept-Language` and `app.locale`, and serves languages on domains of their own from `LANG_DOMAINS` (`ig-common.lang_domains`). Extracted from laravel-user, whose middleware extends it; an application without laravel-user registers this one.
- `PhoneNumber::regionForHost()` gives the country of a host's top-level domain from `ig-common.phone.locale_regions`, for a region resolver of an application served on several country domains.

## [11.1.1] - 2026-12-09

### Fixed

- `prevPage` keeps the last page the user navigated to; a file the browser fetched in the background, such as the web app manifest, no longer replaces it, so signing in or a failed form no longer lands there.

## [11.1.0] - 2026-12-06

_Stable release based on [11.1.0-rc.1]._

## [11.1.0-rc.1] - 2026-12-06

### Changed

- The page watcher reloads a changed page whenever nothing is being edited and the page is scrolled to the top, also while the mouse moves or right after returning to the window, instead of showing the notice with Reload. Right after `allowReload()` it reloads a scrolled page too. A page it reloads on its own no longer gets `ig-watch:stopped` first, so the page changes once instead of twice.

### Fixed

- The page watcher no longer takes Laravel Debugbar's own fields (its settings and the requests panel) for edited ones, which kept every watched page from reloading on its own wherever Debugbar runs.

## [11.0.0] - 2026-12-06

_Stable release based on [11.0.0-rc.1]._

## [11.0.0-rc.1] - 2026-12-06

### Added

- `Support\Uuid32` formats, normalizes and validates a code without a model.
- `Support\Uuid32::toUuid()` and `fromUuid()` convert a code made by `generate()` to its UUID and back.
- The `Uuid32` trait's `uuid32()` returns the stored code.

### Changed

- **Breaking:** `Ulid32` is `Uuid32`, since its codes are UUIDs: rename the trait, the rule, the `uuid32` string rule and sanitizer pipeline, the `validation.uuid32` translation, the `uuid-link` view and the trait's `ulid*()` methods to `uuid*()`.
- **Breaking:** The `Uuid32` trait reads the code from the route key column instead of `ulid`; override `uuid32Column()` for another one.
- **Breaking:** `uuidUrl()` links to the plural route, e.g. `gift-cards.show` for `GiftCard`, instead of `giftcard.show`; override `uuidRouteName()` for another.
- **Breaking:** `uuidUrl()` puts the code in the route's first parameter without a URL default, whatever its name.
- **Breaking:** `generateBase32Uuid()` is `Support\Uuid32::generate()`; codes made before stay valid and unchanged.
- **Breaking:** `Ulid32::isValid()` is `Support\Uuid32::isValid()`, which returns false for a value that is not a string.

### Fixed

- The `uuid32` rule's message is in the language of the request, not the one the application booted with.

## [10.15.0] - 2026-12-01

_Stable release based on [10.15.0-rc.1]._

## [10.15.0-rc.1] - 2026-12-01

### Added

- `<x-ig::watch>` takes `message`: a text of its own for both of its toasts, or `false` for no toast after an update, for a component that announces its changes itself.
- A session `info` flash shows as an info toast.

### Changed

- The toast close cross is smaller, about as tall as the toast's text. An application can change its size with `$ig-toast-close-size`.
- A refused background check (401, 403, 404, 410, 419 or a redirect) reloads the page at once, even over an edit or in a background tab, so the server shows the login page, the error page or the fresh page; refused again right after that reload, it shows "This page changed in the background." with Reload instead. A guest's check gets a plain 401 rather than the login page.
- A component watcher says "This page was updated." in an info toast after every update in place. When redrawing would disturb the user (typing Livewire does not hold, an open menu the update would close, a selection), it only says "This page changed in the background." with Reload.
- The page watcher flashes its message after a reload as an info toast, and its notice defaults to "This page changed in the background.".
- Every info toast closes on its own after 8 s like a success toast, also one an application adds itself.

### Removed

- The "You have been signed out." and "This page has expired." notices, with their `ig-common::watch.signed-out` and `ig-common::watch.expired` translations.

## [10.14.0] - 2026-12-01

_Stable release based on [10.14.0-rc.1]._

## [10.14.0-rc.1] - 2026-12-01

### Added

- An application can name the default phone region itself with `PhoneNumber::resolveDefaultRegionUsing()`, for example from a setting, when `IG_PHONE_DEFAULT_REGION` is not set. `PhoneNumber::regionForTimezone()` gives a time zone's country (`Europe/Prague` → `CZ`) for an installation that stores its time zone but not its country.

### Fixed

- The toast close button stays inside its toast when an application positions `.btn-close` absolutely.

## [10.13.0] - 2026-11-30

_Stable release based on [10.13.0-rc.1]._

## [10.13.0-rc.1] - 2026-11-30

### Removed

- The optional toast type icons, which were off by default, with their Sass variables `$ig-toast-show-icons`, `$ig-toast-icons`, `$ig-toast-icon-height`, `$ig-toast-icon-gap`, `$ig-toast-circle-check-icon` and `$ig-toast-triangle-exclamation-icon`; drop any override of them.

### Changed

- The Sass variables `$ig-toast-border-colors` and `$ig-toast-border-tint` are renamed to `$ig-toast-colors` and `$ig-toast-tint`, since they also color a toast's close button and links; rename any override. `$ig-toast-border-color` is gone: a toast of a type outside `$ig-toast-colors` now looks like `$ig-toast-default-type` (info).
- The message component no longer adds `m-3 border-0`; a toast's margins and border come from `.ig-toast` (`$ig-toast-margin-x`, `$ig-toast-gap`, `$ig-toast-border-width`) without `!important`.
- Links in a toast are inline, so a long link wraps like the rest of the text, and a toast with a link is no taller than one without.
- A toast's width bounds are in em instead of pixels, so they follow its text size: at least 18em (about 18% narrower than the previous 350 px) and at most 33em (about the previous 525 px).

### Fixed

- A toast fits its balanced lines again when the window is resized or a font finishes loading, instead of keeping a gap at the right or wrapping more than needed.
- A toast is never wider than the screen, margins included, and a long word such as a URL breaks instead of sticking out. The toast container now spans the screen from edge to edge (`left: 0; right: 0`), so an application's own `left` offset still applies, but toasts that took their position from the surrounding layout now start at the screen's left edge.

## [10.12.0] - 2026-11-30

_Stable release based on [10.12.0-rc.1]._

## [10.12.0-rc.1] - 2026-11-30

### Added

- Optional type icons before a toast's message, in the toast's color: a check in a circle for success and an exclamation mark in a triangle for an error or warning, standing on the baseline like a letter. They are off by default; turn them on with `$ig-toast-show-icons: true`.

### Changed

- An info toast has a light blue border and close button, like the colors of the other toast types, and the links and Reload button in every toast take the light color of its type.
- A toast's text has the size of a paragraph instead of Bootstrap's smaller toast size.
- The `/toasts` test page shows messages of eight lengths, from short to long, two per toast type.
- A toast is as wide as its text, from Bootstrap's toast width (350 px) up to half as wide again (525 px), and never wider than the screen; set the bounds with `$ig-toast-min-width` and `$ig-toast-max-width`.
- A toast whose message wraps balances its lines and narrows to the longest of them, instead of leaving a gap at the right; `ig::common-js` fits each toast as it appears or its text changes.
- Links and the Reload button in a toast keep the case of their text instead of being uppercase.
- A toast's colored border is 30% transparent; set it with `$ig-toast-border-opacity`.
- Stacked toasts are 30% closer together (0.7rem instead of 1rem); set the gap with `$ig-toast-gap`.

## [10.11.0] - 2026-11-30

_Stable release based on [10.11.0-rc.1]._

## [10.11.0-rc.1] - 2026-11-30

### Added

- The `/toasts` test page shows every toast type, with a short and a long message, to check how they look.

### Changed

- A toast's type shows in the light color of its border and close button (green for success, red for an error, yellow for a warning) instead of a colored triangle with an icon; an info toast keeps the translucent white border and white close button. Every toast has the same padding. The `$ig-toast-corners` and `$ig-toast-corner-*` Sass variables are replaced by `$ig-toast-border-colors`, `$ig-toast-border-tint` and `$ig-toast-border-color`.

### Fixed

- The toast close button stays level with the first line even where the application resets its padding.

## [10.10.0] - 2026-11-30

_Stable release based on [10.10.0-rc.1]._

## [10.10.0-rc.1] - 2026-11-30

### Changed

- `PhoneNumber::format()`, and with it `<x-ig::phone>`, shows a number of the default region without its country code (`777 123 456`) on a page whose language belongs to that region; other pages and foreign numbers keep the international format. The validation message's example follows the same rule.

## [10.9.0] - 2026-11-30

_Stable release based on [10.9.0-rc.1]._

## [10.9.0-rc.1] - 2026-11-30

### Added

- Phone numbers in E.164: `Support\PhoneNumber` converts input with or without a country code (`toE164()`, `isValid()`) and formats a stored number for people (`format()`, e.g. `+420 777 123 456` or `+1 (201) 555-0123`). The new `Phone` validation rule, `E164PhoneCast` model cast and `<x-ig::phone :number="…" />` dial link build on it.
- The `ig-common.phone.default_region` config key (`IG_PHONE_DEFAULT_REGION`) sets the country code added to numbers typed without one; it defaults to the region of the installation locale (`app.locale` at boot), never the visitor's language.

### Changed

- The offline toast says just "Connection lost." and shows only on pages that update themselves, after 2 s offline or after three failed checks in a row when the server cannot be reached. When the connection is back, it hides and a "Connection restored." success toast closes on its own. Pages without a watcher no longer show it when the browser goes offline, unless the layout opts in with `<livewire:ig-messages :offline-everywhere="true" />`.
- A Livewire request that never reaches the server shows the "Connection lost." toast and keeps the page and its form input instead of reloading the page.
- Every toast has the same dark gray background and white text, with rounded corners. Its type shows in a colored triangle in the bottom right corner: a white tick on green for success, a white cross on red for an error and a dark exclamation mark on yellow for a warning; an info toast has none. Screen readers announce the type before the message. A toast's type is now in its `ig-toast-{type}` class instead of `bg-{type}`.

### Removed

- The `ig-common::watch.offline-page` translation key; drop any override of it. The new `ig-common::watch.online` key holds the "Connection restored." text.

### Fixed

- The toast close button stays level with the first line of the message, however many lines it wraps to.

## [10.8.0] - 2026-11-27

_Stable release based on [10.8.0-rc.1]._

## [10.8.0-rc.1] - 2026-11-27

### Added

- `<x-ig::modal>` manages the keyboard focus: an opened modal takes it, onto its `[autofocus]` element or the dialog itself, Tab and Shift+Tab cycle inside it, and closing gives it back to the element that held it before.

### Fixed

- An Escape that a widget inside a modal handles itself, such as closing its own dropdown, no longer closes every open modal.

## [10.7.0] - 2026-11-26

_Stable release based on [10.7.0-rc.1]._

## [10.7.0-rc.1] - 2026-11-26

### Added

- `<livewire:ig-messages />` shows a `warning` session message (a string or a list) as a warning toast, like `success`.

## [10.6.0] - 2026-11-26

_Stable release based on [10.6.0-rc.1]._

## [10.6.0-rc.1] - 2026-11-26

### Removed

- The `ig-common:migrations` publish tag: `migrate` runs the package's own migrations, and a published copy would replace the package migration of the same name. Delete any copies in `database/migrations`.

## [10.5.0] - 2026-11-26

_Stable release based on [10.5.0-rc.1]._

## [10.5.0-rc.1] - 2026-11-26

### Changed

- The README no longer tells applications to publish the migrations: `migrate` runs the package's own, and a published copy replaces the package migration of the same name.

## [10.4.0] - 2026-11-25

_Stable release based on [10.4.0-rc.1]._

## [10.4.0-rc.1] - 2026-11-25

### Fixed

- Keep a scroll over an open modal from scrolling the page behind it.

## [10.3.0] - 2026-11-23

_Stable release based on [10.3.0-rc.1]._

## [10.3.0-rc.1] - 2026-11-23

### Fixed

- Each error message is shown only once instead of twice.

### Security

- `mail_logs` rows older than 90 days are deleted daily through a scheduled `model:prune`; `IG_MAIL_LOG_DAYS` sets the number of days, and `0` keeps every row.
- The `json_daily` log masks the values of secret URL query parameters (such as `key`, `api_key`, `token`, `secret`, `password`, `signature`, `code` and `pin`) in log messages and in logged exception messages, including previous exceptions.

## [10.2.0] - 2026-11-23

_Stable release based on [10.2.0-rc.1]._

## [10.2.0-rc.1] - 2026-11-23

### Changed

- `php artisan migrate` runs the package migrations on its own, so updating the package no longer needs `--tag=ig-common:migrations` published; copies an application already published still work and take precedence over the package's.

### Fixed

- A sent mail that cannot be written to `mail_logs` is logged as an error instead of failing its notification job, which retried the job and sent the mail again.

## [10.1.0] - 2026-11-22

_Stable release based on [10.1.0-rc.1]._

## [10.1.0-rc.1] - 2026-11-22

### Added

- `Helpers::isBot()` tells whether a user agent, by default the current request's, belongs to a crawler or a link preview, so applications can skip them without copying the list.

### Changed

- `BaseNotification::toMail()` is documented to return the package's `MailMessage`, so PHPStan knows `setRefNumber()` and the other mail methods on `parent::toMail()`.

## [10.0.0] - 2026-11-20

_Stable release based on [10.0.0-rc.1]._

## [10.0.0-rc.1] - 2026-11-20

### Changed

- A chip that wraps (`$ig-label-wrap: true`) indents every line of its text as far as the first one, and its dot or icon moves half a line down to stand between the first two lines.
- A chip's dot is centered on the chip: `$ig-label-dot-lift` is 0 by default, .1em before.
- **Breaking:** `HasLabel` declares `toLabelHtml()`; an implementer that does not use the `RendersLabel` trait must add it.

### Removed

- **Breaking:** The `<x-ig::messages>` Blade component, which rendered a view that does not exist; use `<livewire:ig-messages />`.
- **Breaking:** `MailMessage::to()`, which stored recipients nothing read; route the recipients through the notifiable.

### Fixed

- Logging a sent notification skips a message that is not an e-mail and accepts one without a To header instead of failing.
- The app info reads an empty version and commit instead of passing null to `trim()` when `VERSION` or `.git` is missing.
- An image problem with an unknown severity is logged as info instead of failing.

## [9.6.3] - 2026-11-18

### Fixed

- The local Mailpit inbox link uses the app's own Mailpit port from `MAILPIT_PORT` (config `ig-common.mailpit_port`, default 8025), so apps running side by side no longer link to another app's inbox.

## [9.6.2] - 2026-11-14

### Fixed

- The `mail_logs` and `association_histories` migrations skip a table that already exists, so publishing `ig-common:migrations` into an app whose schema dump holds them no longer breaks `migrate`.

## [9.6.1] - 2026-11-14

### Fixed

- Sent mail is written to `mail_logs` again; no mail had been logged since 2.10.2.

## [9.6.0] - 2026-11-14

_Stable release based on [9.6.0-rc.1]._

## [9.6.0-rc.1] - 2026-11-14

### Added

- `x-ig::page-heading` renders the page heading with a remark: as the tooltip of a `badge` above the heading (below the heading with `:tooltip="false"`, in its own `description-variant` if given), or below the heading without one, given a color and an icon by `variant` (a badge is info without one, a remark below the heading plain text); a `badge` slot puts markup of your own above the heading instead; an `Htmlable` heading keeps its markup.

### Changed

- **Required on update:** publish the migrations (`--tag=ig-common:migrations`) and migrate before sending mail, or every sent mail fails; an app without a published `add_mail_logs_table` keeps only the new `drop_bodies_from_mail_logs` one. Mail logs then record the notification class instead of the body, which is no longer kept, and the stored bodies are emptied. `MailLog::log()` takes the notification class as its fourth argument.
- Labels in the `info`, `success`, `warning` and `danger` variants take the color of the notice of the same type from `ig::common/label`, so a page heading badge matches the demo and other notices and follows the app's `$primary`; elsewhere, such as in an email, they keep their palette tone.
- The `danger` label variant is a full red instead of the mild salmon tone, matching Bootstrap's danger color.
- Danger notices show the warning triangle in red instead of an exclamation mark in a circle, which read too much like the info icon at text size.
- The demo, read-only and system notices center their text with the icon right before the first word, like the page heading description, instead of hanging the icon left of a left-aligned column.
- `JsonDailyLogger` adds only `user.id`, a `session` hash, `branch`, `commit` and `request_info` (`url`, `ip`, `http_method`, `server`) to each line; the user's name and e-mail, `request_input`, the raw `session_id`, the referrer and the user agent are gone, so pass what a line is about in its context, as ids.
- `LogRequest` is off by default and logs `Incoming request` at debug; set `IG_LOG_REQUESTS=true` to keep it.
- Log deduplication tells records apart by their context too, leaving out the exception, so the same message about another order or user is no longer swallowed.
- Retried notification failures, image problems, GeoIP timeouts and discarded Livewire payloads log their exception and notification class in context, the page path instead of the full URL, and no duplicate IP.

### Fixed

- A label given a variant tone from `Palette::variant()` as its `color`, now a custom property with a fallback, is drawn in it instead of gray.
- The page watcher reloads a page whose form Livewire prefilled, such as the complaint date in the footer, instead of taking the prefilled field for one being edited and showing a notice.

### Security

- Logs no longer carry request input, so password confirmations, sign-in PINs, API keys typed into forms and Livewire form values stay out of them, and sent mail bodies with sign-in PINs are no longer logged or stored.

## [9.5.0] - 2026-11-14

_Stable release based on [9.5.0-rc.1]._

## [9.5.0-rc.1] - 2026-11-14

### Added

- `x-ig::input type="date"` with `:defaultToday="true"` shows today's date while it is empty.
- The footer complaints form starts with the current date and time filled in, with laravel-feedback 8.5 or later.

## [9.4.0] - 2026-11-13

_Stable release based on [9.4.0-rc.1]._

## [9.4.0-rc.1] - 2026-11-13

### Changed

- Tests log to the `null` channel, so errors they provoke on purpose no longer fill the application's log.

## [9.3.0] - 2026-11-13

_Stable release based on [9.3.0-rc.1]._

## [9.3.0-rc.1] - 2026-11-13

### Fixed

- The `deprecations` log channel is defined at boot from `logging.deprecations.channel`, so Octane no longer logs "Log [deprecations] is not defined" emergencies to `laravel.log`.

## [9.2.0] - 2026-11-13

_Stable release based on [9.2.0-rc.1]._

## [9.2.0-rc.1] - 2026-11-13

### Added

- `igDevWatch()` (`resources/js/vite-dev-watch.js`), a Vite plugin that keeps the dev server from watching `vendor/` apart from the Internet Guru packages, and `storage/framework` and `storage/logs`.
- A Font Awesome icon shown without being registered logs a console error naming the import to add, so browser tests ending with `assertNoJavascriptErrors()` catch it.

### Changed

- The shared tests (`CommonTests::register()`) check that `vite.config.js` registers `igDevWatch()`.
- Labels, card badges and tag chips are all 1rem (`$ig-label-font-size`), wherever they stand; card badges were Bootstrap's smaller badge text.
- The arrow keys move the carousel on screen whose middle is nearest the middle of the screen, even when its paging buttons are out of view.

### Fixed

- A carousel whose cards are wrapped in the application's own items steps through them with the arrow keys, opens the focused one with Enter, lifts it, and shows its drag handles.

## [9.1.0] - 2026-11-13

_Stable release based on [9.1.0-rc.1]._

## [9.1.0-rc.1] - 2026-11-13

### Added

- `WatchesForChanges` and `<x-ig::watch />` keep a Livewire component current, re-rendering it only when its fingerprint changed, on one clock shared by every watcher on the page.
- `WatchedPage::add()` and `<x-ig::page-watch />` keep a whole page current: it reloads when nobody would notice and shows a toast with a Reload button otherwise.
- A watched page shows a toast while offline, retries failed checks, and stops with a toast offering Reload when the session expired, the user was signed out or the record is gone; the Livewire error handler leaves failed checks alone.
- `window.igWatch.addWatchMethods()` lets an app's own background calls fail just as quietly.
- Every page with `<livewire:ig-messages />` shows a toast while offline, saying links and forms work again once back online.
- `window.igWatch.allowReload(seconds)` lets a change found soon after the user asked for fresh data reload the page at once.
- `keepUnchangedIcons()` stops Font Awesome icons from flickering when Livewire morphs a component.
- `BaseNotification::withoutRequester()` leaves the requester out of a notification raised on someone else's behalf.

### Changed

- A warning toast looks like the other toasts, dark gray with white text, with a yellow warning triangle before its text.
- A notification raised in a queue job or by the scheduler names no requester in its footer, instead of the worker's address, and the requester's time zone is looked up when the mail is built, not when the notification is raised.

## [9.0.2] - 2026-11-10

### Fixed

- The provider icon in the footer is decorative, so accessibility checkers no longer report it as an image without alternative text.

## [9.0.1] - 2026-11-10

### Fixed

- A page no longer fails when no display timezone is found, e.g. for a private address without `geoip.default_location.timezone`; it falls back to `app.timezone`.
- Two people signed in behind one address can send the same form; only one person's repeat counts as a duplicate submission.

## [9.0.0] - 2026-11-10

_Stable release based on [9.0.0-rc.1]._

## [9.0.0-rc.1] - 2026-11-10

### Added

- `<x-ig::label>` takes a `group` and a `key`: a value has one color everywhere, and no two values of a group share one. Groups are registered once with `LabelGroups::register()`, from a list or a closure, and an enum class using `RendersLabel` is a group of its own.

### Changed

- **Breaking:** A label given no variant, color or group and key, or an invalid one, throws a `LabelException` in debug mode, and otherwise logs a warning and shows a gray dot. Give each label a `variant`, a `color`, or a registered `group` and a `key`.

### Removed

- **Breaking:** Labels are no longer colored by a hash of their text, and `seed` and a number as the `color` are gone; register a group and pass a `key` instead. `RendersLabel::labelSeed()` is gone too.

## [8.11.2] - 2026-11-05

### Fixed

- The breadcrumb mark is drawn once and centred, instead of repeating when the logo is wider or taller than it is square.

## [8.11.1] - 2026-11-03

### Fixed

- A page keeps its view for tests (`viewData()`, `assertViewHas()`) after the Umami script, the robots meta tag or the image check outline is added to it.

## [8.11.0] - 2026-11-03

_Stable release based on [8.11.0-rc.1]._

## [8.11.0-rc.1] - 2026-11-03

### Fixed

- The SQLite defaults are not applied while unit tests run, so a schema dump that sets its own journal mode loads again.
- The shared image check test counts only the samples of `/image-check`, not other images in the application's layout.

## [8.10.1] - 2026-11-02

### Fixed

- Concurrent SQLite writers wait for the lock instead of failing with database is locked.

## [8.10.0] - 2026-11-02

_Stable release based on [8.10.0-rc.1]._

## [8.10.0-rc.1] - 2026-11-02

### Added

- Unknown addresses answer 404 through the `web` middleware group, so their error page has the session, and applications no longer need to start the session globally. An application's own `Route::fallback` takes precedence.

## [8.9.0] - 2026-10-30

_Stable release based on [8.9.0-rc.1]._

## [8.9.0-rc.1] - 2026-10-30

### Added

- The `ReportImageProblems` middleware logs local photos not served by laravel-images, including those bundled by Vite, images missing a dimension or an alt, and images with an empty alt, and outlines them in debug mode. Turn it off with `IG_IMAGE_WARNINGS=false`.
- The `/image-check` test page shows one image of each kind the check reports.
- The left and right keys step card by card through the carousel whose buttons are on screen nearest the middle, or the one holding focus, without clicking into it first. The card stepped onto lifts, Enter follows its link.

### Fixed

- An application can set its own `$col-narrow-max-width`; the package's 23em is only a default.
- The package's web middleware is registered through the HTTP kernel, so it also runs in an application's feature tests, where the kernel used to drop it.

## [8.8.0] - 2026-10-30

_Stable release based on [8.8.0-rc.1]._

## [8.8.0-rc.1] - 2026-10-30

### Added

- The `LogRequest` middleware logs every request except GETs and Livewire refreshes, turned off with `IG_LOG_REQUESTS=false`. Remove the application's own copy, or each request is logged twice.

### Changed

- The JSON log names the Livewire component of each logged call and leaves out polls and refreshes on focus.

### Fixed

- The JSON log strips Livewire snapshots again on Livewire 4.

## [8.7.4] - 2026-10-29

### Fixed

- The package tests install and run on current Laravel again.

## [8.7.3] - 2026-10-29

### Fixed

- A slim label no longer makes its line of text taller, and its text sits on the baseline of the words around it.

### Removed

- `$ig-label-slim-align`, added in 8.7.2; a slim label is centred on its line like any other.

## [8.7.2] - 2026-10-29

### Changed

- A slim label sits slightly below the middle of its line of text, set by `$ig-label-slim-align`, instead of reaching into the line spacing.
- A chip has less padding, .3em .65em by default.

## [8.7.1] - 2026-10-29

### Fixed

- A label leaves no line break after it, so it adds no stray space to the line of text or the link it sits in.

## [8.7.0] - 2026-10-29

_Stable release based on [8.7.0-rc.1]._

## [8.7.0-rc.1] - 2026-10-29

### Changed

- A chip's dot is larger, sits slightly higher and glows softly in its own colour, tuned by `$ig-label-dot-size`, `$ig-label-dot-lift` and the `$ig-label-dot-glow-*` variables.
- A slim label no longer makes the line of text it sits in taller.

## [8.6.0] - 2026-10-10

_Stable release based on [8.6.0-rc.1]._

## [8.6.0-rc.1] - 2026-10-10

### Added

- A chip's border glows in its dot colour at the bottom right corner and faintly at the top left, tuned by the `$ig-label-accent-*` variables.
- `Support\Palette` gives labels mild colours, each at least 3:1 against white, as far apart as a set allows. Enum cases without a variant get a colour of their own from it, and `color` on a label takes a palette slot as a number.

### Changed

- Card badges, tag cloud chips and `x-ig::label` are one chip, styled by the `$ig-label-*` variables: black text in regular weight on white, on a single line with a text too long for its place cut short. Set `$ig-label-wrap: true` to let the text wrap instead.
- Variants, hashed label colours and tag cloud chips are drawn in the palette's tones instead of the theme colours and HSL hues.

### Removed

- `$card-badge-radius`, `$tag-radius`, `$tag-color`, `$tag-bg`, `$tag-border-color` and `$tag-dot-color`; set the `$ig-label-*` variables instead.

## [8.5.0] - 2026-10-10

_Stable release based on [8.5.0-rc.1]._

## [8.5.0-rc.1] - 2026-10-10

### Added

- `@import 'ig::common/notice'` restyles the demo, read-only and system notices above the header as an icon and a short centred line, with an icon per type: info, success, warning and danger.

### Fixed

- The demo notice closes its paragraph with `</p>` instead of `</div>`.

## [8.4.4] - 2026-10-08

### Fixed

- The base layout finds the package's views without an application registering a common view namespace.
- While testing, an HTTP error in a Livewire request renders the styled error page too.

## [8.4.3] - 2026-10-08

### Fixed

- While testing, an HTTP error renders the styled error page instead of Laravel's own, which threw on untranslated keys while debugging.

## [8.4.2] - 2026-10-08

### Fixed

- A tag cloud no longer makes the browser report a ResizeObserver loop error.

## [8.4.1] - 2026-10-08

### Fixed

- The shared i18n tests pass in an application running with APP_DEBUG=true.

## [8.4.0] - 2026-10-08

_Stable release based on [8.4.0-rc.1]._

## [8.4.0-rc.1] - 2026-10-08

### Added

- `CommonTests::register(breadcrumb: false)` skips the breadcrumb tests for a site designed without a breadcrumb.

## [8.3.1] - 2026-10-08

### Fixed

- A malformed Livewire payload rejected by a library Livewire calls, such as Carbon, no longer logs an error.

## [8.3.0] - 2026-10-07

_Stable release based on [8.3.0-rc.1]._

## [8.3.0-rc.1] - 2026-10-07

### Added

- A carousel card row that overflows shows a light grey handle between its cards, which a mouse drags to scroll the row. Register the solid `faEllipsisVertical` icon.

## [8.2.0] - 2026-10-07

_Stable release based on [8.2.0-rc.1]._

## [8.2.0-rc.1] - 2026-10-07

### Added

- The breadcrumb takes a small logo as `mark`, drawn beside the first item and as the menu toggle, and its levels as `items`.

### Changed

- On a phone the breadcrumb folds into a menu behind its first item. Import `ig::common/breadcrumb` for its styles and register the solid `faAngleDown` icon.

## [8.1.4] - 2026-10-04

### Fixed

- No GeoIP lookup is made for a private or reserved address from any caller, such as the settings defaults or notifications, not only the timezone middleware.

## [8.1.3] - 2026-10-04

### Fixed

- The timezone of a private or reserved address, such as in local development or tests, is the default one without a request to ip-api.com.

## [8.1.2] - 2026-10-04

### Fixed

- A modal rendered before the modal script, such as one in the header of a page whose content has its own modal, registers once the script loads instead of throwing an error.

## [8.1.1] - 2026-10-04

### Fixed

- The test suite passes with Livewire 4.4.7 and newer.

## [8.1.0] - 2026-10-04

_Stable release based on [8.1.0-rc.1]._

## [8.1.0-rc.1] - 2026-10-04

### Added

- `InternetGuru\LaravelCommon\Testing\CommonTests::register()` adds the shared layout, language, error page and i18n tests to an application's Pest suite.

### Removed

- The Playwright helpers `tests/e2e/common-tests.js`; register `CommonTests` instead.

## [8.0.1] - 2026-09-29

### Fixed

- The debugbar loads again: requests matching `sanitize.except_paths`, `_debugbar/*` by default, are neither sanitized nor reported as unmapped.

## [8.0.0] - 2026-09-28

_Stable release based on [8.0.0-rc.1]._

## [8.0.0-rc.1] - 2026-09-28

### Added

- `Number::currencySymbol($in, $locale)` returns a currency's symbol as the locale writes it, e.g. `Kč` for CZK in Czech.

### Changed

- `Number` formats in the application's locale: it follows `app()->setLocale()` instead of staying on `en`.

### Removed

- **Breaking:** `Number::currencyForHumans()` is gone; use `Number::currency($number, $in, precision: …)` and pass the precision explicitly (the macro defaulted to 0), or `Number::currencySymbol()` for the symbol alone.
- **Breaking:** `Number::formatCurrencyToInput()` is gone.

## [7.8.1] - 2026-09-23

### Changed

- Field focus rings take the theme's primary colour instead of Bootstrap's default blue.
- The `x-ig::input` tooltip icon is an outlined question mark (`fa-regular fa-circle-question`); register `faCircleQuestion` from `@fortawesome/free-regular-svg-icons` in place of `faCircleInfo`.

### Fixed

- A field's focus ring sits flush inside its border whatever the field's font size; a larger font left a gap that read as a second outline.

## [7.8.0] - 2026-09-23

_Stable release based on [7.8.0-rc.1]._

## [7.8.0-rc.1] - 2026-09-23

### Added

- `x-ig::input` takes a `tooltip` attribute, shown as an info icon after the label.

### Changed

- The arrow of an `x-ig::input` select sits at the field's right-hand edge instead of after its label.

### Fixed

- A read-only `x-ig::input` field has no clear button.
- A select, checkbox or other field with nothing to clear logs no console warning.

## [7.7.3] - 2026-09-23

### Changed

- Links are underlined with a `thin` border instead of a `1px` one.

## [7.7.2] - 2026-09-23

### Fixed

- An empty date or time field in `x-ig::input` shows its label full size, like an empty text field, instead of a raised label over a blank box.

## [7.7.1] - 2026-09-23

### Fixed

- A file set on a Livewire component in a test is uploaded instead of being rejected as a malformed payload.

## [7.7.0] - 2026-09-23

_Stable release based on [7.7.0-rc.1]._

## [7.7.0-rc.1] - 2026-09-23

### Added

- Guidelines for AI agents: `php artisan boost:update` adds how to use this package to the instructions of an application using Laravel Boost.

### Fixed

- The form example in the readme uses the `select` input type with `options`, which the component supports, instead of the `option` type it never had.

## [7.6.1] - 2026-09-22

### Fixed

- A label's icon keeps its colour once Font Awesome replaces the icon tag with an SVG.

## [7.6.0] - 2026-09-22

_Stable release based on [7.6.0-rc.1]._

## [7.6.0-rc.1] - 2026-09-22

### Fixed

- A notification records the account it was raised for whichever shape that account's key takes, so an application that keys accounts by something other than a number can still send one.

## [7.5.1] - 2026-09-21

### Fixed

- Fix dot label.

## [7.5.0] - 2026-09-21

_Stable release based on [7.5.0-rc.1]._

## [7.5.0-rc.1] - 2026-09-21

### Added

- A label can be slim: the same chip with the padding cut down, for the places it is read inside a line of text.

## [7.4.0] - 2026-09-15

_Stable release based on [7.4.0-rc.1]._

## [7.4.0-rc.1] - 2026-09-15

### Changed

- A link with a leading icon gives the icon a box of a fixed width, so a row of them - a favicon, an inline SVG, a glyph - spaces its text the same way rather than by whatever each drawing happens to be wide.
- A form sent twice in quick succession is dropped without a word: a double click is the browser repeating itself, not someone asking twice.
- Someone signed in may repeat the same submission after ten seconds rather than a minute; staff enter the same amount from the same till as a matter of course. Both windows, and the one a double click falls inside, are configurable under `ig-common.duplicate_submissions`.
- A submission refused as a repeat now reads "Please wait between form resubmissions."

## [7.3.0] - 2026-09-14

_Stable release based on [7.3.0-rc.1]._

## [7.3.0-rc.1] - 2026-09-14

### Added

- Name a value with the new `x-ig::label` chip: black on white, a light border, a small coloured dot.
- A value with no colour of its own gets one derived from its name, so a branch out of the database is labelled as readily as an enum.
- Enums carry their own label through `HasLabel` and `RendersLabel`, including into a model browser column.

## [7.2.1] - 2026-09-14

### Fixed

- Put the footer years back and translate the enquiry into Danish.
- Show the years in the footer again, as "2022–2026 by Internet Guru – All rights reserved." The © sign stays off; the years were what went missing.
- Offer the enquiry form in Danish. The 7.2.0 footer enquiry reached Danish sites untranslated, as an empty title and an empty link.

## [7.2.0] - 2026-09-14

_Stable release based on [7.2.0-rc.1]._

## [7.2.0-rc.1] - 2026-09-14

### Added

- Offer the "Want a website like this?" enquiry form from every footer, on the same line as the rights notice. Turn it off with `:inquiry="false"`, or reword it through the `inquiry-*` props.
- Badge a card whose link opens a file with its type, read off the link's path - an extension, or a folder like arXiv's `/pdf/`. Set `format` where the URL gives nothing away, or `format=""` to leave the link unmarked.

### Changed

- Share a page under the share-nodes icon, so it is no longer mistaken for the links that open in a new window.
- Drop the copyright notice from the footer, leaving the provider and the rights notice.

## [7.1.1] - 2026-09-10

### Fixed

- Keep "(Ref ABC12)" in the subject of a mail whose reference number has no name. Only a number the application named - an order number, an invoice number - is spelled out as "No. ABC12".

## [7.1.0] - 2026-09-10

_Stable release based on [7.1.0-rc.1]._

## [7.1.0-rc.1] - 2026-09-10

### Added

- Let an application name its reference number: `setRefNumber()` takes a label, and both the subject and the footer follow it.
- Give `<x-ig::input>` an `id` prop, so several copies of one form can share a page without colliding.
- Enter submits a dialog, which the browser never does on its own when the dialog is rendered outside its form.

### Changed

- Append the reference number to a subject as "No. ABC12" rather than "(Ref ABC12)".

## [7.0.1] - 2026-09-08

### Fixed

- Fix the digits pipeline throwing instead of cleaning.

## [7.0.0] - 2026-09-08

_Stable release based on [7.0.0-rc.1]._

## [7.0.0-rc.1] - 2026-09-08

### Added

- Clean up input before it is validated, based on what each value is. An e-mail is trimmed, folded to ASCII and lowercased; a phone number loses its separators; free text keeps its line breaks. Types are configured under `ig-common.sanitize`, and one registration covers controllers, Livewire components and plain `validator()` calls alike.
- Add `$request->sanitizedData()` and `$request->sanitize()`, for controllers that read `$request->input()` rather than the array `validate()` returns.
- Add the `SanitizesInput` trait, so a Livewire component can name the type of a property the configuration cannot describe — a dynamic form whose fields are `formData.0`, `formData.1`, and so on. The cleaned values come back from `validate()`; the form keeps showing what the person typed.
- Skip `#[Locked]` Livewire properties. They hold what the server put there, not what anyone typed.

### Changed

- **Breaking.** Input that matches no configured type is now reported instead of being quietly passed through: an exception while `APP_DEBUG` is on, otherwise a conservative clean-up and one log line. Each application needs to declare its own field names on upgrade. Set `IG_SANITIZE_STRICT=false` to log instead of throwing while you work through them, or `IG_SANITIZE=false` to turn the whole thing off.

## [6.1.2] - 2026-09-07

### Fixed

- Fix modals on Safari.

## [6.1.1] - 2026-09-07

### Changed

- Spell out the e-mail footer reference label ~ "Reference number XY" / "Referenční číslo XY" instead of the abbreviated "Reference no. XY".

## [6.1.0] - 2026-09-02

_Stable release based on [6.1.0-rc.1]._

## [6.1.0-rc.1] - 2026-09-02

### Changed

- Check a malformed Livewire payload at every depth of the incoming value instead of only its top level, so a nested type swap is refused at the point of entry too.

## [6.0.0] - 2026-08-31

_Stable release based on [6.0.0-rc.1]._

## [6.0.0-rc.1] - 2026-08-31

### Added

- Format association history date time to be human readable.
- Reject malformed Livewire payloads at the point of entry, so scanner traffic no longer fails deep in the render pass with an endless variety of messages.
- Collapse repeats of the same log record into one entry per time window, on every configured channel, for the levels listed in `ig-common.log_deduplication.levels`, `error` and `debug` by default.

### Changed

- Recognise malformed Livewire payloads by exception class and origin instead of message text, and log them at debug instead of error.

### Removed

- Remove Livewire 3 support; requires Livewire 4.

## [5.27.1] - 2026-08-18

### Fixed

- Fix association history creator user.

## [5.27.0] - 2026-08-18

_Stable release based on [5.27.0-rc.1]._

## [5.27.0-rc.1] - 2026-08-18

### Changed

- Association history shows related object labels instead of raw foreign key ids.

## [5.26.0] - 2026-08-14

_Stable release based on [5.26.0-rc.1]._

## [5.26.0-rc.1] - 2026-08-14

### Added

- Tag cloud Blade component, showing a list of terms as coloured chips or as a typographic word cloud fitted to the width it has.

## [5.25.1] - 2026-08-14

### Fixed

- Truncate QR code log url to prevent Data too big execption.

## [5.25.0] - 2026-08-12

_Stable release based on [5.25.0-rc.1]._

## [5.25.0-rc.1] - 2026-08-12

### Added

- Share page `id` prop, defaulting to a slug of the title, which is also the URL fragment opening the modal.

## [5.24.0] - 2026-08-12

_Stable release based on [5.24.0-rc.1]._

## [5.24.0-rc.1] - 2026-08-12

### Added

- `x-ig::modal` Blade component, rendered hidden and toggled by the framework-free `window.igModal` helper, with optional URL hash deep linking and Livewire state sync.

### Changed

- Share page modal is rendered by `x-ig::modal`, so it opens on the first click instead of waiting for Alpine.js.
- Share page modal shows the copy button and the full URL on their own lines.
- Copy URL default icon is `fa-regular fa-copy`, share page icon is `fa-regular fa-share-from-square`.

## [5.23.0] - 2026-08-12

_Stable release based on [5.23.0-rc.1]._

## [5.23.0-rc.1] - 2026-08-12

### Added

- `x-ig::card` and `x-ig::card-row` Blade components, with the `ig::common/card-row` stylesheet and the `cardRow` Alpine.js component.
- Card component styles in `ig::common/card`: badges, the linked card overlay, the grey card, `card-image` and `card-list`.
- Global `[x-cloak]` rule in `ig::common/global`, which the Alpine.js driven components rely on.
- Card prop `level`, setting the heading level of the title.
- Card row variables `$card-row-gap`, `$card-row-margin-bottom`, `$card-row-bleed`.

## [5.22.0] - 2026-08-05

_Stable release based on [5.22.0-rc.1]._

## [5.22.0-rc.1] - 2026-08-05

### Added

- Footer prop `feedback-fields`, defaulting to message, attachments and email, so the technical feedback form accepts screenshots.

## [5.21.3] - 2026-08-05

### Fixed

- Fix association history sorting.

## [5.21.2] - 2026-08-04

### Fixed

- Do not test the footer feedback to simplify composer requirements.
- Fix tests to run without the optional feedback package, removing the dependency cycle.

## [5.21.1] - 2026-08-04

### Fixed

- Fix tests.

## [5.21.0] - 2026-08-04

_Stable release based on [5.21.0-rc.1]._

## [5.21.0-rc.1] - 2026-08-04

### Changed

- Update footer share.
    - Single share page link opening a modal.
    - QR code of the shared page URL.
    - Read-only URL field selecting its content on click.
    - Copy button confirming with a check icon.
- Update footer link icons.
    - Share page link with a share icon, provider link with a coloured duotone seedling icon.
    - Optional icons for the technical feedback and complaints links.
    - `link-ico` class in the global stylesheet keeping the link underline under the text only.
    - `provider-ico` class colouring the provider icon by the `$provider-ico-color` variable.

## [5.20.0] - 2026-08-04

_Stable release based on [5.20.0-rc.1]._

## [5.20.0-rc.1] - 2026-08-04

### Added

- Add `Footer` blade component rendering the default footer with QR code, copy link, feedback form, complaints form, language switch, copyright and an optional generation time.
- Add `ShowQr` blade component rendering a QR code of the current (or given) URL in a modal.
- Add `CopyUrl` blade component copying the current (or given) URL to the clipboard.
- Add `QrCode` support class rendering inline SVG QR codes.
- Add default `location` and `occurred_at` feedback field definitions used by the complaints form.
- Add `generated` translation used by the footer generation time.

### Changed

- Require `bacon/bacon-qr-code`.
- Suggest `internetguru/laravel-feedback`; the footer renders its forms only when the package is installed.

## [5.19.0] - 2026-08-03

_Stable release based on [5.19.0-rc.1]._

## [5.19.0-rc.1] - 2026-08-03

### Changed

- Change association history timestamps to "$date by $name" format.
- Show the latest time of the association history time frame.
- Sort association history entries within a time frame ascending.

## [5.18.14] - 2026-08-03

### Fixed

- Fix timeForHumans space 1PM to 1 PM.

### Added

- Add Helpers::installSeed function.

## [5.18.13] - 2026-07-20

### Fixed

- Fix association history space.

## [5.18.12] - 2026-07-20

### Fixed

- Fix association history separator"

## [5.18.11] - 2026-07-09

### Fixed

- Fix Geolocation service to return currency.

## [5.18.10] - 2026-07-08

### Fixed

- Fix error handling.

## [5.18.9] - 2026-07-01

### Fixed

- Fix toast messages initialization.

## [5.18.8] - 2026-07-01

### Fixed

- Re-init toasts after SPA navigation.

## [5.18.7] - 2026-07-01

### Fixed

- Fix association history translations for enums and text fields.

## [5.18.6] - 2026-06-17

### Fixed

- Fix association history tracking user->id for fresh user.

## [5.18.5] - 2026-06-11

### Fixed

- Suppress another livewire bot related exceptions.

## [5.18.4] - 2026-06-11

### Fixed

- Fix prevent duplucate submissions for livewire 4.

## [5.18.3] - 2026-06-02

### Fixed

- Fix composer livewire requirement.

## [5.18.2] - 2026-06-02

### Fixed

- Add support for livewire 4.

## [5.18.1] - 2026-06-02

### Fixed

- Add support for laravel 12 and 13.

## [5.18.0] - 2026-06-01

_Stable release based on [5.18.0-rc.1]._

## [5.18.0-rc.1] - 2026-06-01

## [5.17.2] - 2026-06-01

### Fixed

- Fix bcn let user log-in condition.

## [5.17.1] - 2026-06-01

### Fixed

- Show bcn secured-part link to guests.

## [5.17.0] - 2026-05-28

_Stable release based on [5.17.0-rc.1]._

## [5.17.0-rc.1] - 2026-05-28

### Added

- Skip GeoIP lookup for known bots to prevent timeout errors.

### Changed

- Enforce a 5-second timeout on GeoIP HTTP calls to avoid long request hangs.

### Fixed

- Log a warning when a GeoIP lookup times out.

## [5.16.0] - 2026-05-26

_Stable release based on [5.16.0-rc.1]._

## [5.16.0-rc.1] - 2026-05-26

### Added

- Add auto `refresh` option to base blade file and refresh error page 503 every 30 seconds.
- Add `InjectMetaRobots` middleware that automatically injects robots value to the page `<head>` from `META_ROBOTS` env.

### Changed

- Update error 503 page messages.

## [5.15.0] - 2026-05-21

_Stable release based on [5.15.0-rc.1]._

## [5.15.0-rc.1] - 2026-05-21

### Added

- Extend association history config to support translations.
- Support boolean values in association history.

## [5.14.1] - 2026-05-19

### Fixed

- Fix sending umami role.

## [5.14.0] - 2026-05-19

_Stable release based on [5.14.0-rc.1]._

## [5.14.0-rc.1] - 2026-05-19

### Added

- Add Umami user identification `user_type` (logged/guest) and optional `user_role` for logged users.

## [5.13.7] - 2026-05-14

### Fixed

- Fix ignoring bot-errors.

## [5.13.6] - 2026-05-14

### Fixed

- Fix logging bot-caused errors.

## [5.13.5] - 2026-05-03

### Fixed

- Ignore bot-triggered Livewire errors from shouldReport.
- Remove darvis/livewire-injection-stopper.

## [5.13.4] - 2026-04-12

### Fixed

- Reinit on clerable-update event.

## [5.13.3] - 2026-04-11

### Fixed

- Fix association history merge.

## [5.13.2] - 2026-04-09

### Changed

- Review edit history output.

## [5.13.1] - 2026-04-08

### Fixed

- Update association history format to "datetime | user".

## [5.13.0] - 2026-04-07

_Stable release based on [5.13.0-rc.1]._

## [5.13.0-rc.1] - 2026-04-07

### Added

- Add e2e tests.

### Changed

- Hide empty 'from' value in edit history, show 'Added *field*' instead.
- Change 'created' to 'Entry created' in edit history.

## [5.12.0] - 2026-04-07

_Stable release based on [5.12.0-rc.1]._

## [5.12.0-rc.1] - 2026-04-07

### Added

- Add admin-button-text blade component with submit-admin translations.


## [5.11.3] - 2026-04-05

### Fixed

- Prevent recaptcha fail for multiple forms on one page by generating recaptcha id randomly according to the form action.

## [5.11.2] - 2026-04-03

### Fixed

- Override English "X from now" to "in X" to match other locales.

## [5.11.1] - 2026-04-03

### Fixed

- Fix myDiffForHumans to include 'in'.

## [5.11.0] - 2026-04-01

_Stable release based on [5.11.0-rc.1]._

## [5.11.0-rc.1] - 2026-04-01

### Added

- Add `MailMessage` `to` method for setting multiple recipients.

### Changed

- Update email footer: use domain-only URL, wrap tech info (ref, generator, IP, timezone) in `code` tags.

## [5.10.2] - 2026-03-31

### Fixed

- Fix clearable input padding.

## [5.10.1] - 2026-03-31

### Fixed

- Fix print auto-close on mobile-phones.

## [5.10.0] - 2026-03-28

_Stable release based on [5.10.0-rc.1]._

## [5.10.0-rc.1] - 2026-03-28

### Added

- Add Carbon `toDisplayTimezone` macro.

## [5.9.1] - 2026-03-28

### Fixed

- Move lang_domains config to larvel-user.

## [5.9.0] - 2026-03-28

_Stable release based on [5.9.0-rc.1]._

## [5.9.0-rc.1] - 2026-03-28

### Removed

- Remove `RedirectToLangDomain` middleware.

## [5.8.3] - 2026-03-28

### Fixed

- Replace invalid input icon with clearable.

## [5.8.2] - 2026-03-25

### Fixed

- Fix redirect to domain with the stale session.

## [5.8.1] - 2026-03-25

### Fixed

- Fix redirect to domain mw.

## [5.8.0] - 2026-03-23

_Stable release based on [5.8.0-rc.1]._

## [5.8.0-rc.1] - 2026-03-23

### Added

- Add support for language domains.

## [5.7.0] - 2026-03-23

_Stable release based on [5.7.0-rc.1]._

## [5.7.0-rc.1] - 2026-03-23

### Changed

- Edit history format to dt/dd layout (who at when, what from old to new).
- Consolidate edit history entries by same person within 10-minute window.
- Start edit history with "created by" entry.

## [5.6.5] - 2026-03-23

### Fixed

- Trim long changes in edit history.

## [5.6.4] - 2026-03-23

### Fixed

- Make textarea auto-expandable.

## [5.6.3] - 2026-03-23

### Changed

- Allow association history author id to be nullable ~ guest.

## [5.6.2] - 2026-03-22

### Fixed

- Add assoc history limit, default 10.

## [5.6.1] - 2026-03-22

### Fixed

- Fix virtual fields history logic"

## [5.6.0] - 2026-03-22

_Stable release based on [5.6.0-rc.1]._

## [5.6.0-rc.1] - 2026-03-22

### Added

- Support model appended fields.

## [5.5.0] - 2026-03-22

_Stable release based on [5.5.0-rc.1]._

## [5.5.0-rc.1] - 2026-03-22

### Added

- Add `AssociationHistory` trait, model, migration, and Blade component for tracking field changes on any model.

## [5.4.0] - 2026-03-11

_Stable release based on [5.4.0-rc.1]._

## [5.4.0-rc.1] - 2026-03-11

### Added

- Add optional subdomain to ulidUrl.

## [5.3.1] - 2026-03-11

### Changed

- Rename `token_auths` to `pin_logins` in read-only mode whitelist.

### Added

- Add `withoutRefNumber()` method to `MailMessage` to optionally exclude reference number from subject and footer.

### Fixed

- New feature 'hotfix-petrzpav'.

## [5.3.0] - 2026-03-08

_Stable release based on [5.3.0-rc.1]._

## [5.3.0-rc.1] - 2026-03-08

## [5.3.0] - 2026-03-08

### Changed

- Auto-discover breadcrumb navig translations from all registered language namespaces instead of manual config.

### Removed

- Remove `navig_namespaces` config option (no longer needed).

## [5.2.0] - 2026-02-28

_Stable release based on [5.2.0-rc.1]._

## [5.2.0-rc.1] - 2026-02-28

### Added

- Add configurable `breadcrumb_skip_prefixes` to treat internal routes (e.g. `_debugbar`, `livewire`, `storage`) as error pages in breadcrumbs, preventing missing translation warnings.

### Changed

- Remove "For security reasons" from no-reply email note.

## [5.1.0] - 2026-02-25

_Stable release based on [5.1.0-rc.1]._

## [5.1.0-rc.1] - 2026-02-25

### Added

- Add Umami analytics script injection via `UMAMI_WEBSITE_ID` env variable.

## [5.0.0] - 2026-02-25

_Stable release based on [5.0.0-rc.1]._

## [5.0.0-rc.1] - 2026-02-25

### Changed

- Register all middlewares automatically.
- Review readme.

## [4.8.6] - 2026-02-25

### Fixed

- Fix generate noreply message and update translations.

## [4.8.5] - 2026-02-25

### Fixed

- Fix readme.

## [4.8.4] - 2026-02-15

### Fixed

- Show usp=gen also in link text.

### Changed

- Move noreply message to second place in footer.

## [4.8.3] - 2026-02-15

### Fixed

- Add `?usp=gen` to email footer url.

## [4.8.2] - 2026-02-15

### Fixed

- Fix clearable to work on init with Alpine bindings.

## [4.8.1] - 2026-02-15

### Fixed

- Fix clearable to reinit only if needed to prevent flashing.

## [4.8.0] - 2026-02-14

_Stable release based on [4.8.0-rc.1]._

## [4.8.0-rc.1] - 2026-02-14

### Added

- Show ref number in the email footer.

## [4.7.6] - 2026-02-04

### Fixed

- Fix register ulid32 validation rule.

## [4.7.5] - 2026-02-04

### Fixed

- Register ulid32 validation rule.

## [4.7.4] - 2026-01-31

### Fixed

- Update email footer noreply note.

## [4.7.3] - 2026-01-28

### Fixed

- Fix changelog.

## [4.7.2] - 2026-01-28

### Fixed

- Fix noreply note to work with reply-to.

## [4.7.1] - 2026-01-28

### Fixed

- Fix noreply message notice logic.

## [4.7.0] - 2026-01-28

_Stable release based on [4.7.0-rc.1]._

## [4.7.0-rc.1] - 2026-01-28

### Added

- Add automatic replyto message to email footers when from / replyto address is no-reply.

## [4.6.4] - 2026-01-25

### Fixed

- Fix pushing workflow badges.

## [4.6.3] - 2026-01-25

### Fixed

- Update license to CC BY-NC-SA 4.0.

## [4.6.2] - 2026-01-19

### Fixed

- Add missing use for Carbon.

## [4.6.1] - 2026-01-19

### Fixed

- Verify request signature instead of allowing private ips in csrf middleware.

## [4.6.0] - 2026-01-19

_Stable release based on [4.6.0-rc.1]._

## [4.6.0-rc.1] - 2026-01-19

### Added

- Add custom VerifyCsrfToken middleware to exclude private ip addresses and livewire routes from CSRF verification.

## [4.5.2] - 2026-01-18

### Fixed

- Add missing validation messages.

## [4.5.1] - 2026-01-17

### Fixed

- Remove U from ref.

## [4.5.0] - 2026-01-17

_Stable release based on [4.5.0-rc.1]._

## [4.5.0-rc.1] - 2026-01-17

### Added

- Add Ulid32 trait and `ulid32` validation rule.

## [4.4.9] - 2026-01-17

### Fixed

- Show ref number without # and uppercase.

## [4.4.8] - 2026-01-17

### Fixed

- Fix BaseNotification properities visibility.

## [4.4.7] - 2026-01-17

### Fixed

- Fix MailMessage constructor.

## [4.4.6] - 2026-01-17

### Fixed

- Fix setting reservation refNumber.

## [4.4.5] - 2026-01-17

### Fixed

- Allow set custom refNumber.

## [4.4.4] - 2026-01-17

### Fixed

- Updated MailMessage to use the `Str::ref` macro for `$refNumber` generation.

## [4.4.3] - 2026-01-17

### Fixed

- `Str::ref` now starts with a letter and have at least one digit.

## [4.4.2] - 2026-01-17

### Fixed

- Do not initialize clearable on input type number.

## [4.4.1] - 2026-01-10

### Changed

- Update email footer "Requested from" to "Sent from".

## [4.4.0] - 2026-01-04

_Stable release based on [4.4.0-rc.1]._

## [4.4.0-rc.1] - 2026-01-04

### Added

- Add `darvis/livewire-injection-stopper` package to prevent bot injections in livewire forms.

## [4.3.0] - 2025-12-22

_Stable release based on [4.3.0-rc.1]._

## [4.3.0-rc.1] - 2025-12-22

### Changed

- Log warning when notification failed and error when failed permanently.

## [4.2.8] - 2025-12-21

### Fixed

- Fix fallback current page to app.url again.

## [4.2.7] - 2025-12-21

### Fixed

- Fallback currentPage to app.url instead of to null.

## [4.2.6] - 2025-12-21

### Fixed

- Fix clearable button tabindex.

## [4.2.5] - 2025-12-21

### Fixed

- Fix php version to 8.4.

## [4.2.4] - 2025-12-16

### Fixed

- Fix the input x button tabindex

## [4.2.3] - 2025-12-16

### Changed

- Disable the input x button tabindex.

## [4.2.2] - 2025-12-15

### Added

- Add default autocomplete according to input type.

## [4.2.1] - 2025-12-05

### Fixed

- Call initStringMacros.

## [4.2.0] - 2025-12-05

_Stable release based on [4.2.0-rc.1]._

## [4.2.0-rc.1] - 2025-12-05

### Added

- Add Str::ref macro.

## [4.1.1] - 2025-12-04

### Fixed

- Search for missing variables case insensitive.

## [4.1.0] - 2025-12-03

_Stable release based on [4.1.0-rc.1]._

## [4.1.0-rc.1] - 2025-12-03

### Added

- Add `show-error` attribute, default true, to show or hide error message in ig input component.

## [4.0.0] - 2025-12-02

_Stable release based on [4.0.0-rc.1]._

## [4.0.0-rc.1] - 2025-12-02

### Changed

- Move recaptcha into laravel-recaptchav3 package.

## [3.0.0] - 2025-11-14

_Stable release based on [3.0.0-rc.1]._

## [3.0.0-rc.1] - 2025-11-14

### Added

- Add new tests.

### Changed

- Refactor email mail message and notification base classes.

## [2.17.2] - 2025-11-12

### Fixed

- Fix email footer newlines.

## [2.17.1] - 2025-11-11

### Fixed

- Fix tests.

## [2.17.0] - 2025-11-11

_Stable release based on [2.17.0-rc.1]._

## [2.17.0-rc.1] - 2025-11-11

### Changed

- Extend email footer.

### Fixed

- Fix clearable bnutton position for textarea.

## [2.16.7] - 2025-11-07

### Added

- IP label before its value in email footer.

## [2.16.6] - 2025-11-07

### Fixed

- Email footer newlines.

## [2.16.5] - 2025-11-07

### Fixed

- Check input errors exists.

## [2.16.4] - 2025-11-07

### Fixed

- Fix clerable.

## [2.16.3] - 2025-11-04

### Fixed

- Fix double init clearable button.

## [2.16.2] - 2025-11-04

### Fixed

- Remove clearable input padding.

## [2.16.1] - 2025-11-04

### Fixed

- Make clearable work with livewire.

## [2.16.0] - 2025-11-04

_Stable release based on [2.16.0-rc.1]._

## [2.16.0-rc.1] - 2025-11-04

### Added

- Add alpine js `clearable` component to input forms, use it by default in ig input component.

### Fixed

- Allow to define ig input class.

## [2.15.3] - 2025-10-14

### Fixed

- Fix check missing variables for replace string containing `:`.

## [2.15.2] - 2025-10-13

### Fixed

- Fix timezone mw.

## [2.15.1] - 2025-10-13

### Fixed

- Fix timezone mw return.

## [2.15.0] - 2025-10-13

_Stable release based on [2.15.0-rc.1]._

## [2.15.0-rc.1] - 2025-10-13

### Added

- Add ip and timezone into email footer.
- Add `TimezoneMiddleware` to set `display_timezone` session by ip.

## [2.14.2] - 2025-10-10

### Fixed

- Fix comment.

## [2.14.1] - 2025-10-10

### Fixed

- Add missing printing dialog class.

## [2.14.0] - 2025-10-10

_Stable release based on [2.14.0-rc.1]._

## [2.14.0-rc.1] - 2025-10-10

### Added

- Add `print-button` component.

## [2.13.0] - 2025-10-09

_Stable release based on [2.13.0-rc.1]._

## [2.13.0-rc.1] - 2025-10-09

### Changed

- Add description to base layout.

## [2.12.6] - 2025-10-08

### Fixed

- Fix generating breadcrumb for protected routes.

## [2.12.5] - 2025-10-02

### Fixed

- Show 1 year for date between 11 months and 15 days and 12 months and 15 days.

## [2.12.4] - 2025-10-02

### Fixed

- Do not shrink message close button.

## [2.12.3] - 2025-10-02

### Fixed

- Skip bc routes that are not found.

## [2.12.2] - 2025-09-19

### Fixed

- Fix plain text email template

## [2.12.1] - 2025-09-19

### Fixed

- Fix email template

## [2.12.0] - 2025-09-19

_Stable release based on [2.12.0-rc.1]._

## [2.12.0-rc.1] - 2025-09-19

## [2.11.0] - 2025-09-18

_Stable release based on [2.11.0-rc.1]._

## [2.11.0-rc.1] - 2025-09-18

### Changed

- Remove external email translations.
- Simplify email template.

## [2.10.2] - 2025-09-09

### Fixed

- Fix event response can be null error in LogSentNotification.

## [2.10.1] - 2025-09-02

### Fixed

- Skip unnamed navig sub-routes.

## [2.10.0] - 2025-08-28

_Stable release based on [2.10.0-rc.1]._

## [2.10.0-rc.1] - 2025-08-28

### Changed

- Simplify eamil regards to "Sent from :url".

## [2.9.0] - 2025-08-25

_Stable release based on [2.9.0-rc.1]._

## [2.9.0-rc.1] - 2025-08-25

### Added

- Add danish translation.

## [2.8.8] - 2025-08-18

### Fixed

- Fix lang publish path.

## [2.8.7] - 2025-08-18

### Fixed

- Publish config, translations...

## [2.8.6] - 2025-08-15

### Fixed

- Add missing use.

## [2.8.5] - 2025-08-06

### Changed

- Geolocationservice throws exceptions instead of returning fallback.

## [2.8.4] - 2025-08-06

### Fixed

- Fix GeoLocation fallback.

## [2.8.3] - 2025-08-04

### Fixed

- Remove wire:ignore from form recaptcha.

## [2.8.2] - 2025-07-30

### Fixed

- Fix form wire ignore self to wire ignore.

## [2.8.1] - 2025-07-30

### Fixed

- Fix add wire ignore self to for recaptcha script"

## [2.8.0] - 2025-07-24

_Stable release based on [2.8.0-rc.1]._

## [2.8.0-rc.1] - 2025-07-24

## [2.7.1] - 2025-07-23

### Fixed

- Fix myDiffForHumans to be absolute.

## [2.7.0] - 2025-07-22

_Stable release based on [2.7.0-rc.1]._

## [2.7.0-rc.1] - 2025-07-22

## [2.6.2] - 2025-06-27

### Fixed

- Fix readonly mode translation.

## [2.6.1] - 2025-06-26

### Fixed

- Add users and socialites into allow tables for readonly mode.

## [2.6.0] - 2025-06-26

_Stable release based on [2.6.0-rc.1]._

## [2.6.0-rc.1] - 2025-06-26

### Changed

- Local mail port is always 8025.

## [2.5.1] - 2025-06-26

### Fixed

- Fix token auth not working in read-only mode.

## [2.5.0] - 2025-06-26

_Stable release based on [2.5.0-rc.1]._

## [2.5.0-rc.1] - 2025-06-26

### Changed

- Do not report DbReadOnlyException.
- Skip token_auths table queries in read-only mode.

## [2.4.2] - 2025-06-26

### Fixed

- Fix hide messages.

## [2.4.1] - 2025-06-25

### Fixed

- Update readonly info style.

## [2.4.0] - 2025-06-25

_Stable release based on [2.4.0-rc.1]._

## [2.4.0-rc.1] - 2025-06-25

### Added

- Add read-only mode info component.
- Add ReadOnlyServiceProvider to handle read-only mode.

## [2.3.2] - 2025-06-16

### Fixed

- Fix no action name.

## [2.3.1] - 2025-06-16

### Fixed

- Fix no-action form route testid.

## [2.3.0] - 2025-06-16

_Stable release based on [2.3.0-rc.1]._

## [2.3.0-rc.1] - 2025-06-16

### Added

- Add medium light border to system messages.

## [2.2.3] - 2025-06-16

### Fixed

- Fix getting route name.

## [2.2.2] - 2025-06-16

### Fixed

- Fix getting form action.

## [2.2.1] - 2025-06-16

### Fixed

- Fix missing testid.

## [2.2.0] - 2025-06-16

_Stable release based on [2.2.0-rc.1]._

## [2.2.0-rc.1] - 2025-06-16

### Added

- Add `data-testid` attributes to components for easier testing.

## [2.1.1] - 2025-05-31

### Fixed

- Make debug error page simple dd.

## [2.1.0] - 2025-05-29

_Stable release based on [2.1.0-rc.1]._

## [2.1.0-rc.1] - 2025-05-29

### Changed

- Update demo mode info styles and message.

## [2.0.5] - 2025-05-29

### Fixed

- Show exception status code in debug.

## [2.0.4] - 2025-05-28

### Fixed

- Throw execption iff app queue connection is sync.

## [2.0.3] - 2025-05-27

### Fixed

- Revert previous hotfix.

## [2.0.2] - 2025-05-27

### Fixed

- Fix footer section default content.

## [2.0.1] - 2025-05-15

### Fixed

- Log also replyto.

## [2.0.0] - 2025-05-15

_Stable release based on [2.0.0-rc.1]._

## [2.0.0-rc.1] - 2025-05-15

### Added

- Add `MailMessage` that add ref to subject.
- Log emails into database and to standard log using notification sent listener.

## [1.0.4] - 2025-05-09

### Fixed

- Fix compose recaptcha version to dev-master.

## [1.0.3] - 2025-05-09

### Fixed

- Add recaptcha to form only iff enabled.

## [1.0.2] - 2025-05-09

### Fixed

- Update ReCaptcha isEnabled function.

## [1.0.1] - 2025-05-09

### Fixed

- Fix recaptcha composer version.

## [1.0.0] - 2025-05-09

_Stable release based on [1.0.0-rc.1]._

## [1.0.0-rc.1] - 2025-05-09

### Added

- Bind default `ReCaptchaInterface` service.

## [0.14.3] - 2025-05-08

### Fixed

- Fix handling 403.

## [0.14.2] - 2025-05-07

### Fixed

- Do not log `Translator:has`.

## [0.14.1] - 2025-04-25

### Fixed

- Fix diff.sh to show composer.lock diff

## [0.14.0] - 2025-04-25

_Stable release based on [0.14.0-rc.1]._

## [0.14.0-rc.1] - 2025-04-25

### Added

- Add diff.sh script to show components version diff to given revision.

## [0.13.2] - 2025-04-25

### Fixed

- Fix email feedback variable name.

## [0.13.1] - 2025-04-25

### Fixed

- Fix tech support link encoding

## [0.13.0] - 2025-04-17

_Stable release based on [0.13.0-rc.1]._

## [0.13.0-rc.1] - 2025-04-17

### Added

- Add `<x-ig::footer-copy>` blade component.
- Add `randomWorkTime` macro for `Carbon`.
- Add `timeForHumans` macro for `Carbon`.

### Changed

- Always show `Ignition` error page in debug mode.

### Fixed

- Translate i18n index page.
- Fix navig translation for 404 pages.

## [0.12.1] - 2025-04-16

### Fixed

- Fix empty translation key in log.

## [0.12.0] - 2025-04-16

_Stable release based on [0.12.0-rc.1]._

## [0.12.0-rc.1] - 2025-04-16

### Added

- Support breadcrumb dynamic parameter translations.

### Fixed

- Fix `Translator::has` function check for missing translations with parameters.

## [0.11.2] - 2025-04-16

### Fixed

- Separate email salutation-plain.
- Separate email service into blade to be customizable.
- Fix error messages foreach error bag.

## [0.11.1] - 2025-04-16

### Fixed

- Fix success messages duplication.

## [0.11.0] - 2025-04-16

_Stable release based on [0.11.0-rc.1]._

## [0.11.0-rc.1] - 2025-04-16

### Changed

- Refactor messages component into livewire with `ig-message` event listener for dynamic messages.

## [0.10.2] - 2025-04-15

### Fixed

- Do not process any exception in testing mode.

## [0.10.1] - 2025-04-15

### Fixed

- Fix editable warning when submitting form.

## [0.10.0] - 2025-04-11

_Stable release based on [0.10.0-rc.1]._

## [0.10.0-rc.1] - 2025-04-11

### Added

- Add `email-feedback` blade component.

## [0.9.0] - 2025-04-09

_Stable release based on [0.9.0-rc.1]._

## [0.9.0-rc.1] - 2025-04-09

### Added

- Add editable Alpine JS component and simple blade helper `<x-ig::editable />`.

## [0.8.2] - 2025-04-08

### Fixed

- Fix route dynamic parameters.

## [0.8.1] - 2025-04-08

### Changed

- Separate email salutation into blade component to be customizable.

## [0.8.0] - 2025-04-07

_Stable release based on [0.8.0-rc.1]._

## [0.8.0-rc.1] - 2025-04-07

### Added

- Support route parameters in `parseUrlPath` ~ in breadcrumb and title.

## [0.7.11] - 2025-04-07

### Fixed

- Do not accept img requests im prevPage.

## [0.7.10] - 2025-04-07

### Fixed

- Fix routes are not in web middleware group.

## [0.7.9] - 2025-04-07

### Fixed

- Fix error page index description and links translations.

## [0.7.8] - 2025-04-04

### Fixed

- Keep Laravel handle the 500 error in debug mode.

## [0.7.7] - 2025-04-04

### Fixed

- Rethrow 500 if debug mode is enabled.

## [0.7.6] - 2025-04-04

### Fixed

- Fix 419, 429 and ConnectException go back with input and error message.
- Fix missing json error handling.

## [0.7.5] - 2025-04-03

### Fixed

- Fix parseUrlPath not working with livewire properly.

## [0.7.4] - 2025-04-03

### Fixed

- Add SetPrevPage middleware to fix laravel _prev session.

## [0.7.3] - 2025-04-03

### Fixed

- Remove floating label custom styles to fix background.

## [0.7.2] - 2025-04-03

### Fixed

- Make label color transparent.

## [0.7.1] - 2025-04-01

### Fixed

- Fix error pages and reduce views.

## [0.7.0] - 2025-04-01

_Stable release based on [0.7.0-rc.1]._

## [0.7.0-rc.1] - 2025-04-01

### Added

- Add error handler and error pages.
- Add errors index page.
- Add i18n index page.

## [0.6.3] - 2025-03-14

### Fixed

- Update error pages.

## [0.6.2] - 2025-03-14

### Fixed

- Show if component signature is not available.

## [0.6.1] - 2025-03-14

### Fixed

- Fix missing email subcopy usp plain.

## [0.6.0] - 2025-03-14

_Stable release based on [0.6.0-rc.1]._

## [0.6.0-rc.1] - 2025-03-14

### Added

- Add base view.
- Add Translator test pages.

### Fixed

- Fix Translator missing translation detection and fallback.

## [0.5.4] - 2025-03-13

### Fixed

- Fix Translator double logging in debug mode.

## [0.5.3] - 2025-03-13

### Fixed

- Always log missing translation.

## [0.5.2] - 2025-03-13

### Fixed

- Fix Translator fallback.

### Changed

- Make multiple i18n testing pages.

## [0.5.1] - 2025-03-13

### Fixed

- Add missing email button usp.

## [0.5.0] - 2025-03-13

_Stable release based on [0.5.0-rc.2]._

## [0.5.0-rc.2] - 2025-03-13

### Added

- Add email layouts, components and translations.

## [0.5.0-rc.1] - 2025-02-19

## [0.4.7] - 2025-03-04

### Fixed

- Check vendor for missing translations.

## [0.4.6] - 2025-03-04

### Fixed

- Demonstrate translations on /test-trans page.

## [0.4.5] - 2025-03-04

### Fixed

- Fix check for missing translations only when debug true.

## [0.4.4] - 2025-03-03

### Fixed

- Keep placeholder bg to white.

## [0.4.3] - 2025-02-27

### Fixed

- Hide branch and commit in component signatures because vendor normaly not have `.git` folder.

## [0.4.2] - 2025-02-19

### Fixed

- Add missing mark styles.

## [0.4.1] - 2025-02-19

### Added

- Add component signatures component.

## [0.4.0] - 2025-02-19

_Stable release based on [0.4.0-rc.1]._

## [0.4.0-rc.1] - 2025-02-19

### Added

- Add `CheckPostItemNames` middleware.
- Add Number currency and Carbon macros.
- Generate code-coverage badges.
- Add Dockerfile for local testing.
- Add `getEmailClientLink` function to helpers.
- Add `<x-ig::breadcrumb>` blade component.
- Merge `internetguru/blade-components` into this package.
- Add custom Translator class to handle missing translation keys and variables.

## [0.3.1] - 2024-09-12

### Fixed

- Fix CarbonIntervalCast usage.

## [0.3.0] - 2024-09-12

_Stable release based on [0.3.0-rc.1]._

## [0.3.0-rc.1] - 2024-09-12

### Added

- Add `carbon-interval` cast.

## [0.2.0] - 2024-09-12

_Stable release based on [0.2.0-rc.1]._

## [0.2.0-rc.1] - 2024-09-12

### Changed

- Update README.md file installation instructions and usage examples.

## [0.1.0] - 2024-09-12

_Stable release based on [0.1.0-rc.1]._

## [0.1.0-rc.1] - 2024-09-12

### Added

- Create tests for `Helpers` class.
- Add `Helpers` class with `getAppInfoArray` and `getAppInfo` methods.
- Initial project structure.
- New changelog file.

## [0.0.0] - 2024-09-12

[Unreleased]: https://github.com/internetguru/laravel-common/compare/staging...dev
[15.14.1]: https://github.com/internetguru/laravel-common/compare/v15.14.0...v15.14.1
[15.14.0]: https://github.com/internetguru/laravel-common/compare/v15.13.0...v15.14.0
[15.14.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.13.0...staging
[15.13.0]: https://github.com/internetguru/laravel-common/compare/v15.12.0...v15.13.0
[15.13.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.12.0...staging
[15.12.0]: https://github.com/internetguru/laravel-common/compare/v15.11.0...v15.12.0
[15.12.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.11.0...staging
[15.11.0]: https://github.com/internetguru/laravel-common/compare/v15.10.0...v15.11.0
[15.11.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.10.0...staging
[15.10.0]: https://github.com/internetguru/laravel-common/compare/v15.9.1...v15.10.0
[15.10.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.9.1...staging
[15.9.1]: https://github.com/internetguru/laravel-common/compare/v15.9.0...v15.9.1
[15.9.0]: https://github.com/internetguru/laravel-common/compare/v15.8.0...v15.9.0
[15.9.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.8.0...staging
[15.8.0]: https://github.com/internetguru/laravel-common/compare/v15.7.0...v15.8.0
[15.8.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.7.0...staging
[15.7.0]: https://github.com/internetguru/laravel-common/compare/v15.6.0...v15.7.0
[15.7.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.6.0...staging
[15.6.0]: https://github.com/internetguru/laravel-common/compare/v15.5.0...v15.6.0
[15.6.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.5.0...staging
[15.5.0]: https://github.com/internetguru/laravel-common/compare/v15.4.0...v15.5.0
[15.5.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.4.0...staging
[15.4.0]: https://github.com/internetguru/laravel-common/compare/v15.3.0...v15.4.0
[15.4.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.3.0...staging
[15.3.0]: https://github.com/internetguru/laravel-common/compare/v15.2.0...v15.3.0
[15.3.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.2.0...staging
[15.2.0]: https://github.com/internetguru/laravel-common/compare/v15.1.0...v15.2.0
[15.2.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.1.0...staging
[15.1.0]: https://github.com/internetguru/laravel-common/compare/v15.0.0...v15.1.0
[15.1.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v15.0.0...staging
[15.0.0]: https://github.com/internetguru/laravel-common/compare/v14.19.0...v15.0.0
[15.0.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.19.0...staging
[14.19.0]: https://github.com/internetguru/laravel-common/compare/v14.18.0...v14.19.0
[14.19.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v14.18.0
[14.18.0]: https://github.com/internetguru/laravel-common/compare/v14.17.1...v14.18.0
[14.18.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v14.17.1
[14.17.1]: https://github.com/internetguru/laravel-common/compare/v14.17.0...v14.17.1
[14.17.0]: https://github.com/internetguru/laravel-common/compare/v14.16.0...v14.17.0
[14.17.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.16.0...staging
[14.16.0]: https://github.com/internetguru/laravel-common/compare/v14.15.1...v14.16.0
[14.16.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.15.1...staging
[14.15.1]: https://github.com/internetguru/laravel-common/compare/v14.15.0...v14.15.1
[14.15.0]: https://github.com/internetguru/laravel-common/compare/v14.14.1...v14.15.0
[14.15.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.14.1...staging
[14.14.1]: https://github.com/internetguru/laravel-common/compare/v14.14.0...v14.14.1
[14.14.0]: https://github.com/internetguru/laravel-common/compare/v14.13.0...v14.14.0
[14.14.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.13.0...staging
[14.13.0]: https://github.com/internetguru/laravel-common/compare/v14.12.0...v14.13.0
[14.13.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.12.0...staging
[14.12.0]: https://github.com/internetguru/laravel-common/compare/v14.11.1...v14.12.0
[14.12.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.11.1...staging
[14.11.1]: https://github.com/internetguru/laravel-common/compare/v14.11.0...v14.11.1
[14.11.0]: https://github.com/internetguru/laravel-common/compare/v14.10.0...v14.11.0
[14.11.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.10.0...staging
[14.10.0]: https://github.com/internetguru/laravel-common/compare/v14.9.0...v14.10.0
[14.10.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.9.0...staging
[14.9.0]: https://github.com/internetguru/laravel-common/compare/v14.8.0...v14.9.0
[14.9.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.8.0...staging
[14.8.0]: https://github.com/internetguru/laravel-common/compare/v14.7.0...v14.8.0
[14.8.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.7.0...staging
[14.7.0]: https://github.com/internetguru/laravel-common/compare/v14.6.0...v14.7.0
[14.7.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.6.0...staging
[14.6.0]: https://github.com/internetguru/laravel-common/compare/v14.5.0...v14.6.0
[14.6.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.5.0...staging
[14.5.0]: https://github.com/internetguru/laravel-common/compare/v14.4.0...v14.5.0
[14.5.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.4.0...staging
[14.4.0]: https://github.com/internetguru/laravel-common/compare/v14.3.0...v14.4.0
[14.4.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.3.0...staging
[14.3.0]: https://github.com/internetguru/laravel-common/compare/v14.2.0...v14.3.0
[14.3.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.2.0...staging
[14.2.0]: https://github.com/internetguru/laravel-common/compare/v14.1.0...v14.2.0
[14.2.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.1.0...staging
[14.1.0]: https://github.com/internetguru/laravel-common/compare/v14.0.0...v14.1.0
[14.1.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v14.0.0...staging
[14.0.0]: https://github.com/internetguru/laravel-common/compare/v13.0.0...v14.0.0
[14.0.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v13.0.0...staging
[13.0.0]: https://github.com/internetguru/laravel-common/compare/v12.8.1...v13.0.0
[13.0.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v12.8.1...staging
[12.8.1]: https://github.com/internetguru/laravel-common/compare/v12.8.0...v12.8.1
[12.8.0]: https://github.com/internetguru/laravel-common/compare/v12.7.0...v12.8.0
[12.8.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v12.7.0...staging
[12.7.0]: https://github.com/internetguru/laravel-common/compare/v12.6.0...v12.7.0
[12.7.0-rc.1]: https://github.com/internetguru/laravel-common/compare/v12.6.0...staging
[12.6.0]: https://github.com/internetguru/laravel-common/compare/v12.5.0...v12.6.0
[12.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.5.0
[12.5.0]: https://github.com/internetguru/laravel-common/compare/v12.4.0...v12.5.0
[12.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.4.0
[12.4.0]: https://github.com/internetguru/laravel-common/compare/v12.3.0...v12.4.0
[12.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.3.0
[12.3.0]: https://github.com/internetguru/laravel-common/compare/v12.2.1...v12.3.0
[12.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.2.1
[12.2.1]: https://github.com/internetguru/laravel-common/compare/v12.2.0...v12.2.1
[12.2.0]: https://github.com/internetguru/laravel-common/compare/v12.1.0...v12.2.0
[12.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.1.0
[12.1.0]: https://github.com/internetguru/laravel-common/compare/v12.0.0...v12.1.0
[12.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v12.0.0
[12.0.0]: https://github.com/internetguru/laravel-common/compare/v11.3.0...v12.0.0
[12.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v11.3.0
[11.3.0]: https://github.com/internetguru/laravel-common/compare/v11.2.0...v11.3.0
[11.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v11.2.0
[11.2.0]: https://github.com/internetguru/laravel-common/compare/v11.1.1...v11.2.0
[11.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v11.1.1
[11.1.1]: https://github.com/internetguru/laravel-common/compare/v11.1.0...v11.1.1
[11.1.0]: https://github.com/internetguru/laravel-common/compare/v11.0.0...v11.1.0
[11.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v11.0.0
[11.0.0]: https://github.com/internetguru/laravel-common/compare/v10.15.0...v11.0.0
[11.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.15.0
[10.15.0]: https://github.com/internetguru/laravel-common/compare/v10.14.0...v10.15.0
[10.15.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.14.0
[10.14.0]: https://github.com/internetguru/laravel-common/compare/v10.13.0...v10.14.0
[10.14.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.13.0
[10.13.0]: https://github.com/internetguru/laravel-common/compare/v10.12.0...v10.13.0
[10.13.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.12.0
[10.12.0]: https://github.com/internetguru/laravel-common/compare/v10.11.0...v10.12.0
[10.12.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.11.0
[10.11.0]: https://github.com/internetguru/laravel-common/compare/v10.10.0...v10.11.0
[10.11.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.10.0
[10.10.0]: https://github.com/internetguru/laravel-common/compare/v10.9.0...v10.10.0
[10.10.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.9.0
[10.9.0]: https://github.com/internetguru/laravel-common/compare/v10.8.0...v10.9.0
[10.9.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.8.0
[10.8.0]: https://github.com/internetguru/laravel-common/compare/v10.7.0...v10.8.0
[10.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.7.0
[10.7.0]: https://github.com/internetguru/laravel-common/compare/v10.6.0...v10.7.0
[10.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.6.0
[10.6.0]: https://github.com/internetguru/laravel-common/compare/v10.5.0...v10.6.0
[10.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.5.0
[10.5.0]: https://github.com/internetguru/laravel-common/compare/v10.4.0...v10.5.0
[10.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.4.0
[10.4.0]: https://github.com/internetguru/laravel-common/compare/v10.3.0...v10.4.0
[10.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.3.0
[10.3.0]: https://github.com/internetguru/laravel-common/compare/v10.2.0...v10.3.0
[10.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.2.0
[10.2.0]: https://github.com/internetguru/laravel-common/compare/v10.1.0...v10.2.0
[10.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.1.0
[10.1.0]: https://github.com/internetguru/laravel-common/compare/v10.0.0...v10.1.0
[10.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v10.0.0
[10.0.0]: https://github.com/internetguru/laravel-common/compare/v9.6.3...v10.0.0
[10.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.6.3
[9.6.3]: https://github.com/internetguru/laravel-common/compare/v9.6.2...v9.6.3
[9.6.2]: https://github.com/internetguru/laravel-common/compare/v9.6.1...v9.6.2
[9.6.1]: https://github.com/internetguru/laravel-common/compare/v9.6.0...v9.6.1
[9.6.0]: https://github.com/internetguru/laravel-common/compare/v9.5.0...v9.6.0
[9.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.5.0
[9.5.0]: https://github.com/internetguru/laravel-common/compare/v9.4.0...v9.5.0
[9.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.4.0
[9.4.0]: https://github.com/internetguru/laravel-common/compare/v9.3.0...v9.4.0
[9.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.3.0
[9.3.0]: https://github.com/internetguru/laravel-common/compare/v9.2.0...v9.3.0
[9.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.2.0
[9.2.0]: https://github.com/internetguru/laravel-common/compare/v9.1.0...v9.2.0
[9.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.1.0
[9.1.0]: https://github.com/internetguru/laravel-common/compare/v9.0.2...v9.1.0
[9.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v9.0.2
[9.0.2]: https://github.com/internetguru/laravel-common/compare/v9.0.1...v9.0.2
[9.0.1]: https://github.com/internetguru/laravel-common/compare/v9.0.0...v9.0.1
[9.0.0]: https://github.com/internetguru/laravel-common/compare/v8.11.2...v9.0.0
[9.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.11.2
[8.11.2]: https://github.com/internetguru/laravel-common/compare/v8.11.1...v8.11.2
[8.11.1]: https://github.com/internetguru/laravel-common/compare/v8.11.0...v8.11.1
[8.11.0]: https://github.com/internetguru/laravel-common/compare/v8.10.1...v8.11.0
[8.11.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.10.1
[8.10.1]: https://github.com/internetguru/laravel-common/compare/v8.10.0...v8.10.1
[8.10.0]: https://github.com/internetguru/laravel-common/compare/v8.9.0...v8.10.0
[8.10.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.9.0
[8.9.0]: https://github.com/internetguru/laravel-common/compare/v8.8.0...v8.9.0
[8.9.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.8.0
[8.8.0]: https://github.com/internetguru/laravel-common/compare/v8.7.4...v8.8.0
[8.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.7.4
[8.7.4]: https://github.com/internetguru/laravel-common/compare/v8.7.3...v8.7.4
[8.7.3]: https://github.com/internetguru/laravel-common/compare/v8.7.2...v8.7.3
[8.7.2]: https://github.com/internetguru/laravel-common/compare/v8.7.1...v8.7.2
[8.7.1]: https://github.com/internetguru/laravel-common/compare/v8.7.0...v8.7.1
[8.7.0]: https://github.com/internetguru/laravel-common/compare/v8.6.0...v8.7.0
[8.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.6.0
[8.6.0]: https://github.com/internetguru/laravel-common/compare/v8.5.0...v8.6.0
[8.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.5.0
[8.5.0]: https://github.com/internetguru/laravel-common/compare/v8.4.4...v8.5.0
[8.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.4.4
[8.4.4]: https://github.com/internetguru/laravel-common/compare/v8.4.3...v8.4.4
[8.4.3]: https://github.com/internetguru/laravel-common/compare/v8.4.2...v8.4.3
[8.4.2]: https://github.com/internetguru/laravel-common/compare/v8.4.1...v8.4.2
[8.4.1]: https://github.com/internetguru/laravel-common/compare/v8.4.0...v8.4.1
[8.4.0]: https://github.com/internetguru/laravel-common/compare/v8.3.1...v8.4.0
[8.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.3.1
[8.3.1]: https://github.com/internetguru/laravel-common/compare/v8.3.0...v8.3.1
[8.3.0]: https://github.com/internetguru/laravel-common/compare/v8.2.0...v8.3.0
[8.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.2.0
[8.2.0]: https://github.com/internetguru/laravel-common/compare/v8.1.4...v8.2.0
[8.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.1.4
[8.1.4]: https://https://github.com/internetguru/laravel-common/compare/v8.1.3...v8.1.4
[8.1.3]: https://https://github.com/internetguru/laravel-common/compare/v8.1.2...v8.1.3
[8.1.2]: https://https://github.com/internetguru/laravel-common/compare/v8.1.1...v8.1.2
[8.1.1]: https://https://github.com/internetguru/laravel-common/compare/v8.1.0...v8.1.1
[8.1.0]: https://https://github.com/internetguru/laravel-common/compare/v8.0.1...v8.1.0
[8.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v8.0.1
[8.0.1]: https://https://github.com/internetguru/laravel-common/compare/v8.0.0...v8.0.1
[8.0.0]: https://https://github.com/internetguru/laravel-common/compare/v7.8.1...v8.0.0
[8.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.8.1
[7.8.1]: https://https://github.com/internetguru/laravel-common/compare/v7.8.0...v7.8.1
[7.8.0]: https://https://github.com/internetguru/laravel-common/compare/v7.7.3...v7.8.0
[7.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.7.3
[7.7.3]: https://https://github.com/internetguru/laravel-common/compare/v7.7.2...v7.7.3
[7.7.2]: https://https://github.com/internetguru/laravel-common/compare/v7.7.1...v7.7.2
[7.7.1]: https://https://github.com/internetguru/laravel-common/compare/v7.7.0...v7.7.1
[7.7.0]: https://https://github.com/internetguru/laravel-common/compare/v7.6.1...v7.7.0
[7.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.6.1
[7.6.1]: https://https://github.com/internetguru/laravel-common/compare/v7.6.0...v7.6.1
[7.6.0]: https://https://github.com/internetguru/laravel-common/compare/v7.5.1...v7.6.0
[7.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.5.1
[7.5.1]: https://https://github.com/internetguru/laravel-common/compare/v7.5.0...v7.5.1
[7.5.0]: https://https://github.com/internetguru/laravel-common/compare/v7.4.0...v7.5.0
[7.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.4.0
[7.4.0]: https://https://github.com/internetguru/laravel-common/compare/v7.3.0...v7.4.0
[7.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.3.0
[7.3.0]: https://https://github.com/internetguru/laravel-common/compare/v7.2.1...v7.3.0
[7.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.2.1
[7.2.1]: https://https://github.com/internetguru/laravel-common/compare/v7.2.0...v7.2.1
[7.2.0]: https://https://github.com/internetguru/laravel-common/compare/v7.1.1...v7.2.0
[7.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.1.1
[7.1.1]: https://https://github.com/internetguru/laravel-common/compare/v7.1.0...v7.1.1
[7.1.0]: https://https://github.com/internetguru/laravel-common/compare/v7.0.1...v7.1.0
[7.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v7.0.1
[7.0.1]: https://https://github.com/internetguru/laravel-common/compare/v7.0.0...v7.0.1
[7.0.0]: https://https://github.com/internetguru/laravel-common/compare/v6.1.2...v7.0.0
[7.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v6.1.2
[6.1.2]: https://https://github.com/internetguru/laravel-common/compare/v6.1.1...v6.1.2
[6.1.1]: https://https://github.com/internetguru/laravel-common/compare/v6.1.0...v6.1.1
[6.1.0]: https://https://github.com/internetguru/laravel-common/compare/v6.0.0...v6.1.0
[6.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v6.0.0
[6.0.0]: https://https://github.com/internetguru/laravel-common/compare/v5.27.1...v6.0.0
[6.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.27.1
[5.27.1]: https://https://github.com/internetguru/laravel-common/compare/v5.27.0...v5.27.1
[5.27.0]: https://https://github.com/internetguru/laravel-common/compare/v5.26.0...v5.27.0
[5.27.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.26.0
[5.26.0]: https://https://github.com/internetguru/laravel-common/compare/v5.25.1...v5.26.0
[5.26.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.25.1
[5.25.1]: https://https://github.com/internetguru/laravel-common/compare/v5.25.0...v5.25.1
[5.25.0]: https://https://github.com/internetguru/laravel-common/compare/v5.24.0...v5.25.0
[5.25.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.24.0
[5.24.0]: https://https://github.com/internetguru/laravel-common/compare/v5.23.0...v5.24.0
[5.24.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.23.0
[5.23.0]: https://https://github.com/internetguru/laravel-common/compare/v5.22.0...v5.23.0
[5.23.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.22.0
[5.22.0]: https://https://github.com/internetguru/laravel-common/compare/v5.21.3...v5.22.0
[5.22.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.21.3
[5.21.3]: https://https://github.com/internetguru/laravel-common/compare/v5.21.2...v5.21.3
[5.21.2]: https://https://github.com/internetguru/laravel-common/compare/v5.21.1...v5.21.2
[5.21.1]: https://https://github.com/internetguru/laravel-common/compare/v5.21.0...v5.21.1
[5.21.0]: https://https://github.com/internetguru/laravel-common/compare/v5.20.0...v5.21.0
[5.21.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.20.0
[5.20.0]: https://https://github.com/internetguru/laravel-common/compare/v5.19.0...v5.20.0
[5.20.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.19.0
[5.19.0]: https://https://github.com/internetguru/laravel-common/compare/v5.18.14...v5.19.0
[5.19.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.18.14
[5.18.14]: https://https://github.com/internetguru/laravel-common/compare/v5.18.13...v5.18.14
[5.18.13]: https://https://github.com/internetguru/laravel-common/compare/v5.18.12...v5.18.13
[5.18.12]: https://https://github.com/internetguru/laravel-common/compare/v5.18.11...v5.18.12
[5.18.11]: https://https://github.com/internetguru/laravel-common/compare/v5.18.10...v5.18.11
[5.18.10]: https://https://github.com/internetguru/laravel-common/compare/v5.18.9...v5.18.10
[5.18.9]: https://https://github.com/internetguru/laravel-common/compare/v5.18.8...v5.18.9
[5.18.8]: https://https://github.com/internetguru/laravel-common/compare/v5.18.7...v5.18.8
[5.18.7]: https://https://github.com/internetguru/laravel-common/compare/v5.18.6...v5.18.7
[5.18.6]: https://https://github.com/internetguru/laravel-common/compare/v5.18.5...v5.18.6
[5.18.5]: https://https://github.com/internetguru/laravel-common/compare/v5.18.4...v5.18.5
[5.18.4]: https://https://github.com/internetguru/laravel-common/compare/v5.18.3...v5.18.4
[5.18.3]: https://https://github.com/internetguru/laravel-common/compare/v5.18.2...v5.18.3
[5.18.2]: https://https://github.com/internetguru/laravel-common/compare/v5.18.1...v5.18.2
[5.18.1]: https://https://github.com/internetguru/laravel-common/compare/v5.18.0...v5.18.1
[5.18.0]: https://https://github.com/internetguru/laravel-common/compare/v5.17.2...v5.18.0
[5.18.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.17.2
[5.17.2]: https://https://github.com/internetguru/laravel-common/compare/v5.17.1...v5.17.2
[5.17.1]: https://https://github.com/internetguru/laravel-common/compare/v5.17.0...v5.17.1
[5.17.0]: https://https://github.com/internetguru/laravel-common/compare/v5.16.0...v5.17.0
[5.17.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.16.0
[5.16.0]: https://https://github.com/internetguru/laravel-common/compare/v5.15.0...v5.16.0
[5.16.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.15.0
[5.15.0]: https://https://github.com/internetguru/laravel-common/compare/v5.14.1...v5.15.0
[5.15.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.14.1
[5.14.1]: https://https://github.com/internetguru/laravel-common/compare/v5.14.0...v5.14.1
[5.14.0]: https://https://github.com/internetguru/laravel-common/compare/v5.13.7...v5.14.0
[5.14.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.13.7
[5.13.7]: https://https://github.com/internetguru/laravel-common/compare/v5.13.6...v5.13.7
[5.13.6]: https://https://github.com/internetguru/laravel-common/compare/v5.13.5...v5.13.6
[5.13.5]: https://https://github.com/internetguru/laravel-common/compare/v5.13.4...v5.13.5
[5.13.4]: https://https://github.com/internetguru/laravel-common/compare/v5.13.3...v5.13.4
[5.13.3]: https://https://github.com/internetguru/laravel-common/compare/v5.13.2...v5.13.3
[5.13.2]: https://https://github.com/internetguru/laravel-common/compare/v5.13.1...v5.13.2
[5.13.1]: https://https://github.com/internetguru/laravel-common/compare/v5.13.0...v5.13.1
[5.13.0]: https://https://github.com/internetguru/laravel-common/compare/v5.12.0...v5.13.0
[5.13.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.12.0
[5.12.0]: https://https://github.com/internetguru/laravel-common/compare/v5.11.3...v5.12.0
[5.12.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.11.3
[5.11.3]: https://https://github.com/internetguru/laravel-common/compare/v5.11.2...v5.11.3
[5.11.2]: https://https://github.com/internetguru/laravel-common/compare/v5.11.1...v5.11.2
[5.11.1]: https://https://github.com/internetguru/laravel-common/compare/v5.11.0...v5.11.1
[5.11.0]: https://https://github.com/internetguru/laravel-common/compare/v5.10.2...v5.11.0
[5.11.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.10.2
[5.10.2]: https://https://github.com/internetguru/laravel-common/compare/v5.10.1...v5.10.2
[5.10.1]: https://https://github.com/internetguru/laravel-common/compare/v5.10.0...v5.10.1
[5.10.0]: https://https://github.com/internetguru/laravel-common/compare/v5.9.1...v5.10.0
[5.10.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.9.1
[5.9.1]: https://https://github.com/internetguru/laravel-common/compare/v5.9.0...v5.9.1
[5.9.0]: https://https://github.com/internetguru/laravel-common/compare/v5.8.3...v5.9.0
[5.9.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.8.3
[5.8.3]: https://https://github.com/internetguru/laravel-common/compare/v5.8.2...v5.8.3
[5.8.2]: https://https://github.com/internetguru/laravel-common/compare/v5.8.1...v5.8.2
[5.8.1]: https://https://github.com/internetguru/laravel-common/compare/v5.8.0...v5.8.1
[5.8.0]: https://https://github.com/internetguru/laravel-common/compare/v5.7.0...v5.8.0
[5.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.7.0
[5.7.0]: https://https://github.com/internetguru/laravel-common/compare/v5.6.5...v5.7.0
[5.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.6.5
[5.6.5]: https://https://github.com/internetguru/laravel-common/compare/v5.6.4...v5.6.5
[5.6.4]: https://https://github.com/internetguru/laravel-common/compare/v5.6.3...v5.6.4
[5.6.3]: https://https://github.com/internetguru/laravel-common/compare/v5.6.2...v5.6.3
[5.6.2]: https://https://github.com/internetguru/laravel-common/compare/v5.6.1...v5.6.2
[5.6.1]: https://https://github.com/internetguru/laravel-common/compare/v5.6.0...v5.6.1
[5.6.0]: https://https://github.com/internetguru/laravel-common/compare/v5.5.0...v5.6.0
[5.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.5.0
[5.5.0]: https://https://github.com/internetguru/laravel-common/compare/v5.4.0...v5.5.0
[5.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.4.0
[5.4.0]: https://https://github.com/internetguru/laravel-common/compare/v5.3.1...v5.4.0
[5.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.3.1
[5.3.1]: https://https://github.com/internetguru/laravel-common/compare/v5.3.0...v5.3.1
[5.3.0]: https://https://github.com/internetguru/laravel-common/compare/v5.2.0...v5.3.0
[5.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.2.0
[5.2.0]: https://https://github.com/internetguru/laravel-common/compare/v5.1.0...v5.2.0
[5.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.1.0
[5.1.0]: https://https://github.com/internetguru/laravel-common/compare/v5.0.0...v5.1.0
[5.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v5.0.0
[5.0.0]: https://https://github.com/internetguru/laravel-common/compare/v4.8.6...v5.0.0
[5.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.8.6
[4.8.6]: https://https://github.com/internetguru/laravel-common/compare/v4.8.5...v4.8.6
[4.8.5]: https://https://github.com/internetguru/laravel-common/compare/v4.8.4...v4.8.5
[4.8.4]: https://https://github.com/internetguru/laravel-common/compare/v4.8.3...v4.8.4
[4.8.3]: https://https://github.com/internetguru/laravel-common/compare/v4.8.2...v4.8.3
[4.8.2]: https://https://github.com/internetguru/laravel-common/compare/v4.8.1...v4.8.2
[4.8.1]: https://https://github.com/internetguru/laravel-common/compare/v4.8.0...v4.8.1
[4.8.0]: https://https://github.com/internetguru/laravel-common/compare/v4.7.6...v4.8.0
[4.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.7.6
[4.7.6]: https://https://github.com/internetguru/laravel-common/compare/v4.7.5...v4.7.6
[4.7.5]: https://https://github.com/internetguru/laravel-common/compare/v4.7.4...v4.7.5
[4.7.4]: https://https://github.com/internetguru/laravel-common/compare/v4.7.3...v4.7.4
[4.7.3]: https://https://github.com/internetguru/laravel-common/compare/v4.7.2...v4.7.3
[4.7.2]: https://https://github.com/internetguru/laravel-common/compare/v4.7.1...v4.7.2
[4.7.1]: https://https://github.com/internetguru/laravel-common/compare/v4.7.0...v4.7.1
[4.7.0]: https://https://github.com/internetguru/laravel-common/compare/v4.6.4...v4.7.0
[4.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.6.4
[4.6.4]: https://https://github.com/internetguru/laravel-common/compare/v4.6.3...v4.6.4
[4.6.3]: https://https://github.com/internetguru/laravel-common/compare/v4.6.2...v4.6.3
[4.6.2]: https://https://github.com/internetguru/laravel-common/compare/v4.6.1...v4.6.2
[4.6.1]: https://https://github.com/internetguru/laravel-common/compare/v4.6.0...v4.6.1
[4.6.0]: https://https://github.com/internetguru/laravel-common/compare/v4.5.2...v4.6.0
[4.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.5.2
[4.5.2]: https://https://github.com/internetguru/laravel-common/compare/v4.5.1...v4.5.2
[4.5.1]: https://https://github.com/internetguru/laravel-common/compare/v4.5.0...v4.5.1
[4.5.0]: https://https://github.com/internetguru/laravel-common/compare/v4.4.9...v4.5.0
[4.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.4.9
[4.4.9]: https://https://github.com/internetguru/laravel-common/compare/v4.4.8...v4.4.9
[4.4.8]: https://https://github.com/internetguru/laravel-common/compare/v4.4.7...v4.4.8
[4.4.7]: https://https://github.com/internetguru/laravel-common/compare/v4.4.6...v4.4.7
[4.4.6]: https://https://github.com/internetguru/laravel-common/compare/v4.4.5...v4.4.6
[4.4.5]: https://https://github.com/internetguru/laravel-common/compare/v4.4.4...v4.4.5
[4.4.4]: https://https://github.com/internetguru/laravel-common/compare/v4.4.3...v4.4.4
[4.4.3]: https://https://github.com/internetguru/laravel-common/compare/v4.4.2...v4.4.3
[4.4.2]: https://https://github.com/internetguru/laravel-common/compare/v4.4.1...v4.4.2
[4.4.1]: https://https://github.com/internetguru/laravel-common/compare/v4.4.0...v4.4.1
[4.4.0]: https://https://github.com/internetguru/laravel-common/compare/v4.3.0...v4.4.0
[4.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.3.0
[4.3.0]: https://https://github.com/internetguru/laravel-common/compare/v4.2.8...v4.3.0
[4.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.2.8
[4.2.8]: https://https://github.com/internetguru/laravel-common/compare/v4.2.7...v4.2.8
[4.2.7]: https://https://github.com/internetguru/laravel-common/compare/v4.2.6...v4.2.7
[4.2.6]: https://https://github.com/internetguru/laravel-common/compare/v4.2.5...v4.2.6
[4.2.5]: https://https://github.com/internetguru/laravel-common/compare/v4.2.4...v4.2.5
[4.2.4]: https://https://github.com/internetguru/laravel-common/compare/v4.2.3...v4.2.4
[4.2.3]: https://https://github.com/internetguru/laravel-common/compare/v4.2.2...v4.2.3
[4.2.2]: https://https://github.com/internetguru/laravel-common/compare/v4.2.1...v4.2.2
[4.2.1]: https://https://github.com/internetguru/laravel-common/compare/v4.2.0...v4.2.1
[4.2.0]: https://https://github.com/internetguru/laravel-common/compare/v4.1.1...v4.2.0
[4.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.1.1
[4.1.1]: https://https://github.com/internetguru/laravel-common/compare/v4.1.0...v4.1.1
[4.1.0]: https://https://github.com/internetguru/laravel-common/compare/v4.0.0...v4.1.0
[4.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v4.0.0
[4.0.0]: https://https://github.com/internetguru/laravel-common/compare/v3.0.0...v4.0.0
[4.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v3.0.0
[3.0.0]: https://https://github.com/internetguru/laravel-common/compare/v2.17.2...v3.0.0
[3.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.17.2
[2.17.2]: https://https://github.com/internetguru/laravel-common/compare/v2.17.1...v2.17.2
[2.17.1]: https://https://github.com/internetguru/laravel-common/compare/v2.17.0...v2.17.1
[2.17.0]: https://https://github.com/internetguru/laravel-common/compare/v2.16.7...v2.17.0
[2.17.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.16.7
[2.16.7]: https://https://github.com/internetguru/laravel-common/compare/v2.16.6...v2.16.7
[2.16.6]: https://https://github.com/internetguru/laravel-common/compare/v2.16.5...v2.16.6
[2.16.5]: https://https://github.com/internetguru/laravel-common/compare/v2.16.4...v2.16.5
[2.16.4]: https://https://github.com/internetguru/laravel-common/compare/v2.16.3...v2.16.4
[2.16.3]: https://https://github.com/internetguru/laravel-common/compare/v2.16.2...v2.16.3
[2.16.2]: https://https://github.com/internetguru/laravel-common/compare/v2.16.1...v2.16.2
[2.16.1]: https://https://github.com/internetguru/laravel-common/compare/v2.16.0...v2.16.1
[2.16.0]: https://https://github.com/internetguru/laravel-common/compare/v2.15.3...v2.16.0
[2.16.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.15.3
[2.15.3]: https://https://github.com/internetguru/laravel-common/compare/v2.15.2...v2.15.3
[2.15.2]: https://https://github.com/internetguru/laravel-common/compare/v2.15.1...v2.15.2
[2.15.1]: https://https://github.com/internetguru/laravel-common/compare/v2.15.0...v2.15.1
[2.15.0]: https://https://github.com/internetguru/laravel-common/compare/v2.14.2...v2.15.0
[2.15.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.14.2
[2.14.2]: https://https://github.com/internetguru/laravel-common/compare/v2.14.1...v2.14.2
[2.14.1]: https://https://github.com/internetguru/laravel-common/compare/v2.14.0...v2.14.1
[2.14.0]: https://https://github.com/internetguru/laravel-common/compare/v2.13.0...v2.14.0
[2.14.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.13.0
[2.13.0]: https://https://github.com/internetguru/laravel-common/compare/v2.12.6...v2.13.0
[2.13.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.12.6
[2.12.6]: https://https://github.com/internetguru/laravel-common/compare/v2.12.5...v2.12.6
[2.12.5]: https://https://github.com/internetguru/laravel-common/compare/v2.12.4...v2.12.5
[2.12.4]: https://https://github.com/internetguru/laravel-common/compare/v2.12.3...v2.12.4
[2.12.3]: https://https://github.com/internetguru/laravel-common/compare/v2.12.2...v2.12.3
[2.12.2]: https://https://github.com/internetguru/laravel-common/compare/v2.12.1...v2.12.2
[2.12.1]: https://https://github.com/internetguru/laravel-common/compare/v2.12.0...v2.12.1
[2.12.0]: https://https://github.com/internetguru/laravel-common/compare/v2.11.0...v2.12.0
[2.12.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.11.0
[2.11.0]: https://https://github.com/internetguru/laravel-common/compare/v2.10.2...v2.11.0
[2.11.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.10.2
[2.10.2]: https://https://github.com/internetguru/laravel-common/compare/v2.10.1...v2.10.2
[2.10.1]: https://https://github.com/internetguru/laravel-common/compare/v2.10.0...v2.10.1
[2.10.0]: https://https://github.com/internetguru/laravel-common/compare/v2.9.0...v2.10.0
[2.10.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.9.0
[2.9.0]: https://https://github.com/internetguru/laravel-common/compare/v2.8.8...v2.9.0
[2.9.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.8.8
[2.8.8]: https://https://github.com/internetguru/laravel-common/compare/v2.8.7...v2.8.8
[2.8.7]: https://https://github.com/internetguru/laravel-common/compare/v2.8.6...v2.8.7
[2.8.6]: https://https://github.com/internetguru/laravel-common/compare/v2.8.5...v2.8.6
[2.8.5]: https://https://github.com/internetguru/laravel-common/compare/v2.8.4...v2.8.5
[2.8.4]: https://https://github.com/internetguru/laravel-common/compare/v2.8.3...v2.8.4
[2.8.3]: https://https://github.com/internetguru/laravel-common/compare/v2.8.2...v2.8.3
[2.8.2]: https://https://github.com/internetguru/laravel-common/compare/v2.8.1...v2.8.2
[2.8.1]: https://https://github.com/internetguru/laravel-common/compare/v2.8.0...v2.8.1
[2.8.0]: https://https://github.com/internetguru/laravel-common/compare/v2.7.1...v2.8.0
[2.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.7.1
[2.7.1]: https://https://github.com/internetguru/laravel-common/compare/v2.7.0...v2.7.1
[2.7.0]: https://https://github.com/internetguru/laravel-common/compare/v2.6.2...v2.7.0
[2.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.6.2
[2.6.2]: https://https://github.com/internetguru/laravel-common/compare/v2.6.1...v2.6.2
[2.6.1]: https://https://github.com/internetguru/laravel-common/compare/v2.6.0...v2.6.1
[2.6.0]: https://https://github.com/internetguru/laravel-common/compare/v2.5.1...v2.6.0
[2.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.5.1
[2.5.1]: https://https://github.com/internetguru/laravel-common/compare/v2.5.0...v2.5.1
[2.5.0]: https://https://github.com/internetguru/laravel-common/compare/v2.4.2...v2.5.0
[2.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.4.2
[2.4.2]: https://https://github.com/internetguru/laravel-common/compare/v2.4.1...v2.4.2
[2.4.1]: https://https://github.com/internetguru/laravel-common/compare/v2.4.0...v2.4.1
[2.4.0]: https://https://github.com/internetguru/laravel-common/compare/v2.3.2...v2.4.0
[2.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.3.2
[2.3.2]: https://https://github.com/internetguru/laravel-common/compare/v2.3.1...v2.3.2
[2.3.1]: https://https://github.com/internetguru/laravel-common/compare/v2.3.0...v2.3.1
[2.3.0]: https://https://github.com/internetguru/laravel-common/compare/v2.2.3...v2.3.0
[2.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.2.3
[2.2.3]: https://https://github.com/internetguru/laravel-common/compare/v2.2.2...v2.2.3
[2.2.2]: https://https://github.com/internetguru/laravel-common/compare/v2.2.1...v2.2.2
[2.2.1]: https://https://github.com/internetguru/laravel-common/compare/v2.2.0...v2.2.1
[2.2.0]: https://https://github.com/internetguru/laravel-common/compare/v2.1.1...v2.2.0
[2.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.1.1
[2.1.1]: https://https://github.com/internetguru/laravel-common/compare/v2.1.0...v2.1.1
[2.1.0]: https://https://github.com/internetguru/laravel-common/compare/v2.0.5...v2.1.0
[2.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v2.0.5
[2.0.5]: https://https://github.com/internetguru/laravel-common/compare/v2.0.4...v2.0.5
[2.0.4]: https://https://github.com/internetguru/laravel-common/compare/v2.0.3...v2.0.4
[2.0.3]: https://https://github.com/internetguru/laravel-common/compare/v2.0.2...v2.0.3
[2.0.2]: https://https://github.com/internetguru/laravel-common/compare/v2.0.1...v2.0.2
[2.0.1]: https://https://github.com/internetguru/laravel-common/compare/v2.0.0...v2.0.1
[2.0.0]: https://https://github.com/internetguru/laravel-common/compare/v1.0.4...v2.0.0
[2.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v1.0.4
[1.0.4]: https://https://github.com/internetguru/laravel-common/compare/v1.0.3...v1.0.4
[1.0.3]: https://https://github.com/internetguru/laravel-common/compare/v1.0.2...v1.0.3
[1.0.2]: https://https://github.com/internetguru/laravel-common/compare/v1.0.1...v1.0.2
[1.0.1]: https://https://github.com/internetguru/laravel-common/compare/v1.0.0...v1.0.1
[1.0.0]: https://https://github.com/internetguru/laravel-common/compare/v0.14.3...v1.0.0
[1.0.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.14.3
[0.14.3]: https://https://github.com/internetguru/laravel-common/compare/v0.14.2...v0.14.3
[0.14.2]: https://https://github.com/internetguru/laravel-common/compare/v0.14.1...v0.14.2
[0.14.1]: https://https://github.com/internetguru/laravel-common/compare/v0.14.0...v0.14.1
[0.14.0]: https://https://github.com/internetguru/laravel-common/compare/v0.13.2...v0.14.0
[0.14.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.13.2
[0.13.2]: https://https://github.com/internetguru/laravel-common/compare/v0.13.1...v0.13.2
[0.13.1]: https://https://github.com/internetguru/laravel-common/compare/v0.13.0...v0.13.1
[0.13.0]: https://https://github.com/internetguru/laravel-common/compare/v0.12.1...v0.13.0
[0.13.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.12.1
[0.12.1]: https://https://github.com/internetguru/laravel-common/compare/v0.12.0...v0.12.1
[0.12.0]: https://https://github.com/internetguru/laravel-common/compare/v0.11.2...v0.12.0
[0.12.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.11.2
[0.11.2]: https://https://github.com/internetguru/laravel-common/compare/v0.11.1...v0.11.2
[0.11.1]: https://https://github.com/internetguru/laravel-common/compare/v0.11.0...v0.11.1
[0.11.0]: https://https://github.com/internetguru/laravel-common/compare/v0.10.2...v0.11.0
[0.11.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.10.2
[0.10.2]: https://https://github.com/internetguru/laravel-common/compare/v0.10.1...v0.10.2
[0.10.1]: https://https://github.com/internetguru/laravel-common/compare/v0.10.0...v0.10.1
[0.10.0]: https://https://github.com/internetguru/laravel-common/compare/v0.9.0...v0.10.0
[0.10.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.9.0
[0.9.0]: https://https://github.com/internetguru/laravel-common/compare/v0.8.2...v0.9.0
[0.9.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.8.2
[0.8.2]: https://https://github.com/internetguru/laravel-common/compare/v0.8.1...v0.8.2
[0.8.1]: https://https://github.com/internetguru/laravel-common/compare/v0.8.0...v0.8.1
[0.8.0]: https://https://github.com/internetguru/laravel-common/compare/v0.7.11...v0.8.0
[0.8.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.7.11
[0.7.11]: https://https://github.com/internetguru/laravel-common/compare/v0.7.10...v0.7.11
[0.7.10]: https://https://github.com/internetguru/laravel-common/compare/v0.7.9...v0.7.10
[0.7.9]: https://https://github.com/internetguru/laravel-common/compare/v0.7.8...v0.7.9
[0.7.8]: https://https://github.com/internetguru/laravel-common/compare/v0.7.7...v0.7.8
[0.7.7]: https://https://github.com/internetguru/laravel-common/compare/v0.7.6...v0.7.7
[0.7.6]: https://https://github.com/internetguru/laravel-common/compare/v0.7.5...v0.7.6
[0.7.5]: https://https://github.com/internetguru/laravel-common/compare/v0.7.4...v0.7.5
[0.7.4]: https://https://github.com/internetguru/laravel-common/compare/v0.7.3...v0.7.4
[0.7.3]: https://https://github.com/internetguru/laravel-common/compare/v0.7.2...v0.7.3
[0.7.2]: https://https://github.com/internetguru/laravel-common/compare/v0.7.1...v0.7.2
[0.7.1]: https://https://github.com/internetguru/laravel-common/compare/v0.7.0...v0.7.1
[0.7.0]: https://https://github.com/internetguru/laravel-common/compare/v0.6.3...v0.7.0
[0.7.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.6.3
[0.6.3]: https://https://github.com/internetguru/laravel-common/compare/v0.6.2...v0.6.3
[0.6.2]: https://https://github.com/internetguru/laravel-common/compare/v0.6.1...v0.6.2
[0.6.1]: https://https://github.com/internetguru/laravel-common/compare/v0.6.0...v0.6.1
[0.6.0]: https://https://github.com/internetguru/laravel-common/compare/v0.5.4...v0.6.0
[0.6.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.5.4
[0.5.4]: https://https://github.com/internetguru/laravel-common/compare/v0.5.3...v0.5.4
[0.5.3]: https://https://github.com/internetguru/laravel-common/compare/v0.5.2...v0.5.3
[0.5.2]: https://https://github.com/internetguru/laravel-common/compare/v0.5.1...v0.5.2
[0.5.1]: https://https://github.com/internetguru/laravel-common/compare/v0.5.0...v0.5.1
[0.5.0]: https://https://github.com/internetguru/laravel-common/compare/v0.4.7...v0.5.0
[0.5.0-rc.2]: https://github.com/internetguru/laravel-common/releases/tag/v0.4.7
[0.5.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.4.2
[0.4.7]: https://https://github.com/internetguru/laravel-common/compare/v0.4.6...v0.4.7
[0.4.6]: https://https://github.com/internetguru/laravel-common/compare/v0.4.5...v0.4.6
[0.4.5]: https://https://github.com/internetguru/laravel-common/compare/v0.4.4...v0.4.5
[0.4.4]: https://https://github.com/internetguru/laravel-common/compare/v0.4.3...v0.4.4
[0.4.3]: https://https://github.com/internetguru/laravel-common/compare/v0.4.2...v0.4.3
[0.4.2]: https://https://github.com/internetguru/laravel-common/compare/v0.4.1...v0.4.2
[0.4.1]: https://https://github.com/internetguru/laravel-common/compare/v0.4.0...v0.4.1
[0.4.0]: https://https://github.com/internetguru/laravel-common/compare/v0.3.1...v0.4.0
[0.4.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.3.1
[0.3.1]: https://https://github.com/internetguru/laravel-common/compare/v0.3.0...v0.3.1
[0.3.0]: https://https://github.com/internetguru/laravel-common/compare/v0.2.0...v0.3.0
[0.3.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.2.0
[0.2.0]: https://https://github.com/internetguru/laravel-common/compare/v0.1.0...v0.2.0
[0.2.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.1.0
[0.1.0]: https://https://github.com/internetguru/laravel-common/compare/v0.0.0...v0.1.0
[0.1.0-rc.1]: https://github.com/internetguru/laravel-common/releases/tag/v0.0.0
[0.0.0]: git log v0.0.0
