<?php

/*
|--------------------------------------------------------------------------
| KassCare security settings (HIPAA protections)
|--------------------------------------------------------------------------
| Each switch can be changed in .env without touching the code.
*/

return [

    // Log a person out after this many minutes with no activity.
    // The screen is cleared too, so patient details are not left open.
    'idle_minutes' => (int) env('SECURITY_IDLE_MINUTES', 15),

    'two_factor' => [
        // Turn on only after testing that sign-in codes arrive by email.
        // Emergency: set TWO_FACTOR_ENABLED=false and run php artisan optimize:clear
        'enabled' => (bool) env('TWO_FACTOR_ENABLED', false),

        // Who must enter a code after their password.
        'roles' => array_filter(array_map('trim', explode(',', env('TWO_FACTOR_ROLES', 'super_admin,admin,provider')))),

        // Minutes a code stays valid, and wrong tries allowed.
        'code_minutes' => 10,
        'max_attempts' => 5,

        // "Remember this device" lasts this many days.
        'remember_days' => (int) env('TWO_FACTOR_REMEMBER_DAYS', 30),
    ],

    // Record every time someone opens a patient's records.
    'patient_access_log' => (bool) env('PATIENT_ACCESS_LOG', true),
];
