<?php

/*
|--------------------------------------------------------------------------
| Missed-care alerts (defaults; each home can change them)
|--------------------------------------------------------------------------
| Every 5 minutes KassCare looks for visits nobody checked in to, and
| medications that were due but not signed on the eMAR. The owner gets an
| alert in the app, an email, and (if set up) a text. Emails and texts say
| only how many things need attention, never names or health details.
*/

return [
    'med_times' => [
        'Morning' => '08:00',
        'Noon' => '12:00',
        'Evening' => '17:00',
        'Bedtime' => '20:00',
    ],
    'late_minutes' => 30,      // a visit is late this long after its start time
    'med_grace_minutes' => 60, // a dose is missed this long after its pass time
    // Homes that have not used the eMAR in this many days are not checked for meds,
    // so a home that keeps paper MARs is not flooded with alerts.
    'emar_active_days' => 14,
    // As-needed (PRN) doses: ask whether it worked this many minutes after giving it,
    // and alert the owner if nobody has answered an hour after that.
    'prn_followup_minutes' => 60,
];
