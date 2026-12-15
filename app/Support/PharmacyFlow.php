<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\Client;
use App\Models\Facility;
use App\Models\PharmacyOrder;
use App\Models\PharmacyOrderEvent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The pharmacy order journey: home ⇄ provider ⇄ pharmacy.
 * Every step goes on the order's timeline and tells the people who must act next.
 * Emails never carry the resident's name or medicine: only a sign-in link.
 */
class PharmacyFlow
{
    public static function log(PharmacyOrder $order, string $event, string $actor, ?string $note = null, ?User $user = null, ?string $actorName = null): PharmacyOrderEvent
    {
        $user ??= auth()->user();

        return PharmacyOrderEvent::create([
            'pharmacy_order_id' => $order->id,
            'facility_id' => $order->facility_id,
            'actor' => $actor,
            'user_id' => $actor === 'pharmacy' ? null : $user?->id,
            'actor_name' => $actorName ?? ($actor === 'pharmacy' ? ($order->pharmacy_name ?: 'Pharmacy') : $user?->name),
            'event' => $event,
            'note' => $note ? Str::limit(trim($note), 2000) : null,
        ]);
    }

    /** In-app alert for the home (owners and providers of that home see it) plus a name-free email. */
    public static function notify(PharmacyOrder $order, string $headline, array $to = ['home', 'provider'], string $severity = 'medium'): void
    {
        try {
            $client = Client::withoutGlobalScopes()->find($order->client_id);
            Alert::withoutGlobalScopes()->forceCreate([
                'organization_id' => Facility::whereKey($order->facility_id)->value('organization_id') ?: 1,
                'facility_id' => $order->facility_id,
                'client_id' => $order->client_id,
                'provider_id' => $order->provider_id,
                'type' => 'pharmacy',
                'severity' => $severity,
                'title' => "Pharmacy {$order->rxNumber()}: {$headline}",
                'message' => trim(($client?->name ? $client->name . ' — ' : '') . $order->medication_name . ' ' . $order->dosage) . '. Open Pharmacy to see the details.',
                'resolved' => false,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        $emails = collect();
        if (in_array('provider', $to, true) && $order->provider_id) {
            $emails->push(['email' => User::whereKey($order->provider_id)->value('email'), 'url' => self::staffUrl($order, 'provider')]);
        }
        if (in_array('home', $to, true)) {
            User::where('facility_id', $order->facility_id)->where('role', 'admin')->pluck('email')
                ->each(fn ($e) => $emails->push(['email' => $e, 'url' => self::staffUrl($order, 'facility')]));
        }
        $me = auth()->user()?->email;
        foreach ($emails->filter(fn ($e) => $e['email'] && $e['email'] !== $me)->unique('email') as $e) {
            self::mail($e['email'], 'KassCare: pharmacy update ' . $order->rxNumber(),
                "There is an update on pharmacy order {$order->rxNumber()} in KassCare.\n\n"
                . "Sign in to see it: {$e['url']}\n\n"
                . "For privacy, details are only shown after you sign in.\n— KassCare");
        }
    }

    public static function staffUrl(PharmacyOrder $order, string $side): string
    {
        try {
            return route($side . '.pharmacy.show', $order->id);
        } catch (\Throwable) {
            return url('/login');
        }
    }

    /** Make (or renew) the pharmacy's secure link. */
    public static function issueLink(PharmacyOrder $order): string
    {
        if (! $order->public_token || ! $order->token_expires_at || $order->token_expires_at->isPast()) {
            $order->forceFill(['public_token' => Str::random(48)]);
        }
        $order->forceFill(['token_expires_at' => now()->addDays((int) config('pharmacy.link_days', 21))])->save();

        return route('pharmacy.portal', $order->public_token);
    }

    /** Send to the pharmacy: by secure email link, or record that it was faxed, printed or phoned. */
    public static function send(PharmacyOrder $order, string $via, ?string $note = null): void
    {
        $link = self::issueLink($order);
        $resent = (bool) $order->sent_at;
        $order->forceFill(['status' => 'sent', 'sent_at' => now(), 'sent_via' => $via, 'problem' => null])->save();

        if ($via === 'email' && $order->pharmacy_email) {
            $from = Facility::whereKey($order->facility_id)->value('name') ?: 'A care home';
            self::mail($order->pharmacy_email, 'Prescription order ' . $order->rxNumber() . ' from ' . $from,
                "{$from} has sent you a pharmacy order ({$order->rxNumber()}) through KassCare.\n\n"
                . "Open it here (secure link, works for " . config('pharmacy.link_days', 21) . " days):\n{$link}\n\n"
                . "On that page you can see the order, print it, mark it received, filled or delivered, report a problem, and send a message to the home and the provider.\n\n"
                . "For privacy, patient details are not included in this email.\n— KassCare");
        }

        self::log($order, $resent ? 'resent' : 'sent', auth()->user()?->role === 'provider' ? 'provider' : 'home',
            trim(config('pharmacy.sent_via.' . $via, 'By ' . $via) . ($note ? ' — ' . $note : '')));
    }

    private static function mail(string $to, string $subject, string $body): void
    {
        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
