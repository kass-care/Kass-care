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
            'admin' => $user->allOwnedFacilityIds(),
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

    /**
     * An owner with several homes works in one at a time. Their account's
     * facility_id is the home they are working in, so every page follows.
     */
    public static function switchOwnerHome(User $owner, int $facilityId): void
    {
        if ($owner->role !== 'admin' || ! static::mayAccess($owner, $facilityId)) {
            return;
        }
        foreach (array_filter([(int) $owner->facility_id, $facilityId]) as $id) {
            \Illuminate\Support\Facades\DB::table('facility_owners')->insertOrIgnore([
                'user_id' => $owner->id, 'facility_id' => $id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $owner->forceFill(['facility_id' => $facilityId])->save();
        session(['facility_id' => $facilityId]);
    }
}
