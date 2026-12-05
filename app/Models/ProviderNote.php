<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderNote extends Model
{
    protected $fillable = [
        'client_id',
        'visit_id',
        'provider_id',
        'chief_complaint',
        'note',
        'subjective',
        'objective',
'screening_notes',        
'assessment',
        'plan',
        'follow_up',
        'signed_at',
        'status',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }
public function codes()
{
    return $this->hasMany(ProviderNoteCode::class);
}
public function client()
{
    return $this->belongsTo(Client::class);
}

    /**
     * May this user see and bill this note?
     * Yes for a super admin, for the provider who wrote it, and — for older
     * notes with no provider saved — for a provider linked to the visit's facility.
     */
    public function isAccessibleBy($user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->role === 'super_admin') {
            return true;
        }
        if ($this->provider_id) {
            return (int) $this->provider_id === (int) $user->id;
        }

        $facilityId = $this->visit?->facility_id;

        return $facilityId && in_array((int) $facilityId, $user->linkedFacilityIds(), true);
    }

    /**
     * Notes this user may READ: their own, plus notes from facilities they
     * are linked to (so providers sharing a facility can follow the care).
     * A super admin reads all.
     */
    public function scopeVisibleTo($query, $user)
    {
        if ($user && $user->role === 'super_admin') {
            return $query;
        }

        $facilityIds = $user ? $user->linkedFacilityIds() : [];

        return $query->where(function ($q) use ($user, $facilityIds) {
            $q->where('provider_id', $user?->id ?? 0)
              ->orWhereHas('visit', fn ($v) => $v->whereIn('facility_id', $facilityIds));
        });
    }

    public function canBeViewedBy($user): bool
    {
        return $user && static::visibleTo($user)->whereKey($this->getKey())->exists();
    }
}
