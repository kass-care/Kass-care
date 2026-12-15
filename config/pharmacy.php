<?php

return [
    // Each order moves home → provider → pharmacy → home. Tones: amber, blue, teal, green, red, gray.
    'statuses' => [
        'requested' => ['label' => 'Waiting for provider', 'tone' => 'amber', 'who' => 'provider'],
        'pending' => ['label' => 'Ready to send', 'tone' => 'amber', 'who' => 'provider'],
        'sent' => ['label' => 'Sent to pharmacy', 'tone' => 'blue', 'who' => 'pharmacy'],
        'received' => ['label' => 'Pharmacy working on it', 'tone' => 'blue', 'who' => 'pharmacy'],
        'problem' => ['label' => 'Needs attention', 'tone' => 'red', 'who' => 'provider'],
        'filled' => ['label' => 'Filled — ready', 'tone' => 'teal', 'who' => 'pharmacy'],
        'delivered' => ['label' => 'Delivered — confirm at home', 'tone' => 'teal', 'who' => 'home'],
        'completed' => ['label' => 'Received at home', 'tone' => 'green', 'who' => null],
        'declined' => ['label' => 'Declined by provider', 'tone' => 'gray', 'who' => null],
        'cancelled' => ['label' => 'Cancelled', 'tone' => 'gray', 'who' => null],
    ],

    'order_types' => [
        'new' => 'New prescription',
        'refill' => 'Refill',
        'change' => 'Dose change',
        'discontinue' => 'Stop medicine',
    ],

    // What the pharmacy can report from its secure page.
    'problems' => [
        'prior_auth' => 'Insurance needs prior authorization',
        'not_covered' => 'Not covered by insurance',
        'out_of_stock' => 'Out of stock',
        'clarify' => 'Prescription needs clarification',
        'no_refills' => 'No refills left — new prescription needed',
        'interaction' => 'Possible drug interaction or allergy',
        'other' => 'Other problem',
    ],

    // Timeline words.
    'events' => [
        'requested' => 'Home requested',
        'created' => 'Prescription written',
        'signed' => 'Signed by provider',
        'approved' => 'Provider approved the request',
        'declined' => 'Provider declined',
        'sent' => 'Sent to pharmacy',
        'resent' => 'Sent to pharmacy again',
        'seen' => 'Pharmacy opened the order',
        'received' => 'Pharmacy received it',
        'problem' => 'Pharmacy reported a problem',
        'filled' => 'Filled and ready',
        'delivered' => 'Pharmacy delivered',
        'completed' => 'Received at the home',
        'cancelled' => 'Cancelled',
        'note' => 'Message',
        'stopped' => 'Medicine stopped on the eMAR',
    ],

    'sent_via' => [
        'email' => 'Secure link emailed to the pharmacy',
        'fax' => 'Faxed (PDF printed and faxed)',
        'print' => 'Printed and signed on paper',
        'phone' => 'Called in by phone',
        'erx' => 'Sent through an e-prescribing system',
    ],

    // How long the pharmacy's secure link works.
    'link_days' => 21,
];
