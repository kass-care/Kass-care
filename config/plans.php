<?php

/*
|--------------------------------------------------------------------------
| KassCare plans — the ONE place that says what each plan costs and gets.
|--------------------------------------------------------------------------
| Billing, sign-up and the plan rules all read from here.
| Change a price or a limit here and the whole app follows.
|
| facility_limit = how many facilities this account may be linked to.
*/

return [
    'facility' => [
        'name' => 'Facility',
        'price_id' => env('STRIPE_PRICE_FACILITY'),
        'amount' => 79,
        'price_label' => '$79/month',
        'facility_limit' => 1,
        'features' => [
            'Clients and caregivers',
            'Visits and care logs',
            'Facility messaging',
            'Alerts and compliance',
            'Facility dashboard',
        ],
    ],

    'provider_solo' => [
        'name' => 'Provider Solo',
        'price_id' => env('STRIPE_PRICE_PROVIDER_SOLO'),
        'amount' => 99,
        'price_label' => '$99/month',
        'facility_limit' => 1,
        'features' => [
            '1 connected facility',
            'Provider notes and dashboard',
            'Clinical coding assistant',
            'View claims',
            'Messaging with facilities',
        ],
    ],

    'provider_pro' => [
        'name' => 'Provider Pro',
        'price_id' => env('STRIPE_PRICE_PROVIDER_PRO'),
        'amount' => 199,
        'price_label' => '$199/month',
        'facility_limit' => 10,
        'features' => [
            'Everything in Provider Solo',
            'Up to 10 connected facilities',
            'Create and submit claims',
            'Claims intelligence and revenue dashboard',
            'Multi-facility provider workflow',
        ],
    ],
];
