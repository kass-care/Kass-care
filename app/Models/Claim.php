<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    protected $fillable = [
        'client_id',
        'visit_id',
        'provider_note_id',
        'provider_id',
        'facility_id',
        'claim_number',
        'status',
        'icd_codes',
        'cpt_code',
        'pos_code',
        'billing_notes',
        'estimated_amount',
        'submitted_at',
        'paid_at',
        'denied_at',
        'external_id',
        'denial_reason',
        'payer_message',
        'is_test',
        'patient_type',
        'mdm_level',
    ];

    protected $casts = [
        'icd_codes' => 'array',
        'estimated_amount' => 'decimal:2',
        'submitted_at' => 'datetime',
        'paid_at' => 'datetime',
        'denied_at' => 'datetime',
        'is_test' => 'boolean',
    ];

    /**
     * Only the claims this user may see: a provider sees their own,
     * a super admin sees all.
     */
    public function scopeVisibleTo($query, $user)
    {
        if ($user && $user->role === 'super_admin') {
            return $query;
        }

        return $query->where('provider_id', $user?->id ?? 0);
    }

    /**
     * Claim Health Check: plain-language problems that would get this claim
     * rejected. An empty list means it is ready to send.
     */
    public function healthProblems(): array
    {
        $problems = [];

        if (! $this->client_id) {
            $problems[] = 'No patient is attached to this claim.';
        }
        if (empty($this->icd_codes)) {
            $problems[] = 'Add at least one diagnosis (ICD-10) code.';
        }
        if (empty($this->cpt_code)) {
            $problems[] = 'Add the visit code (CPT).';
        }
        if (empty($this->pos_code)) {
            $problems[] = 'Choose where the visit happened (place of service).';
        } elseif (! array_key_exists((string) $this->pos_code, config('billing.places_of_service', []))) {
            $problems[] = "Place of service {$this->pos_code} is not one KassCare bills for home visits. Check it.";
        }
        if ($this->providerNote
            && ($this->providerNote->status ?? null) !== 'signed'
            && empty($this->providerNote->signed_at)) {
            $problems[] = 'Sign the provider note before billing it.';
        }

        return $problems;
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function providerNote()
    {
        return $this->belongsTo(ProviderNote::class);
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }
}
