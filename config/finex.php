<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Development Quick Login (Local Environment Only)
    |--------------------------------------------------------------------------
    | Disabled by default. Must never be enabled in staging or production.
    */
    'dev_quick_login_enabled' => (bool) env('FINEX_DEV_QUICK_LOGIN', false),

    // Public HTTPS origin advertised to the Contact Hub Mobile Gateway. Keep
    // this deployment-specific; never hardcode a temporary tunnel hostname.
    'mobile_gateway_base_url' => env('FINEX_MOBILE_GATEWAY_BASE_URL'),

    'security_notifications' => [
        // Failed logins remain audit-only until this many related attempts occur
        // inside the grouping window. The underlying events are never deleted.
        'failed_login_threshold' => (int) env('FINEX_SECURITY_FAILED_LOGIN_THRESHOLD', 5),
        'group_window_seconds' => (int) env('FINEX_SECURITY_NOTIFICATION_GROUP_WINDOW', 900),
    ],
];
