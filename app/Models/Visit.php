<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'client_id',
        'caregiver_id',
        'facility_id',
        'provider_id',
        'visit_date',
        'start_time',
        'end_time',
        'check_in_time',
        'check_out_time',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'status',
        'started_at',
        'ended_at',
        'visit_started',
        'visit_completed',
        'activity',
        'notes',
        'visit_started_at',
        'visit_completed_at',
        'visit_time',
        'duration_minutes',
        'duties',
        'service_code',
        'scheduled_start',
        'scheduled_end',
        'check_in_location_status',
        'check_in_distance_m',
        'check_out_location_status',
        'check_out_distance_m',
        'adls',
        'vitals',
        'check_in',
        'check_out',
        'is_rounded',
        'rounded_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'visit_started' => 'boolean',
        'visit_completed' => 'boolean',
        'adls' => 'array',
        'vitals' => 'array',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'visit_started_at' => 'datetime',
        'visit_completed_at' => 'datetime',
        'rounded_at' => 'datetime',
        'is_rounded' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Visit $visit) {
            if (Auth::check() && empty($visit->facility_id)) {
                $visit->facility_id = session('facility_id') ?? Auth::user()->facility_id;
            }
        });

        static::addGlobalScope('facility', function ($query) {
            if (!Auth::check()) {
                return;
            }

            $user = Auth::user();

            if ($user->role === 'super_admin') {
                $selectedFacilityId = session('facility_id');

                if (!empty($selectedFacilityId)) {
                    $query->where('facility_id', $selectedFacilityId);
                }

                return;
            }

            if ($user->role === 'provider') {
                $selectedFacilityId = \App\Support\Tenant::selectedFacilityId($user);
                $facilityIds = $selectedFacilityId ? [$selectedFacilityId] : $user->linkedFacilityIds();
                $table = $query->getModel()->getTable();

                $query->where(function ($q) use ($user, $facilityIds, $table) {
                    $q->whereIn($table . '.facility_id', $facilityIds ?: [0]);
                    $q->orWhere($table . '.provider_id', $user->id);
                });

                return;
            }

            $current = \App\Support\Tenant::selectedFacilityId($user);
            if (!empty($current)) {
                $query->where($query->getModel()->getTable() . '.facility_id', $current);
            } else {
                $query->whereRaw('1 = 0');
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function caregiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class, 'visit_id');
    }

    public function providerNote(): HasOne
    {
        return $this->hasOne(ProviderNote::class, 'visit_id');
    }
public function caregivers()
{
    return $this->belongsToMany(\App\Models\User::class, 'visit_caregiver', 'visit_id', 'caregiver_id')
        ->withTimestamps();
}
}
