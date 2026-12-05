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
        return (int) ($this->planConfig()['facility_limit'] ?? 1);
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
}
