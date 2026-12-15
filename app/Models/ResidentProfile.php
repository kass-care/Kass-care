<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Admission details and Kardex facts for one resident. */
class ResidentProfile extends Model
{
    protected $guarded = ['id', 'client_id', 'facility_id', 'meds_reconciled_by'];

    protected $casts = [
        'admitted_at' => 'date',
        'contacts' => 'array',
        'polst_on_file' => 'boolean',
        'elopement_risk' => 'boolean',
        'meds_reconciled_at' => 'datetime',
        'admission_completed_at' => 'datetime',
    ];

    public static function for(Client $client): self
    {
        return static::where('client_id', $client->id)->first()
            ?? (new static)->forceFill(['client_id' => $client->id, 'facility_id' => $client->facility_id]);
    }

    /** Label for a stored choice, e.g. label('mobility', 'walker') = "Walker". */
    public function label(string $field): ?string
    {
        $v = $this->{$field};
        $list = ['legal_type' => 'legal_types', 'admitted_from' => 'admitted_from'][$field] ?? $field;

        return $v ? (config("admission.{$list}")[$v] ?? $v) : null;
    }

    public function contactList(): array
    {
        return array_values(array_filter((array) $this->contacts, fn ($c) => trim((string) ($c['name'] ?? '')) !== ''));
    }
}
