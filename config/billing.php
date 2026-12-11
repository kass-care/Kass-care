<?php

/*
|--------------------------------------------------------------------------
| KassCare provider billing settings
|--------------------------------------------------------------------------
| One place for the billing rules the app uses when it builds a claim.
| The app SUGGESTS; the provider always confirms the final codes.
*/

return [

    /*
     | Clearinghouse mode.
     | "test" = claims are NOT sent to insurance. They are marked TEST and the
     |          provider records the outcome by hand.
     | "live" = only once a real clearinghouse (Office Ally, Availity,
     |          Claim.MD …) is connected in ClearinghouseService.
     */
    'clearinghouse_mode' => env('CLEARINGHOUSE_MODE', 'test'),

    /*
     | SAFETY SWITCH. Real patient claims only leave KassCare when BOTH
     | CLEARINGHOUSE_MODE=live AND BILLING_BAA_SIGNED=true, and an account key
     | is set. Turn BILLING_BAA_SIGNED on only after the clearinghouse (and your
     | hosting and database) have signed HIPAA Business Associate Agreements.
     */
    'baa_signed' => (bool) env('BILLING_BAA_SIGNED', false),

    'claimmd' => [
        'account_key' => env('CLAIMMD_ACCOUNT_KEY'),
        'base_url' => env('CLAIMMD_BASE_URL', 'https://svc.claim.md'),
        // Envelope details on the 837P file, per Claim.MD's 837 companion guide:
        // receiver (ISA08/GS03) is CLAIMMD with qualifier ZZ; sender is the Claim.MD account number.
        'receiver_id' => env('CLAIMMD_RECEIVER_ID', 'CLAIMMD'),
        'receiver_name' => env('CLAIMMD_RECEIVER_NAME', 'CLAIM.MD'),
        'submitter_id' => env('CLAIMMD_SUBMITTER_ID', '35808'),
        'submitter_name' => env('CLAIMMD_SUBMITTER_NAME', 'KASS MTV USA LLC'),
        'contact_name' => env('CLAIMMD_CONTACT_NAME', 'KASSCARE BILLING'),
        'contact_phone' => env('CLAIMMD_CONTACT_PHONE', '2066028000'),
    ],

    /*
     | Visits by a provider to a patient where they live (private home,
     | assisted living, group home / adult family home, custodial care).
     | CPT "home or residence" services. The level is chosen by the PROVIDER
     | from medical decision making (MDM) or total time — never from how
     | long the note is.
     */
    'residence_visit_codes' => [
        'new' => [
            'straightforward' => '99341',
            'low'             => '99342',
            'moderate'        => '99344',
            'high'            => '99345',
        ],
        'established' => [
            'straightforward' => '99347',
            'low'             => '99348',
            'moderate'        => '99349',
            'high'            => '99350',
        ],
    ],

    'mdm_levels' => [
        'straightforward' => 'Straightforward',
        'low'             => 'Low',
        'moderate'        => 'Moderate',
        'high'            => 'High',
    ],

    /*
     | Place of service (POS) codes for where the visit happened.
     | Each facility can have its own POS set once (facilities.place_of_service).
     */
    'places_of_service' => [
        '12' => 'Home (private residence)',
        '13' => 'Assisted living facility',
        '14' => 'Group home',
        '33' => 'Custodial care facility',
    ],

    /*
     | Your fee schedule: what you bill for each code. Leave a code empty
     | (null) until you know your real rate — the app then shows "Set fee"
     | instead of inventing a number.
     */
    'fee_schedule' => [
        '99341' => null,
        '99342' => null,
        '99344' => null,
        '99345' => null,
        '99347' => null,
        '99348' => null,
        '99349' => null,
        '99350' => null,
    ],
];
