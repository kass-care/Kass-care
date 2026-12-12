<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A private-pay invoice from a home to a resident's family. Money is kept in cents. */
class Invoice extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'void' => 'Void'];

    public const METHODS = ['card' => 'Card', 'bank' => 'Bank (ACH)', 'cash' => 'Cash', 'check' => 'Check', 'other' => 'Other'];

    protected $fillable = [
        'facility_id', 'client_id', 'number', 'bill_to_name', 'bill_to_email', 'issue_date', 'due_date',
        'period_start', 'period_end', 'items', 'total_cents', 'amount_paid_cents', 'status', 'public_token',
        'sent_at', 'paid_at', 'paid_method', 'stripe_checkout_session_id', 'stripe_payment_intent_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'items' => 'array',
        'issue_date' => 'date',
        'due_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Invoice $i) {
            $i->public_token ??= Str::random(48);
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class)->withoutGlobalScopes();
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public static function money(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }

    public function balanceCents(): int
    {
        return max(0, (int) $this->total_cents - (int) $this->amount_paid_cents);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'sent' && $this->due_date && $this->due_date->lt(now(config('app.local_timezone'))->startOfDay());
    }

    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'Overdue' : (self::STATUSES[$this->status] ?? ucfirst($this->status));
    }

    public function payUrl(): string
    {
        return route('invoices.public', $this->public_token);
    }

    public static function nextNumber(int $facilityId): string
    {
        $last = static::where('facility_id', $facilityId)->orderByDesc('id')->value('number');
        $n = $last && preg_match('/(\d+)$/', $last, $m) ? ((int) $m[1]) + 1 : 1001;

        return 'INV-' . $n;
    }

    /** Sum of line items, in cents. */
    public static function totalOf(array $items): int
    {
        return (int) array_sum(array_map(fn ($it) => (int) round(((float) $it['qty']) * ((int) $it['unit_cents'])), $items));
    }

    /** Record a payment (from Stripe or by hand). */
    public function markPaid(string $method, ?int $amountCents = null, ?string $paymentIntent = null): void
    {
        $this->forceFill([
            'amount_paid_cents' => min($this->total_cents, (int) $this->amount_paid_cents + ($amountCents ?? $this->balanceCents())),
            'paid_method' => $method,
            'stripe_payment_intent_id' => $paymentIntent ?? $this->stripe_payment_intent_id,
        ]);
        if ($this->amount_paid_cents >= $this->total_cents) {
            $this->status = 'paid';
            $this->paid_at ??= now();
        }
        $this->save();
    }
}
