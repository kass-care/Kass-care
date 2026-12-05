<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line in a facility's support history: an action the super admin took
 * (gave access, sent a password reset …) or a support note.
 */
class SupportLog extends Model
{
    protected $fillable = [
        'facility_id',
        'user_id',
        'action',
        'details',
    ];

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an action for a facility, done by the signed-in user.
     */
    public static function record(?int $facilityId, string $action, ?string $details = null): self
    {
        return static::create([
            'facility_id' => $facilityId,
            'user_id' => auth()->id(),
            'action' => $action,
            'details' => $details,
        ]);
    }
}
