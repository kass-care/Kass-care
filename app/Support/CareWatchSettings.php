<?php

namespace App\Support;

use App\Models\Facility;

/** A home's missed-care alert settings, with defaults filled in. */
class CareWatchSettings
{
    public static function for(Facility $facility): array
    {
        $raw = $facility->care_settings;
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        $raw = is_array($raw) ? $raw : [];

        return [
            'enabled' => (bool) ($raw['enabled'] ?? true),
            'emails' => (bool) ($raw['emails'] ?? true),
            'texts' => (bool) ($raw['texts'] ?? true),
            'alert_phone' => $raw['alert_phone'] ?? null,
            'alert_email' => $raw['alert_email'] ?? null,
            'late_minutes' => (int) ($raw['late_minutes'] ?? config('care_watch.late_minutes')),
            'med_grace_minutes' => (int) ($raw['med_grace_minutes'] ?? config('care_watch.med_grace_minutes')),
            'med_times' => array_merge(config('care_watch.med_times'), array_filter((array) ($raw['med_times'] ?? []))),
        ];
    }

    public static function save(Facility $facility, array $values): void
    {
        $facility->forceFill(['care_settings' => json_encode(array_merge(self::for($facility), $values))])->save();
    }
}
