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
        'facility_limit' => 3,
        'features' => [
            'Up to 3 homes',
            'Residents and caregivers, with the caregiver phone app',
            'Visits, shifts, eMAR and care plans',
            'Incidents, compliance and family portal',
            'Timesheets and EVV export for agencies',
        ],
    ],

    'facility_unlimited' => [
        'name' => 'Facility Unlimited',
        'price_id' => env('STRIPE_PRICE_FACILITY_UNLIMITED'),
        'amount' => 199,
        'price_label' => '$199/month',
        'facility_limit' => null, // no limit
        'features' => [
            'Unlimited homes',
            'Everything in Facility',
            'One login to switch between all your homes',
            'Priority onboarding help',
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
        'facility_limit' => null, // no limit
        'features' => [
            'Everything in Provider Solo',
            'Unlimited connected facilities',
            'Create and submit claims',
            'Claims intelligence and revenue dashboard',
            'Multi-facility provider workflow',
        ],
    ],
];
