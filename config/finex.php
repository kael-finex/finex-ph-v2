<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Development Quick Login (Local Environment Only)
    |--------------------------------------------------------------------------
    | Disabled by default. Must never be enabled in staging or production.
    */
    'dev_quick_login_enabled' => (bool) env('FINEX_DEV_QUICK_LOGIN', false),
];
