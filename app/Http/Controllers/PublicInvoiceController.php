<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\StripeConnect;
use Illuminate\Http\Request;

/**
 * The page a family opens from the invoice email. The link holds a long
 * random code, so no sign-in is needed; it shows only the bill.
 */
class PublicInvoiceController extends Controller
{
    private function find(string $token): Invoice
    {
        abort_unless(strlen($token) >= 40, 404);

        return Invoice::with('facility')->where('public_token', $token)->where('status', '!=', 'draft')->firstOrFail();
    }

    public function show(Request $request, string $token)
    {
        $invoice = $this->find($token);

        // Coming back from Stripe Checkout: confirm the payment with Stripe.
        if ($request->filled('session_id') && $invoice->status !== 'paid' && $invoice->facility?->stripe_connect_id
            && hash_equals((string) $invoice->stripe_checkout_session_id, (string) $request->input('session_id'))) {
            try {
                $session = StripeConnect::client()->checkout->sessions->retrieve(
                    $invoice->stripe_checkout_session_id, [], ['stripe_account' => $invoice->facility->stripe_connect_id]);
                StripeConnect::applySession($invoice, $session);
                $invoice->refresh();
                if ($invoice->status !== 'paid' && ($session->status ?? null) === 'complete') {
                    session()->flash('processing', true);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->view('invoices.public', ['invoice' => $invoice])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function checkout(string $token)
    {
        $invoice = $this->find($token);
        abort_if($invoice->status !== 'sent' || $invoice->balanceCents() <= 0, 403, 'This invoice cannot be paid online.');
        abort_unless($invoice->facility?->stripe_connect_ready, 403, 'This home does not take online payments yet.');

        try {
            return redirect()->away(StripeConnect::checkoutUrl($invoice));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('invoices.public', $token)->with('error', 'Online payment is not available right now. Please try again later.');
        }
    }

    public function pdf(string $token)
    {
        $invoice = $this->find($token);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.pdf', ['invoice' => $invoice])
            ->download("invoice-{$invoice->number}.pdf");
    }
}
