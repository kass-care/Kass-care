<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Who pays for a patient's care. A patient can have a primary and a
 * secondary insurance. Claims bill the active primary one.
 */
class PatientInsurance extends Model
{
    public const PLAN_TYPES = [
        'medicaid' => 'Medicaid',
        'medicare' => 'Medicare',
        'medicare_advantage' => 'Medicare Advantage',
        'commercial' => 'Private / commercial',
        'other' => 'Other',
    ];

    public const RELATIONSHIPS = [
        'self' => 'Patient is the policy holder',
        'spouse' => 'Spouse',
        'child' => 'Child',
        'other' => 'Other',
    ];

    protected $fillable = [
        'client_id',
        'priority',
        'plan_type',
        'payer_name',
        'payer_id',
        'member_id',
        'group_number',
        'subscriber_relationship',
        'subscriber_name',
        'subscriber_dob',
        'effective_date',
        'end_date',
        'is_active',
        'created_by',
        'subscriber_sex',
        'subscriber_address',
        'subscriber_city',
        'subscriber_state',
        'subscriber_zip',
        'eligibility_checked_at',
        'eligibility_status',
        'eligibility_summary',
    ];

    protected $casts = [
        'subscriber_dob' => 'date',
        'effective_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'eligibility_checked_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Active today (not ended, not switched off). */
    public function isCurrent(): bool
    {
        return $this->is_active
            && (! $this->effective_date || $this->effective_date->lte(today(config('app.local_timezone'))))
            && (! $this->end_date || $this->end_date->gte(today(config('app.local_timezone'))));
    }

    /** The patient's current primary insurance, if any. */
    public static function primaryFor(int $clientId): ?self
    {
        return static::where('client_id', $clientId)
            ->where('priority', 'primary')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today(config('app.local_timezone'))))
            ->latest('id')
            ->first();
    }
}
