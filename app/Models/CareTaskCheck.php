<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One tick on a resident's care checklist. Never edited; a new tick is a new row. */
class CareTaskCheck extends Model
{
    public const STATUSES = [
        'done' => 'Done',
        'refused' => 'Refused',
        'not_needed' => 'Not needed',
    ];

    protected $fillable = [
        'facility_id', 'client_id', 'care_plan_id', 'section_key', 'task_label', 'care_date',
        'status', 'note', 'user_id', 'visit_id', 'checked_at',
    ];

    protected $casts = [
        'care_date' => 'date',
        'checked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class)->withoutGlobalScopes();
    }
}
