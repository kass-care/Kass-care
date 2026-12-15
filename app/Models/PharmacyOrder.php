<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOrder extends Model
{
    /** Everything is set on purpose by PharmacyFlow or the controller. */
    protected $guarded = ['id', 'public_token'];

    protected $casts = [
        'prescribed_at' => 'datetime',
        'signed_at' => 'datetime',
        'sent_at' => 'datetime',
        'pharmacy_seen_at' => 'datetime',
        'filled_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
        'token_expires_at' => 'datetime',
        'dispense_as_written' => 'boolean',
        'is_controlled' => 'boolean',
        'is_prn' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class)->withoutGlobalScopes();
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function events()
    {
        return $this->hasMany(PharmacyOrderEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function rxNumber(): string
    {
        return 'RX-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function statusLabel(): string
    {
        return config('pharmacy.statuses.' . $this->status . '.label', ucfirst((string) $this->status));
    }

    public function statusTone(): string
    {
        return config('pharmacy.statuses.' . $this->status . '.tone', 'gray');
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, ['completed', 'cancelled', 'declined'], true);
    }
}
