<?php

/*
|--------------------------------------------------------------------------
| Home care agency settings
|--------------------------------------------------------------------------
| Service types for visits. The code goes on the EVV export as the
| "type of service" (a federal EVV element). These are common HCPCS codes
| for in-home care; check them against your own Medicaid contract and add
| or remove codes here.
*/

return [
    'services' => [
        'T1019' => 'Personal care services',
        'S5130' => 'Homemaker services',
        'S5150' => 'Respite care (unskilled)',
        'T1005' => 'Respite care',
        'S5125' => 'Attendant care',
        'G0156' => 'Home health aide',
    ],
    'default_service' => 'T1019',
];
