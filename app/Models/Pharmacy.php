<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A pharmacy in one home's address book. */
class Pharmacy extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'fax', 'type', 'address', 'city', 'state', 'zip', 'ncpdp_id', 'notes', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function scopeForHome($q, $facilityId)
    {
        return $q->where('facility_id', $facilityId)->orderByDesc('is_default')->orderBy('name');
    }
}
