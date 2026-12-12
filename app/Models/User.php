<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use Notifiable, Billable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'facility_id',
        'client_id',
        'relationship',
        'phone',
        'plan',
        'subscription_status',
        'facility_limit',
        'subscription_starts_at',
        'subscription_ends_at',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_id',
        'pm_type',
        'pm_last_four',
        'trial_ends_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'subscription_starts_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'tax_id' => 'encrypted',
        'fee_schedule' => 'array',
        'invited_at' => 'datetime',
        'deactivated_at' => 'datetime',
        'password_set_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | ROLE HELPERS
    |--------------------------------------------------------------------------
    */

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }

    public function isProvider()
    {
        return $this->role === 'provider';
    }

    public function isCaregiver()
    {
        return $this->role === 'caregiver';
    }

    public function isFamily()
    {
        return $this->role === 'family';
    }

    /** For family members: the client (loved one) they follow. */
    public function familyClient()
    {
        return $this->belongsTo(\App\Models\Client::class, 'client_id');
    }

    public function credentials()
    {
        return $this->hasMany(\App\Models\StaffCredential::class);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function facility()
    {
        return $this->belongsTo(\App\Models\Facility::class);
    }
public function providerFacilities()
{
    return $this->belongsToMany(\App\Models\Facility::class, 'facility_provider', 'provider_id', 'facility_id')
        ->withTimestamps();
}

    /**
     * The plan's name and settings from config/plans.php (null if no plan).
     */
    public function planConfig(): ?array
    {
        return $this->plan ? config('plans.' . $this->plan) : null;
    }

    /**
     * How many facilities this provider may be linked to.
     * Comes from the plan, so changing config/plans.php changes the rule.
     */
    public function providerFacilityLimit(): int
    {
        $config = $this->planConfig() ?? [];
        if (array_key_exists('facility_limit', $config) && $config['facility_limit'] === null) {
            return PHP_INT_MAX; // unlimited plan
        }

        return (int) ($config['facility_limit'] ?? 1);
    }

    /**
     * Can this provider be linked to one more facility?
     */
    public function canAddProviderFacility(): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        $linked = \Illuminate\Support\Facades\DB::table('facility_provider')
            ->where('provider_id', $this->id)
            ->count();

        return $linked < $this->providerFacilityLimit();
    }

    /**
     * Facilities this provider works at: linked in facility_provider, or set
     * as the facility's provider on older facilities.
     */
    /** Extra homes an owner runs beyond their first (facility_id). */
    public function ownedFacilityIds(): array
    {
        static $hasTable = null;
        $hasTable ??= \Illuminate\Support\Facades\Schema::hasTable('facility_owners');
        if ($this->role !== 'admin' || ! $hasTable) {
            return [];
        }

        return \Illuminate\Support\Facades\DB::table('facility_owners')->where('user_id', $this->id)
            ->pluck('facility_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Every home this owner runs, first one first. */
    public function allOwnedFacilityIds(): array
    {
        return array_values(array_unique(array_filter(array_merge([(int) $this->facility_id], $this->ownedFacilityIds()))));
    }

    /** How many homes the owner's plan allows (null = no limit). */
    public function homeLimit(): ?int
    {
        $limit = config('plans.' . ($this->plan ?: 'facility') . '.facility_limit');

        return $limit ? (int) $limit : null;
    }

    public function linkedFacilityIds(): array
    {
        $ids = \Illuminate\Support\Facades\DB::table('facility_provider')
            ->where('provider_id', $this->id)
            ->pluck('facility_id');

        if (\Illuminate\Support\Facades\Schema::hasColumn('facilities', 'provider_id')) {
            $ids = $ids->merge(
                \Illuminate\Support\Facades\DB::table('facilities')->where('provider_id', $this->id)->pluck('id')
            );
        }

        return $ids->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /*
    |--------------------------------------------------------------------------
    | PROVIDER BILLING
    |--------------------------------------------------------------------------
    */

    /** This provider's fee for a CPT code, or the KassCare default, or null. */
    public function feeFor(?string $cpt): ?float
    {
        if (! $cpt) {
            return null;
        }
        $own = $this->fee_schedule[$cpt] ?? null;
        if ($own !== null && $own !== '') {
            return (float) $own;
        }
        $default = config("billing.fee_schedule.{$cpt}");

        return $default !== null ? (float) $default : null;
    }

    /** Plain-language problems with this provider's billing details. */
    public function billingProblems(): array
    {
        $problems = [];
        if (! self::isValidNpi($this->npi)) {
            $problems[] = 'Add your 10-digit NPI in Billing profile.';
        }
        if (empty($this->tax_id)) {
            $problems[] = 'Add your Tax ID (EIN) in Billing profile.';
        }
        if (empty($this->billing_address) || empty($this->billing_city) || empty($this->billing_state) || empty($this->billing_zip)) {
            $problems[] = 'Add your billing address in Billing profile.';
        }

        return $problems;
    }

    /**
     * NPI check digit (Luhn with the 80840 prefix), so typing mistakes are
     * caught before a claim is rejected.
     */
    public static function isValidNpi(?string $npi): bool
    {
        if (! $npi || ! preg_match('/^\d{10}$/', $npi)) {
            return false;
        }
        $digits = '80840' . substr($npi, 0, 9);
        $sum = 0;
        $double = true;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = ! $double;
        }
        $check = (10 - ($sum % 10)) % 10;

        return $check === (int) $npi[9];
    }
}
