<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Development Quick Login (Local Environment Only)
    |--------------------------------------------------------------------------
    | Disabled by default. Must never be enabled in staging or production.
    */
    'dev_quick_login_enabled' => (bool) env('FINEX_DEV_QUICK_LOGIN', false),
    // Exact name/path of a disposable, isolated database permitted for synthetic demo generation.
    'demo_database' => env('FINEX_DEMO_DATABASE'),
];
