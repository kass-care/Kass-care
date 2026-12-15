<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Times picked as hour + minute + AM/PM (partials/time-12h) are turned into
 * the 24-hour "H:i" the database keeps, so every browser shows AM/PM the same way.
 */
class TimeInput
{
    public static function merge(Request $request, array $names): void
    {
        foreach ($names as $name) {
            if (! $request->has($name . '_h')) {
                continue;
            }
            $h = $request->input($name . '_h');
            $m = $request->input($name . '_m', '00');
            $ap = strtoupper((string) $request->input($name . '_ap', 'AM'));
            if ($h === null || $h === '') {
                $request->merge([$name => null]);
                continue;
            }
            $h = (int) $h % 12 + ($ap === 'PM' ? 12 : 0);
            $request->merge([$name => sprintf('%02d:%02d', $h, (int) $m)]);
        }
    }

    /** "22:30" → "10:30 PM" */
    public static function nice($value): ?string
    {
        if (! $value) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', substr((string) $value, 0, 5)) + [0, 0]);

        return sprintf('%d:%02d %s', $h % 12 ?: 12, $m, $h < 12 ? 'AM' : 'PM');
    }

    /** True when the shift ends on the next day (overnight). */
    public static function overnight($start, $end): bool
    {
        return $start && $end && substr((string) $end, 0, 5) <= substr((string) $start, 0, 5);
    }
}
