<?php

/*
| Who hears about problems. Emails never contain patient information:
| only what broke and where; the full details stay in the server log.
*/
return [
    'alert_email' => env('ERROR_ALERT_EMAIL', env('BACKUP_NOTIFY_EMAIL', 'giddykemi@gmail.com')),
    // The same error is emailed at most once in this many minutes.
    'error_quiet_minutes' => (int) env('ERROR_ALERT_QUIET_MINUTES', 30),
    // Daily health check limits
    'backup_max_age_hours' => 26,
    'disk_min_free_percent' => 15,
    'offsite_log' => '/var/log/kasscare-offsite-backup.log',
];
