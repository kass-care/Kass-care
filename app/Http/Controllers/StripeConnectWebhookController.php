<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\StripeConnect;
use Illuminate\Http\Request;
use Stripe\Webhook;

/**
 * Stripe tells KassCare when a family's payment to a home finishes,
 * including bank (ACH) payments that take a few days. Set this endpoint in
 * Stripe as a "Connected accounts" webhook and put its signing secret in
 * STRIPE_CONNECT_WEBHOOK_SECRET.
 */
class StripeConnectWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = config('services.stripe.connect_webhook');
        if (! $secret) {
            return response('not configured', 200);
        }
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (\Throwable) {
            return response('bad signature', 400);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $session = $event->data->object;
            $invoice = Invoice::with('facility')->find((int) ($session->metadata->kasscare_invoice_id ?? 0));
            if ($invoice && $invoice->facility?->stripe_connect_id === ($event->account ?? null)) {
                StripeConnect::applySession($invoice, $session);
            }
        }

        if ($event->type === 'account.updated') {
            $account = $event->data->object;
            \App\Models\Facility::where('stripe_connect_id', $account->id)->update(['stripe_connect_ready' => (bool) $account->charges_enabled]);
        }

        return response('ok', 200);
    }
}
