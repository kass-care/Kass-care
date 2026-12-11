<?php

namespace App\Support;

use App\Models\User;

/**
 * Which facilities a signed-in user may see. One place, used by the data
 * filters, the facility switcher and the request guard, so nobody can reach
 * another facility's residents by changing their session.
 */
class Tenant
{
    /** null = every facility (super admin only). Otherwise a list of ids (may be empty). */
    public static function allowedFacilityIds(?User $user): ?array
    {
        if (! $user) {
            return [];
        }

        return match ($user->role) {
            'super_admin' => null,
            'provider' => $user->linkedFacilityIds(),
            default => $user->facility_id ? [(int) $user->facility_id] : [],
        };
    }

    public static function mayAccess(?User $user, $facilityId): bool
    {
        if (! $facilityId) {
            return false;
        }
        $ids = static::allowedFacilityIds($user);

        return $ids === null || in_array((int) $facilityId, $ids, true);
    }

    /** The facility the user is working in right now, only if they are allowed to. */
    public static function selectedFacilityId(?User $user): ?int
    {
        $selected = session('facility_id');
        if ($selected && static::mayAccess($user, $selected)) {
            return (int) $selected;
        }

        return $user && $user->role !== 'super_admin' && $user->role !== 'provider' && $user->facility_id
            ? (int) $user->facility_id
            : null;
    }
}
