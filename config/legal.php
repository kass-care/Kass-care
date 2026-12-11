<?php

/*
|--------------------------------------------------------------------------
| KassCare legal documents
|--------------------------------------------------------------------------
| Change a version when the document text changes in a way customers must
| agree to again. Account owners (facility owners and providers) are asked
| to accept the current BAA on their next sign-in.
*/

return [
    'company' => 'KASS MTV USA LLC',
    'product' => 'KassCare',
    'address' => '1806 NE 104th Street, Vancouver, WA 98686',
    'email' => 'info@kassmtvusa.com',
    'privacy_email' => 'info@kassmtvusa.com',
    'phone' => '(206) 602-8000',
    'state' => 'Washington',

    'baa' => [
        'version' => '2026-12-12',
        'effective' => 'December 12, 2026',
        // Who must sign it: the account owners who bring patient data in.
        'roles' => ['admin', 'provider'],
    ],

    'privacy' => [
        'version' => '2026-12-12',
        'effective' => 'December 12, 2026',
    ],
];
