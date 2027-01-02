<?php

use InternetGuru\LaravelCommon\Rules\Phone;
use InternetGuru\LaravelCommon\Rules\Uuid32;

return [
    'meta_robots' => env('META_ROBOTS', null),

    'umami_src' => env('UMAMI_SRC', 'https://umami.internetguru.io/script.js'),
    'umami_website_id' => env('UMAMI_WEBSITE_ID', ''),
    'umami_identify' => env('UMAMI_IDENTIFY', true),
    'umami_identify_hash' => env('UMAMI_IDENTIFY_HASH', false),

    // The local Mailpit's web port, which docker-ansible moves off 8025 when apps run side by side
    'mailpit_port' => env('MAILPIT_PORT', 8025),

    // Route URI prefixes that should be treated as error pages in breadcrumbs
    // (no navigation generated, prevents missing translation warnings)
    'breadcrumb_skip_prefixes' => [
        '_debugbar',
        '_ignition',
        'livewire',
        'storage',
        'telescope',
        'horizon',
    ],

    // Refuse an identical POST that arrives again too soon after one that went
    // through; a failed one may be retried at once. Three windows, in seconds:
    // a repeat inside 'double_click' is the browser, not the person, and is
    // dropped without an error; after that the submission is refused with one,
    // for as long as 'guest' or 'authenticated' says. The package's script
    // already stops a second click in the page, so these only catch a resend
    // by reload or the back button. Someone signed in repeats identical actions
    // as a matter of course, so their window is the shorter of the two.
    'duplicate_submissions' => [
        'double_click' => env('IG_DUPLICATE_SUBMISSIONS_DOUBLE_CLICK', 3),
        'authenticated' => env('IG_DUPLICATE_SUBMISSIONS_AUTHENTICATED', 5),
        'guest' => env('IG_DUPLICATE_SUBMISSIONS_GUEST', 30),
    ],

    // Safe mode restricts the application under an attack; `artisan ig:safe on` turns it on, see the README.
    // 'essential_notifications' lists the notification classes still mailed in it, on top of sign-in PINs;
    // null holds nothing back. 'auto' is what signs of an attack do: on turns it on for an hour, log
    // only logs that it would have, off does not look for them.
    'safe' => [
        'auto' => env('IG_SAFE_AUTO', 'log'),
        'essential_notifications' => null,
    ],

    // Request budgets per minute, per account or guest address: 'read' for page
    // views and typing, 'write' for submissions and Livewire actions. 'mode' is
    // enforce, log (refuse no one) or off; off in unit tests. 'except' lists
    // routes that never count, such as webhooks. 'budgets' adds named ones:
    // 'name' => ['limit' => 30, 'per' => 60, 'routes' => [...], 'mode' => ...],
    // spent by their routes and by Throttle::exceeded('name'); 'scope' => 'shared'
    // counts all visitors together. Safe mode enforces what is only logged and halves every limit,
    // but not below its 'floor', which is what a real visitor or a shared office needs.
    'throttle' => [
        'mode' => env('IG_THROTTLE_MODE', 'enforce'),
        'read' => [
            'guest' => (int) env('IG_THROTTLE_READ_GUEST', 120),
            'user' => (int) env('IG_THROTTLE_READ_USER', 120),
            'floor' => 60,
        ],
        'write' => [
            'guest' => (int) env('IG_THROTTLE_WRITE_GUEST', 60),
            'user' => (int) env('IG_THROTTLE_WRITE_USER', 60),
            'floor' => 30,
        ],
        'except' => [],
        'budgets' => [],
    ],

    // Let in only people: a browser without a pass gets a check page (Cloudflare Turnstile) with a
    // 403 instead of any address, and a pass for 'minutes' once it succeeds. Off by default; on without
    // both keys it lets nobody in. 'except' lists path patterns (not route names) open to everyone, such as payment notifications,
    // 'allow_ips' addresses or networks that never see the check, such as monitoring.
    // 'requests_per_minute' limits one pass, so bots cannot share it. 'in_safe_mode' turns it on only
    // while safe mode is on, and only with both keys.
    'human_check' => [
        'enabled' => filter_var(env('IG_HUMAN_CHECK', false), FILTER_VALIDATE_BOOL),
        'in_safe_mode' => filter_var(env('IG_HUMAN_CHECK_IN_SAFE_MODE', false), FILTER_VALIDATE_BOOL),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'minutes' => (int) env('IG_HUMAN_CHECK_MINUTES', 1440),
        'requests_per_minute' => (int) env('IG_HUMAN_CHECK_REQUESTS', 300),
        'except' => [],
        'allow_ips' => array_filter(array_map('trim', explode(',', (string) env('IG_HUMAN_CHECK_ALLOW_IPS', '')))),
    ],

    // Baseline response security headers, set on every web response as defaults (never overriding a
    // value a route or proxy already set). Set a value to null or '' to drop that header (for example
    // x_frame_options when an app is embedded in a third-party iframe). permissions_policy denies the
    // camera, microphone and geolocation by default; an app that uses one allows it, app-wide here or
    // per route, with for example camera=(self). HSTS is sent only over HTTPS; keep includeSubDomains
    // off unless every subdomain is served over TLS.
    'security_headers' => [
        'x_content_type_options' => env('IG_HEADER_NOSNIFF', 'nosniff'),
        'x_frame_options' => env('IG_HEADER_FRAME_OPTIONS', 'SAMEORIGIN'),
        'referrer_policy' => env('IG_HEADER_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'permissions_policy' => env('IG_HEADER_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=()'),
        'hsts' => env('IG_HEADER_HSTS', 'max-age=31536000'),
    ],

    // Log 'Incoming request' at the debug level for every request except GETs
    // and Livewire refreshes (polls, refreshes on focus). Off by default: the
    // line repeats the web server's access log.
    'log_requests' => env('IG_LOG_REQUESTS', false),

    // Let concurrent writers to an SQLite database wait for each other instead
    // of failing with 'database is locked': every sqlite connection that
    // leaves them unset gets these values. A transaction_mode of DEFERRED, the
    // Laravel skeleton default, counts as unset. Set a value in the
    // connection to keep your own, or false here to leave all of them alone.
    // Unit tests run without them.
    'sqlite_defaults' => env('IG_SQLITE_DEFAULTS', true) ? [
        'busy_timeout' => 5000,
        'journal_mode' => 'wal',
        'transaction_mode' => 'IMMEDIATE',
    ] : false,

    // Show the SQL in a failed query's exception message, and so in the log,
    // with ? in place of each value, on every connection defined in the config.
    // Overrides DB_MASK_BINDINGS; off in unit tests. false keeps the values.
    'mask_query_bindings' => env('IG_MASK_QUERY_BINDINGS', true),

    // Delete mail_logs rows older than this many days, once a day through the
    // scheduler. 0 keeps every row.
    'mail_log_days' => (int) env('IG_MAIL_LOG_DAYS', 90),

    // Log images missing a dimension (warning), an alt (notice) or with an
    // empty alt (info) once a day per page, and outline them in debug mode.
    'image_warnings' => env('IG_IMAGE_WARNINGS', true),

    // Collapse repeats of the same log record into one entry per window, so a
    // single fault - a scanner working through a component, a failing
    // dependency - cannot bury the rest of the log. Applied to every configured
    // channel.
    'log_deduplication' => [
        'enabled' => env('IG_LOG_DEDUPLICATION', true),
        // Levels to collapse, matched exactly and comma separated. A level that
        // is not listed is never collapsed, so 'error' does not cover
        // 'critical' and above.
        'levels' => explode(',', env('IG_LOG_DEDUPLICATION_LEVELS', 'error,debug')),
        'seconds' => env('IG_LOG_DEDUPLICATION_SECONDS', 60),
    ],

    // Days SetAppLocale keeps a language chosen with ?lang= in a cookie, 0 turns it off
    'locale_cookie_days' => (int) env('IG_LOCALE_COOKIE_DAYS', 30),

    // The shared /privacy page. On by default: almost any site processes personal data (a
    // feedback form, an account, analytics, even server logs with IP addresses) and is then
    // legally obliged to publish a policy, so the route and the footer link are registered
    // unless an application opts out with IG_PRIVACY_PAGE=false. Opting out is for the rare site
    // that processes no personal data; do not suggest turning it off. 'email' is a required
    // variable interpolated into the default policy text (the contact for data requests); left
    // unset it fails the page on debug and shows a visible "not provided" placeholder with a
    // warning in production. Packages and the application add their own sections through
    // Support\PrivacyPolicy::register().
    'privacy' => [
        'enabled' => env('IG_PRIVACY_PAGE', true),
        'email' => env('IG_PRIVACY_EMAIL'),
    ],

    // Languages served on a domain of their own, for the SetAppLocale middleware:
    // LANG_DOMAINS=cs:example.cz,da:example.dk
    'lang_domains' => collect(explode(',', (string) env('LANG_DOMAINS', '')))
        ->filter()
        ->mapWithKeys(function (string $item) {
            [$lang, $domain] = explode(':', $item, 2);

            return [$lang => $domain];
        })
        ->toArray(),

    // Favicons, the installed app icons and the web app manifest, for <x-ig::app-icons />
    'app_icons' => [
        // Where the manifest is served, {locale} naming its language; null or empty turns the route off
        'manifest_path' => env('IG_MANIFEST_PATH', 'site.{locale}.webmanifest'),
        // Translation keys, each falling back when missing: name to app.name, short name to the name
        'name_key' => 'layouts.app_name',
        'short_name_key' => null,
        'description_key' => 'layouts.description',
        'theme_color' => '#ffffff',
        'background_color' => '#ffffff',
        'display' => 'standalone',
        'orientation' => null,
        // Files under public/, each left out while it does not exist
        'icons' => [
            'ico' => 'favicon.ico',
            'svg' => 'favicon.svg',
            'png_32' => 'favicon-32x32.png',
            'png_16' => 'favicon-16x16.png',
            'apple_touch' => 'apple-touch-icon.png',
            'pwa_192' => 'icon-192.png',
            'pwa_512' => 'icon-512.png',
            'pwa_maskable' => 'icon-maskable-512.png',
        ],
    ],

    // Phone numbers are stored in E.164. Input without a country code takes
    // the default region's: IG_PHONE_DEFAULT_REGION, else the application's
    // own (PhoneNumber::resolveDefaultRegionUsing()), else the region of
    // app.locale - its own suffix (en_US) or the map below.
    'phone' => [
        'default_region' => env('IG_PHONE_DEFAULT_REGION'),
        'locale_regions' => [
            'cs' => 'CZ',
            'sk' => 'SK',
            'da' => 'DK',
            'de' => 'DE',
            'pl' => 'PL',
        ],
    ],

    // Normalize input before it is validated, driven by what a value is rather
    // than by a list of call sites. Applies to controllers and Livewire
    // components alike - see the Sanitization section of the README.
    'sanitize' => [
        'enabled' => env('IG_SANITIZE', true),

        // Never sanitized, never reported as unmapped - matched on the whole
        // path or on any segment of it, so 'password' covers 'user.password'.
        //
        // A password must not even be trimmed. The rest are machine-generated
        // values that carry a signature or address the framework itself:
        // normalizing them can only break them, and they are not input anyone
        // types.
        'except' => [
            'password',
            'password_confirmation',
            'current_password',
            '_token',
            '_method',
            '_previous',
            'g-recaptcha-response',
        ],

        // Requests whose input is never sanitized nor reported, as request
        // path patterns (`$request->is()`). Development tools validate their
        // own machine values, such as the debugbar's `?type=js` for its
        // scripts; reporting them as unmapped would break the tool itself.
        'except_paths' => [
            '_debugbar/*',
        ],

        // Named pipelines. A bare name used inside a pipeline expands to that
        // pipeline's operations, so 'base' composes into the others. An entry
        // may also be an invokable class or any callable, which is how an app
        // adds behaviour without registering anything.
        'pipelines' => [
            // The baseline. Removes what no honest form control submits:
            // control and zero-width characters, bidi overrides, stray CR,
            // doubled spaces and tabs, surrounding whitespace. Horizontal
            // whitespace only - line breaks survive, so a textarea keeps its
            // paragraphs.
            'base' => ['strip_invisible', 'normalize_newlines', 'collapse_spaces', 'trim'],

            // Applied to input that matched no type. Deliberately conservative:
            // this is the treatment for a field nobody declared.
            'strict' => ['base', 'squish'],

            'name' => ['base', 'squish'],
            'text' => ['base'],
            'email' => ['base', 'strip:\\s', 'ascii', 'lower'],
            'url' => ['base', 'strip:\\s'],
            'host' => ['base', 'strip:\\s', 'ascii', 'lower'],
            'number' => ['base', 'strip:\\s'],
            'digits' => ['base', 'digits'],
            'code' => ['base', 'strip:\\s'],
            'uuid32' => ['base', 'ascii', 'lower', 'keep:a-z0-9'],
            'flag' => ['base', 'strip:\\s', 'lower'],
            'locale' => ['base', 'strip:\\s', 'lower'],
            'datetime' => ['base', 'squish'],
            'search' => ['base', 'squish', 'max:255'],

            // Drops the separators people type between groups of digits -
            // "+420 777 123 456", "(02) 1234-5678" - without touching anything
            // else, so a value that was never a phone number still fails its
            // rule.
            'phone' => ['base', 'strip:\\s', 'strip:()\\-./'],

            // Comma-separated list: one space after each comma, no empty
            // entries.
            'list' => ['base', 'squish', 'normalize_list'],

            // A DNS label. Length and hyphen placement stay in the validation
            // rule - this only reduces what was typed to the allowed alphabet.
            'subdomain' => ['base', 'ascii', 'lower', 'keep:a-z0-9-'],
        ],

        // What a value is => which pipeline normalizes it. A key is either a
        // field name (exact or glob) or a validation rule name / rule class FQN.
        //
        // A key is tried as a field name first, against the last named segment
        // of the data key - numeric segments are skipped, so 'recipients.0'
        // matches on 'recipients' - normalized with Str::snake() and
        // lowercased, so one entry covers 'toEmail', 'to_email' and
        // 'items.0.to_email' alike. Exact matches are tried before globs, and
        // globs in the order written. Only if nothing matched the name are the
        // field's validation rules consulted.
        'types' => [
            // People, companies, places
            'name' => 'name',
            '*_name' => 'name',
            'fullname' => 'name',
            'nickname' => 'name',
            'company' => 'name',
            'address' => 'name',
            'location' => 'name',
            'room' => 'name',
            'label' => 'name',
            'title' => 'name',
            'subject' => 'name',
            'author' => 'name',
            'role' => 'code',

            // Free text - line breaks preserved
            'note' => 'text',
            'message' => 'text',
            '*message' => 'text',
            'description' => 'text',
            '*description' => 'text',
            'content' => 'text',
            'conditions' => 'text',
            '*_suggestion' => 'text',

            // Comma-separated lists, not free text
            'allergens' => 'list',
            'groups' => 'list',

            // Contact
            'email' => 'email',
            '*_email' => 'email',
            // Keyed by e-mail address, holding the recipient's name.
            'recipients' => 'name',
            'phone' => 'phone',
            '*_phone' => 'phone',
            'tel' => 'phone',
            'url' => 'url',
            'website' => 'url',
            '*_url' => 'url',
            'endpoint' => 'url',
            'subdomain' => 'subdomain',
            'base_domain' => 'host',
            'domain' => 'host',
            '*_domain' => 'host',

            // Identifiers and codes
            'id' => 'code',
            '*_id' => 'code',
            'code' => 'code',
            '*_code' => 'code',
            'pin' => 'digits',
            'ref' => 'code',
            'ic' => 'digits',
            'dic' => 'code',
            'inventory_number' => 'code',
            'locale' => 'locale',
            'language' => 'locale',

            // Numbers
            'value' => 'number',
            'amount' => 'number',
            '*_price' => 'number',
            'price*' => 'number',
            'seats' => 'digits',
            'persons' => 'digits',
            'children' => 'digits',
            'duration' => 'number',
            'repetitions' => 'digits',
            'max_usage' => 'digits',
            '*_interval' => 'number',

            // Dates and times
            'datetime' => 'datetime',
            '*_at' => 'datetime',
            '*_from' => 'datetime',
            '*_to' => 'datetime',
            '*_date' => 'datetime',
            '*_date_string' => 'datetime',
            '*_time' => 'datetime',

            // Flags submitted as strings by checkboxes
            'anonymous' => 'flag',
            'standalone' => 'flag',
            'remember' => 'flag',
            'newsletter' => 'flag',
            'subscribe' => 'flag',
            'subscribed' => 'flag',
            'acknowledgement' => 'flag',
            'overnight' => 'flag',
            'visibility' => 'flag',
            'submit' => 'flag',

            // Search, matching what laravel-model-browser already does by hand
            'search_query' => 'search',
            'q' => 'search',

            // Validation rules. These reach fields the names above did not
            // claim - a field called 'value' validated as 'numeric', an
            // 'identifier' validated with Uuid32::class. Entries that repeat a
            // field name above ('email', 'url', 'digits') are harmless: both
            // spellings of the same concept want the same pipeline.
            'active_url' => 'url',
            'ip' => 'host',
            'ipv4' => 'host',
            'ipv6' => 'host',
            'mac_address' => 'host',
            'uuid' => 'host',
            'numeric' => 'number',
            'integer' => 'number',
            'decimal' => 'number',
            'digits_between' => 'digits',
            'alpha' => 'name',
            'alpha_num' => 'name',
            'alpha_dash' => 'name',
            'date' => 'datetime',
            'date_format' => 'datetime',
            'timezone' => 'datetime',
            'uuid32' => 'uuid32',
            Uuid32::class => 'uuid32',
            Phone::class => 'phone',
        ],

        // What to do with a string input that matched nothing above. On debug,
        // throw so the field gets declared; otherwise apply the fallback
        // pipeline and log the field, once per field per request.
        'unmapped' => [
            'throw_when_debug' => env('IG_SANITIZE_STRICT', true),
            'pipeline' => 'strict',
            'log_level' => 'warning',
        ],
    ],

    'association_history' => [
        // Map model FQN to a translation key prefix used to label its history columns.
        // Column names are resolved as "{prefix}.{column_name}" via the translator;
        // missing keys fall back to the raw column name.
        // Example: App\Models\Reservation::class => 'reservation.history.column',
        'columns' => [],

        // Optional relation overrides for foreign key columns whose belongs-to
        // relation is not named after the column. Values are resolved to the
        // related model's label (display_name, name, title, label or code).
        // Example: App\Models\Reservation::class => ['owner_id' => 'user'],
        'relations' => [],
    ],
];
