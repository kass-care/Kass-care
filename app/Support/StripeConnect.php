<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Invoice;
use Stripe\StripeClient;

/**
 * Each home gets paid into its OWN Stripe account (Stripe Connect Express).
 * KassCare never holds the family's money: the payment goes straight to
 * the home's account, and Stripe pays it out to the home's bank.
 */
class StripeConnect
{
    public static function client(): StripeClient
    {
        return new StripeClient((string) (config('cashier.secret') ?: config('services.stripe.secret')));
    }

    public static function configured(): bool
    {
        return (bool) (config('cashier.secret') ?: config('services.stripe.secret'));
    }

    /** Start (or continue) Stripe's sign-up for this home. Returns the Stripe URL to send the owner to. */
    public static function onboardingUrl(Facility $facility, string $returnUrl, string $refreshUrl): string
    {
        $stripe = self::client();
        if (! $facility->stripe_connect_id) {
            $account = $stripe->accounts->create([
                'type' => 'express',
                'country' => 'US',
                'email' => $facility->email ?: auth()->user()?->email,
                'business_profile' => ['name' => $facility->name, 'mcc' => '8050'], // nursing and personal care
                'capabilities' => [
                    'card_payments' => ['requested' => true],
                    'transfers' => ['requested' => true],
                    'us_bank_account_ach_payments' => ['requested' => true],
                ],
                'metadata' => ['kasscare_facility_id' => $facility->id],
            ]);
            $facility->forceFill(['stripe_connect_id' => $account->id])->save();
        }

        return $stripe->accountLinks->create([
            'account' => $facility->stripe_connect_id,
            'refresh_url' => $refreshUrl,
            'return_url' => $returnUrl,
            'type' => 'account_onboarding',
        ])->url;
    }

    /** Ask Stripe whether the home can take payments yet, and remember the answer. */
    public static function refresh(Facility $facility): bool
    {
        if (! $facility->stripe_connect_id) {
            return false;
        }
        $account = self::client()->accounts->retrieve($facility->stripe_connect_id);
        $ready = (bool) $account->charges_enabled;
        $facility->forceFill(['stripe_connect_ready' => $ready])->save();

        return $ready;
    }

    public static function dashboardUrl(Facility $facility): string
    {
        return self::client()->accounts->createLoginLink($facility->stripe_connect_id)->url;
    }

    /** A Stripe Checkout page for the invoice balance, on the home's own account. */
    public static function checkoutUrl(Invoice $invoice): string
    {
        $facility = $invoice->facility;
        $session = self::client()->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card', 'us_bank_account'],
            'customer_email' => $invoice->bill_to_email ?: null,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => $invoice->balanceCents(),
                    'product_data' => ['name' => "{$facility->name} — invoice {$invoice->number}"],
                ],
            ]],
            'metadata' => ['kasscare_invoice_id' => $invoice->id],
            'payment_intent_data' => ['metadata' => ['kasscare_invoice_id' => $invoice->id]],
            'success_url' => route('invoices.public', $invoice->public_token) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('invoices.public', $invoice->public_token),
        ], ['stripe_account' => $facility->stripe_connect_id]);

        $invoice->forceFill(['stripe_checkout_session_id' => $session->id])->save();

        return $session->url;
    }

    /** Apply a finished Checkout session to its invoice. Safe to call more than once. */
    public static function applySession(Invoice $invoice, object $session): void
    {
        if ($invoice->status === 'paid' || (int) ($session->metadata->kasscare_invoice_id ?? 0) !== (int) $invoice->id) {
            return;
        }
        if (($session->payment_status ?? null) !== 'paid') {
            return; // bank payments take a few days; the webhook finishes them
        }
        $pi = is_string($session->payment_intent ?? null) ? $session->payment_intent : null;
        $method = 'card';
        if ($pi && $invoice->facility?->stripe_connect_id) {
            try {
                $intent = self::client()->paymentIntents->retrieve($pi, [], ['stripe_account' => $invoice->facility->stripe_connect_id]);
                $method = in_array('us_bank_account', (array) $intent->payment_method_types, true) && count((array) $intent->payment_method_types) === 1 ? 'bank' : 'card';
            } catch (\Throwable) {
            }
        }
        $invoice->markPaid($method, (int) $session->amount_total, $pi);
    }
}
