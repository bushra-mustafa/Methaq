<?php

declare(strict_types=1);

return [
    /* The parent domain used for guest invitations, e.g. sana-ali.methaq.link. */
    'invitation_domain' => env('METHAQ_INVITATION_DOMAIN', 'methaq.test'),

    /*
     * A guest link stays open through the event day and this many following days,
     * counted in the invitation timezone, then closes at midnight (0–7, default 2).
     */
    'invitation_grace_days' => (int) env('METHAQ_INVITATION_GRACE_DAYS', 2),

    /**
     * Abuse limits per account. They stop one account from filling the database or the review queue.
     * max_event_years_ahead bounds the event date (a far-future date also breaks the expiry maths).
     */
    'limits' => [
        'max_open_events' => (int) env('METHAQ_MAX_OPEN_EVENTS', 25),
        'max_pending_receipts' => (int) env('METHAQ_MAX_PENDING_RECEIPTS', 3),
        'max_rsvps_per_event' => (int) env('METHAQ_MAX_RSVPS_PER_EVENT', 2000),
        'max_open_support_threads' => (int) env('METHAQ_MAX_OPEN_SUPPORT_THREADS', 5),
        'max_event_years_ahead' => (int) env('METHAQ_MAX_EVENT_YEARS_AHEAD', 3),
    ],

    /*
     * Where a notice goes when a customer writes to the team. Only the message subject is sent, never its text.
     * Leave it empty to switch the notices off (the customer's automatic acknowledgement stays on).
     */
    'support' => [
        'inbox' => env('METHAQ_SUPPORT_INBOX', ''),
    ],

    'invitation_timezone' => env('METHAQ_INVITATION_TIMEZONE', 'Africa/Tripoli'),

    /*
     * Redirect plain HTTP to HTTPS, generate https URLs and send HSTS. On by default in
     * production; local development stays on http. The reverse proxy must forward the scheme
     * (see TRUSTED_PROXIES in docs/deployment.md).
     */
    /*
     * Optional visit statistics on the public pages only (Plausible, no cookies, no personal data).
     * Off unless ANALYTICS_ENABLED is true in production AND PLAUSIBLE_DOMAIN is set; it also waits for
     * each visitor's consent. Nothing here is ever sent from account, editor, payment or invitation pages.
     */
    'analytics' => [
        'enabled' => (bool) env('ANALYTICS_ENABLED', false) && env('APP_ENV') === 'production',
        'domain' => env('PLAUSIBLE_DOMAIN'),
        'script' => env('PLAUSIBLE_SCRIPT_URL', 'https://plausible.io/js/script.exclusions.js'),
        'exclude' => '/app/*,/admin/*,/login,/register,/forgot-password,/reset-password/*,/two-factor-challenge,/user/*,/email/*,/start/*',
    ],

    /*
     * Cloudflare Turnstile (a CAPTCHA without puzzles) on sign-up and password-reset requests.
     * It switches on only when both keys are set; without them the honeypot and rate limits remain.
     */
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],

    /* Extra host names the app may answer to (comma list), for example a staging domain. Read here so config:cache keeps it. */
    'trusted_hosts' => env('METHAQ_TRUSTED_HOSTS', ''),

    /* Addresses of the reverse proxy / Cloudflare whose forwarded scheme and host are trusted: comma list or *. */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'force_https' => (bool) env('METHAQ_FORCE_HTTPS', env('APP_ENV') === 'production'),

    /* Adds a Server-Timing header (app and database time) to web responses. For temporary measurements only; keep it off in normal operation. */
    'server_timing' => [
        'enabled' => (bool) env('METHAQ_SERVER_TIMING', false),
    ],

    /*
     * Manual bank transfer (first release). Prices are stored in LYD minor units
     * (1 LYD = 1000 dirhams). The receiving account is shown to the customer on the
     * payment page and lives in .env only; uploads stay closed until it is set.
     */
    'payment' => [
        'currency' => 'LYD',
        /* Price of starting a design from a blank card, in LYD minor units (50000 = 50 د.ل). An administrator can change it; 0 closes the blank card. */
        'blank_card_price_minor' => (int) env('METHAQ_BLANK_CARD_PRICE_MINOR', 50_000),
        /* Administrator address that receives a reminder for each receipt waiting past the review window. Unset means no reminders are sent. */
        'review_alert_email' => env('METHAQ_REVIEW_ALERT_EMAIL'),
        'bank_transfer' => [
            'bank_name' => env('METHAQ_BANK_NAME'),
            'account_name' => env('METHAQ_BANK_ACCOUNT_NAME'),
            'account_number' => env('METHAQ_BANK_ACCOUNT_NUMBER'),
            'iban' => env('METHAQ_BANK_IBAN'),
        ],
    ],
];
