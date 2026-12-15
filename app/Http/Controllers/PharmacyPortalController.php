<?php

namespace App\Http\Controllers;

use App\Models\PharmacyOrder;
use App\Support\PharmacyFlow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The pharmacy's page: no account needed. A long secret link (it expires) lets the
 * pharmacist read the order, print it and answer: received, filled, delivered,
 * a problem, or a message. Every visit and answer is written on the timeline.
 */
class PharmacyPortalController extends Controller
{
    private function order(string $token): PharmacyOrder
    {
        abort_unless(strlen($token) >= 40, 404);
        $order = PharmacyOrder::where('public_token', $token)->firstOrFail();
        abort_if(! $order->token_expires_at || $order->token_expires_at->isPast(), 410, 'This link has expired. Please ask the home or provider to send it again.');

        return $order;
    }

    public function show(string $token)
    {
        $order = $this->order($token)->load(['client', 'provider', 'events']);
        if (! $order->pharmacy_seen_at) {
            $order->forceFill(['pharmacy_seen_at' => now()])->save();
            PharmacyFlow::log($order, 'seen', 'pharmacy');
        }
        $facility = \App\Models\Facility::find($order->facility_id);

        return response()->view('pharmacy.portal', compact('order', 'facility', 'token'))
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    public function act(Request $request, string $token)
    {
        $order = $this->order($token);
        abort_unless(in_array($order->status, ['sent', 'received', 'problem', 'filled', 'delivered'], true), 403, 'This order is closed.');
        $data = $request->validate([
            'action' => ['required', Rule::in(['received', 'filled', 'delivered', 'problem', 'note'])],
            'problem' => ['required_if:action,problem', 'nullable', Rule::in(array_keys(config('pharmacy.problems')))],
            'note' => ['required_if:action,note', 'nullable', 'string', 'max:2000'],
            'pharmacist' => ['required', 'string', 'max:120'],
        ], ['pharmacist.required' => 'Please type your name so the home knows who answered.']);

        $name = trim($data['pharmacist']) . ($order->pharmacy_name ? ' (' . $order->pharmacy_name . ')' : '');
        $note = $data['note'] ?? null;
        switch ($data['action']) {
            case 'received':
                $order->forceFill(['status' => 'received', 'problem' => null])->save();
                PharmacyFlow::log($order, 'received', 'pharmacy', $note, null, $name);
                PharmacyFlow::notify($order, 'the pharmacy received the order', ['home', 'provider'], 'low');
                break;
            case 'filled':
                $order->forceFill(['status' => 'filled', 'filled_at' => now(), 'problem' => null])->save();
                PharmacyFlow::log($order, 'filled', 'pharmacy', $note, null, $name);
                PharmacyFlow::notify($order, 'filled and ready', ['home'], 'low');
                break;
            case 'delivered':
                $order->forceFill(['status' => 'delivered', 'delivered_at' => now(), 'filled_at' => $order->filled_at ?? now(), 'problem' => null])->save();
                PharmacyFlow::log($order, 'delivered', 'pharmacy', $note, null, $name);
                PharmacyFlow::notify($order, 'delivered — please check it in', ['home']);
                break;
            case 'problem':
                $label = config('pharmacy.problems.' . $data['problem']);
                $order->forceFill(['status' => 'problem', 'problem' => $data['problem']])->save();
                PharmacyFlow::log($order, 'problem', 'pharmacy', trim($label . ($note ? ' — ' . $note : '')), null, $name);
                PharmacyFlow::notify($order, 'problem: ' . strtolower($label), ['home', 'provider'], 'high');
                break;
            case 'note':
                PharmacyFlow::log($order, 'note', 'pharmacy', $note, null, $name);
                PharmacyFlow::notify($order, 'new message from the pharmacy', ['home', 'provider'], 'low');
                break;
        }

        return redirect()->route('pharmacy.portal', $token)->with('success', 'Thank you. The home and the provider can see your update.');
    }

    public function pdf(string $token)
    {
        $order = $this->order($token)->load(['client', 'provider']);

        return Pdf::loadView('pharmacy.pdf', ['order' => $order])->setPaper('letter')->download($order->rxNumber() . '.pdf');
    }
}
