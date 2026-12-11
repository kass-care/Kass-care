<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A resident's Negotiated Care Plan (adult family home). One active version at a time. */
class CarePlan extends Model
{
    protected $fillable = [
        'client_id', 'facility_id', 'version', 'status', 'plan_type', 'move_in_date', 'effective_date',
        'next_review_date', 'review_reason', 'medication_support', 'sections', 'resident_strengths',
        'resident_goals', 'advance_directives', 'emergency_evacuation', 'other_notes', 'participants',
        'provider_signed_name', 'provider_signed_at', 'resident_signed_name', 'resident_signed_relationship',
        'resident_signed_at', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'sections' => 'array',
        'move_in_date' => 'date',
        'effective_date' => 'date',
        'next_review_date' => 'date',
        'provider_signed_at' => 'datetime',
        'resident_signed_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class)->withoutGlobalScopes();
    }

    public function section(string $key): array
    {
        return array_merge(['needs' => '', 'can_do' => '', 'preferences' => '', 'support' => '', 'who' => '', 'how_often' => ''],
            $this->sections[$key] ?? []);
    }

    public function isSigned(): bool
    {
        return (bool) ($this->provider_signed_at && $this->resident_signed_at);
    }

    /** 'overdue', 'due_soon' or 'ok' */
    public function reviewState(): string
    {
        if (! $this->next_review_date) {
            return 'ok';
        }
        if ($this->next_review_date->isPast()) {
            return 'overdue';
        }

        return $this->next_review_date->lte(now()->addDays(config('care_plan.review_warning_days', 30))) ? 'due_soon' : 'ok';
    }

    public static function activeFor(int $clientId): ?self
    {
        return static::where('client_id', $clientId)->where('status', 'active')->latest('version')->first();
    }
}
