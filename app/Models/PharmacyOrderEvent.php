<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOrderEvent extends Model
{
    protected $guarded = ['id'];

    public function order()
    {
        return $this->belongsTo(PharmacyOrder::class, 'pharmacy_order_id');
    }
}
