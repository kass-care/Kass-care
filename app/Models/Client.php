<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Client extends Model
{
    protected $fillable = [
        'mrn',
        'name',
        'email',
        'phone',
        'address',
        'status',
        'facility_id',
        'provider_id',
        'room',
        'uuid',
        'age',
        'date_of_birth',
        'gender',
        'height',
        'weight',
        'bmi',
        'chief_complaint',
        'medical_history',
        'family_history',
        'social_history',
        'photo',
        'allergies',
        'psychiatrist',
        'cardiologist',
        'primary_care_provider',
        'pharmacy',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'height' => 'decimal:2',
        'weight' => 'decimal:2',
        'bmi' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function ($client) {
            // Auto facility
            // Independent provider patients intentionally keep facility_id = null.
            if (
                Auth::check()
                && empty($client->facility_id)
                && !(
                    Auth::user()->role === 'provider'
                    && !empty($client->provider_id)
                )
            ) {
                $client->facility_id = session('facility_id') ?? Auth::user()->facility_id;
            }

            // Auto MRN
            if (empty($client->mrn)) {
                $nextId = (int) self::withoutGlobalScopes()->max('id') + 1;
                $client->mrn = 'KASS-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
            }

            // Auto BMI
            self::calculateBmi($client);
        });

        static::updating(function ($client) {
            self::calculateBmi($client);
        });

        // Facility scope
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
                // Their own patients, plus residents of the facility they are
                // working in, or of any facility they are linked to.
                $selectedFacilityId = \App\Support\Tenant::selectedFacilityId($user);
                $facilityIds = $selectedFacilityId ? [$selectedFacilityId] : $user->linkedFacilityIds();

                $query->where(function ($providerQuery) use ($user, $facilityIds) {
                    $providerQuery->where($providerQuery->getModel()->getTable() . '.provider_id', $user->id);

                    if (!empty($facilityIds)) {
                        $providerQuery->orWhereIn($providerQuery->getModel()->getTable() . '.facility_id', $facilityIds);
                    }
                });

                return;
            }

            // Everyone else sees only the facility they work in; none means nothing.
            $current = \App\Support\Tenant::selectedFacilityId($user);
            if (!empty($current)) {
                $query->where($query->getModel()->getTable() . '.facility_id', $current);
            } else {
                $query->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Auto BMI calculator (lbs + inches)
     */
    private static function calculateBmi(Client $client): void
    {
        $height = (float) ($client->height ?? 0); // inches
        $weight = (float) ($client->weight ?? 0); // pounds

        if ($height > 0 && $weight > 0) {
            $client->bmi = round(($weight / ($height * $height)) * 703, 1);
        }
    }

    // ================= RELATIONSHIPS =================

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function visits()
    {
        return $this->hasMany(Visit::class, 'client_id');
    }

    public function latestVisit()
    {
        return $this->hasOne(Visit::class, 'client_id')->latestOfMany();
    }

    public function diagnoses()
    {
        return $this->hasMany(Diagnosis::class);
    }

    public function medications()
    {
        return $this->hasMany(Medication::class);
    }

    public function careLogs()
    {
        return $this->hasMany(CareLog::class, 'client_id');
    }

    public function documents()
    {
        return $this->hasMany(PatientDocument::class, 'patient_id', 'id');
    }

    // ================= HELPERS =================

    public function getPhotoUrlAttribute()
    {
        if ($this->photo) {
            return route('client-photo', ['client' => $this->id, 'v' => substr(md5((string) $this->photo), 0, 8)]);
        }

        // Initials drawn locally: patient names are never sent to outside services.
        $initials = collect(explode(' ', trim($this->name ?? 'Patient')))
            ->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: 'P';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<rect width="128" height="128" rx="28" fill="#e3f1ec"/>'
            . '<text x="64" y="78" font-family="Arial, sans-serif" font-size="48" font-weight="700" text-anchor="middle" fill="#0a5e52">'
            . e($initials) . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public const INACTIVE_STATUSES = ['discharged', 'deceased', 'inactive', 'archived'];

    /** Residents still living in (or served by) the home. Discharged residents keep their records. */
    public function scopeCurrent($query)
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('clients', 'status')) {
            return $query;
        }

        return $query->where(fn ($q) => $q->whereNull($query->qualifyColumn('status'))->orWhereNotIn($query->qualifyColumn('status'), self::INACTIVE_STATUSES));
    }

    public function isDischarged(): bool
    {
        return in_array($this->status ?? null, self::INACTIVE_STATUSES, true);
    }

    public function residentProfile()
    {
        return $this->hasOne(ResidentProfile::class, 'client_id');
    }
}
