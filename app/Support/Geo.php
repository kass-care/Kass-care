<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\Facility;

/**
 * Electronic visit verification by location: compare where a caregiver
 * checked in or out with the facility's location. KassCare records and
 * flags; it does not block care (phone GPS can drift indoors).
 */
class Geo
{
    public const OK = 'ok';
    public const FAR = 'far';        // outside the facility's allowed radius
    public const NO_GPS = 'no_gps';  // the phone did not share a location
    public const NOT_SET = 'not_set'; // the facility has no location saved yet

    public static function meters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /**
     * Where a visit should happen: the client's own home when it is saved
     * (home care agencies), otherwise the facility.
     */
    public static function placeFor($visit): ?object
    {
        $facility = $visit->facility_id ? Facility::find($visit->facility_id) : null;
        $client = $visit->client_id ? \App\Models\Client::withoutGlobalScopes()->find($visit->client_id) : null;
        if ($client && $client->home_latitude && $client->home_longitude) {
            return (object) [
                'latitude' => $client->home_latitude,
                'longitude' => $client->home_longitude,
                'allowed_radius_meters' => $facility->allowed_radius_meters ?? 150,
            ];
        }

        return $facility;
    }

    /** @return array{status:string, distance:?int, radius:int} */
    public static function check(?object $facility, $lat, $lng): array
    {
        $radius = (int) ($facility->allowed_radius_meters ?? 150) ?: 150;
        if (! $facility || ! $facility->latitude || ! $facility->longitude) {
            return ['status' => self::NOT_SET, 'distance' => null, 'radius' => $radius];
        }
        if ($lat === null || $lat === '' || $lng === null || $lng === '') {
            return ['status' => self::NO_GPS, 'distance' => null, 'radius' => $radius];
        }
        $d = self::meters((float) $facility->latitude, (float) $facility->longitude, (float) $lat, (float) $lng);

        return ['status' => $d > $radius ? self::FAR : self::OK, 'distance' => $d, 'radius' => $radius];
    }

    public static function label(?string $status, ?int $distance = null): string
    {
        return match ($status) {
            self::OK => 'At the home',
            self::FAR => 'Away from the home' . ($distance !== null ? ' (' . self::friendly($distance) . ')' : ''),
            self::NO_GPS => 'No location shared',
            self::NOT_SET => 'Home location not set',
            default => '—',
        };
    }

    public static function friendly(int $m): string
    {
        return $m >= 1609 ? round($m / 1609.34, 1) . ' mi' : round($m * 3.28084) . ' ft';
    }

    /** Tell the owner when a check-in or check-out needs a look. */
    public static function alertIfNeeded(array $result, int $facilityId, string $what, string $who, ?int $visitId = null, ?int $clientId = null): void
    {
        if (! in_array($result['status'], [self::FAR, self::NO_GPS], true)) {
            return;
        }
        try {
            Alert::withoutGlobalScopes()->forceCreate([
                'organization_id' => Facility::whereKey($facilityId)->value('organization_id') ?: 1,
                'facility_id' => $facilityId,
                'visit_id' => $visitId,
                'client_id' => $clientId,
                'type' => 'evv_location',
                'severity' => 'medium',
                'title' => "Check the location of a {$what}",
                'message' => "{$who}'s {$what}: " . self::label($result['status'], $result['distance']) . '. Please confirm the visit happened as recorded.',
                'resolved' => false,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
