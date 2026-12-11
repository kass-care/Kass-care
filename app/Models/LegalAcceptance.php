<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A record that someone accepted a legal document (BAA, terms, privacy). */
class LegalAcceptance extends Model
{
    protected $fillable = [
        'user_id', 'facility_id', 'document', 'version', 'signer_name', 'signer_title',
        'organization', 'ip_address', 'user_agent', 'accepted_at',
    ];

    protected $casts = ['accepted_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Record an acceptance from the current request. */
    public static function record(User $user, string $document, array $data, $request = null): self
    {
        $request ??= request();

        return static::create([
            'user_id' => $user->id,
            'facility_id' => $user->facility_id,
            'document' => $document,
            'version' => config("legal.{$document}.version", 'n/a'),
            'signer_name' => $data['signer_name'] ?? $user->name,
            'signer_title' => $data['signer_title'] ?? null,
            'organization' => $data['organization'] ?? null,
            'ip_address' => $request?->ip(),
            'user_agent' => mb_substr((string) $request?->userAgent(), 0, 255),
            'accepted_at' => now(),
        ]);
    }

    /** Has this user (or, for a facility, anyone in it) accepted the current BAA? */
    public static function hasCurrentBaa(User $user): bool
    {
        $version = config('legal.baa.version');

        return static::where('document', 'baa')->where('version', $version)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->facility_id && $user->role === 'admin') {
                    $q->orWhere('facility_id', $user->facility_id);
                }
            })->exists();
    }

    public static function currentBaaFor(User $user): ?self
    {
        return static::where('document', 'baa')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->facility_id && $user->role === 'admin') {
                    $q->orWhere('facility_id', $user->facility_id);
                }
            })->latest('accepted_at')->first();
    }
}
