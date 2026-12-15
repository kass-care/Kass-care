<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Medication;
use App\Models\Pharmacy;
use App\Models\PharmacyOrder;
use App\Support\MedStock;
use App\Support\PharmacyFlow;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pharmacy center, shared by providers (/provider/pharmacy) and home owners (/facility/pharmacy).
 * Providers write and sign prescriptions; homes request refills and confirm deliveries;
 * the pharmacy answers on its own secure page (PharmacyPortalController).
 */
class PharmacyOrderController extends Controller
{
    /* ---------- who and where ---------- */

    private function side(): string
    {
        return str_starts_with((string) request()->route()?->getName(), 'provider.') ? 'provider' : 'facility';
    }

    private function isProvider(): bool
    {
        return $this->side() === 'provider';
    }

    /** Homes this person may work with on this page. */
    private function facilityIds(): array
    {
        $user = auth()->user();
        if ($selected = Tenant::selectedFacilityId($user)) {
            return [$selected];
        }
        if ($this->isProvider()) {
            return Tenant::allowedFacilityIds($user) ?? \App\Models\Facility::pluck('id')->all();
        }
        abort(403, 'Please choose a facility first.');
    }

    private function order($id): PharmacyOrder
    {
        $order = PharmacyOrder::findOrFail($id);
        $facilityId = $order->facility_id ?: Client::withoutGlobalScopes()->whereKey($order->client_id)->value('facility_id');
        abort_unless($facilityId && Tenant::mayAccess(auth()->user(), $facilityId), 404);
        if (! $order->facility_id) {
            $order->forceFill(['facility_id' => $facilityId])->save();
        }

        return $order;
    }

    private function residents(): Collection
    {
        return Client::withoutGlobalScopes()->current()->whereIn('facility_id', $this->facilityIds())->orderBy('name')->get();
    }

    private function r(string $name, $params = []): string
    {
        return route($this->side() . '.pharmacy.' . $name, $params);
    }

    /* ---------- pages ---------- */

    public function index(Request $request)
    {
        $ids = $this->facilityIds();
        $base = PharmacyOrder::with(['client', 'provider'])->whereIn('facility_id', $ids);
        $who = $this->isProvider() ? 'provider' : 'home';
        $mine = collect(config('pharmacy.statuses'))->filter(fn ($s) => $s['who'] === $who)->keys()->push('problem')->unique()->values()->all();

        $tab = $request->input('tab', 'action');
        $orders = (clone $base)
            ->when($tab === 'action', fn ($q) => $q->whereIn('status', $mine))
            ->when($tab === 'open', fn ($q) => $q->whereNotIn('status', ['completed', 'cancelled', 'declined']))
            ->when($tab === 'done', fn ($q) => $q->whereIn('status', ['completed', 'cancelled', 'declined']))
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->input('q')) . '%';
                $q->where(fn ($w) => $w->where('medication_name', 'ilike', $s)->orWhere('pharmacy_name', 'ilike', $s)
                    ->orWhereIn('client_id', Client::withoutGlobalScopes()->where('name', 'ilike', $s)->select('id')));
            })
            ->orderByRaw("CASE WHEN status = 'problem' THEN 0 ELSE 1 END")->latest('updated_at')
            ->paginate(20)->withQueryString();

        $count = fn ($statuses) => (clone $base)->whereIn('status', (array) $statuses)->count();
        $stats = [
            'action' => $count($mine),
            'problem' => $count('problem'),
            'at_pharmacy' => $count(['sent', 'received', 'filled']),
            'done_week' => (clone $base)->where('status', 'completed')->where('completed_at', '>=', now()->subDays(7))->count(),
        ];
        $side = $this->side();

        return view('pharmacy.index', compact('orders', 'stats', 'tab', 'side'));
    }

    public function create(Request $request)
    {
        $residents = $this->residents();
        $clientId = (int) $request->input('client_id');
        $med = $request->filled('medication_id') ? Medication::find($request->input('medication_id')) : null;
        if ($med && ! $residents->contains('id', $med->client_id)) {
            $med = null;
        }
        $clientId = $med?->client_id ?: $clientId;
        $client = $residents->firstWhere('id', $clientId);
        $meds = $client ? Medication::where('client_id', $client->id)->where('status', 'active')->orderBy('medication_name')->get() : collect();
        $pharmacies = Pharmacy::whereIn('facility_id', $this->facilityIds())->orderByDesc('is_default')->orderBy('name')->get();
        $mode = in_array($request->input('mode'), array_keys(config('pharmacy.order_types')), true) ? $request->input('mode') : ($med ? 'refill' : 'new');
        $side = $this->side();
        $hasProvider = $client ? $this->homeHasProvider($client->facility_id) : true;

        return view('pharmacy.create', compact('residents', 'client', 'meds', 'med', 'pharmacies', 'mode', 'side', 'hasProvider'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $client = Client::withoutGlobalScopes()->findOrFail($data['client_id']);
        abort_unless(in_array((int) $client->facility_id, $this->facilityIds(), true), 404);
        $med = $this->linkedMedication($data, $client);

        $order = new PharmacyOrder;
        $this->fill($order, $data, $client, $med);
        $order->facility_id = $client->facility_id;
        $order->order_type = $data['order_type'];
        $order->prescribed_at = now();

        if ($this->isProvider()) {
            $order->provider_id = auth()->id();
            $order->route_to = 'pharmacy';
            $order->status = 'pending';
            $order->forceFill(['signed_at' => now(), 'signed_name' => auth()->user()->name])->save();
            PharmacyFlow::log($order, 'created', 'provider', $data['request_note'] ?? null);
            PharmacyFlow::log($order, 'signed', 'provider');
            if ($order->order_type === 'discontinue') {
                $this->stopMedication($order);
            }
        } else {
            $toProvider = ($data['route_to'] ?? 'provider') === 'provider' || $data['order_type'] !== 'refill';
            if ($toProvider && ! $this->homeHasProvider($client->facility_id)) {
                return back()->withInput()->withErrors(['route_to' => 'This home has no KassCare provider yet, so a new medicine or dose change must come from the doctor. You can still ask the pharmacy for a refill.']);
            }
            $order->requested_by = auth()->id();
            $order->route_to = $toProvider ? 'provider' : 'pharmacy';
            $order->provider_id = $toProvider ? $this->homeProviderId($client) : null;
            $order->status = $toProvider ? 'requested' : 'pending';
            $order->save();
            PharmacyFlow::log($order, 'requested', 'home', $data['request_note'] ?? null);
            if ($toProvider) {
                PharmacyFlow::notify($order, 'the home asks for ' . strtolower(config('pharmacy.order_types.' . $order->order_type)), ['provider']);
            } else {
                if (! $order->pharmacy_email) {
                    return redirect($this->r('show', $order->id))->with('success', 'Saved. Add the pharmacy email, or fax/phone the refill and mark it sent.');
                }
                PharmacyFlow::send($order, 'email');
            }
        }

        return redirect($this->r('show', $order->id))->with('success', $this->isProvider()
            ? 'Prescription signed. Now send it to the pharmacy.'
            : ($order->status === 'sent' ? 'Refill request sent to the pharmacy.' : 'Request sent to the provider.'));
    }

    public function show($id)
    {
        $order = $this->order($id)->load(['client', 'provider', 'requester', 'medication', 'events']);
        $side = $this->side();
        $pharmacies = Pharmacy::where('facility_id', $order->facility_id)->orderByDesc('is_default')->orderBy('name')->get();
        $link = $order->public_token && $order->token_expires_at?->isFuture() ? route('pharmacy.portal', $order->public_token) : null;

        return view('pharmacy.show', compact('order', 'side', 'pharmacies', 'link'));
    }

    public function edit($id)
    {
        abort_unless($this->isProvider(), 403);
        $order = $this->order($id);
        abort_unless(in_array($order->status, ['requested', 'pending', 'problem'], true), 403, 'This order can no longer be changed.');
        $client = Client::withoutGlobalScopes()->find($order->client_id);
        $residents = collect([$client]);
        $meds = Medication::where('client_id', $client->id)->where('status', 'active')->orderBy('medication_name')->get();
        $med = $order->medication;
        $pharmacies = Pharmacy::where('facility_id', $order->facility_id)->orderByDesc('is_default')->orderBy('name')->get();
        $mode = $order->order_type;
        $side = 'provider';
        $hasProvider = true;

        return view('pharmacy.create', compact('order', 'residents', 'client', 'meds', 'med', 'pharmacies', 'mode', 'side', 'hasProvider'));
    }

    /** Provider reviews (and signs) a request or fixes a problem. */
    public function update(Request $request, $id)
    {
        abort_unless($this->isProvider(), 403);
        $order = $this->order($id);
        abort_unless(in_array($order->status, ['requested', 'pending', 'problem'], true), 403);
        $data = $this->validated($request, false);
        $client = Client::withoutGlobalScopes()->find($order->client_id);
        $med = $this->linkedMedication($data + ['order_type' => $order->order_type], $client);
        $wasRequest = $order->status === 'requested';
        $this->fill($order, $data, $client, $med);
        $order->provider_id = auth()->id();
        $order->status = 'pending';
        $order->forceFill(['signed_at' => now(), 'signed_name' => auth()->user()->name, 'problem' => null])->save();
        PharmacyFlow::log($order, $wasRequest ? 'approved' : 'signed', 'provider', $data['request_note'] ?? null);
        if ($order->order_type === 'discontinue') {
            $this->stopMedication($order);
        }
        if ($wasRequest) {
            PharmacyFlow::notify($order, 'the provider approved your request', ['home']);
        }

        return redirect($this->r('show', $order->id))->with('success', 'Signed. Now send it to the pharmacy.');
    }

    public function decline(Request $request, $id)
    {
        abort_unless($this->isProvider(), 403);
        $order = $this->order($id);
        abort_unless($order->status === 'requested', 403);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $order->forceFill(['status' => 'declined', 'closed_reason' => $reason, 'provider_id' => auth()->id()])->save();
        PharmacyFlow::log($order, 'declined', 'provider', $reason);
        PharmacyFlow::notify($order, 'the provider declined the request', ['home']);

        return back()->with('success', 'Request declined. The home has been told why.');
    }

    public function send(Request $request, $id)
    {
        $order = $this->order($id);
        $data = $request->validate([
            'via' => ['required', Rule::in(array_keys(config('pharmacy.sent_via')))],
            'pharmacy_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $mayResend = in_array($order->status, ['sent', 'received', 'problem'], true);
        if ($this->isProvider()) {
            abort_unless($order->status === 'pending' || $mayResend, 403);
            abort_unless($order->signed_at, 403, 'Sign the prescription first.');
        } else {
            // Homes send refill requests straight to the pharmacy; prescriptions are sent by the provider.
            abort_unless($order->route_to === 'pharmacy' && $order->order_type === 'refill' && ($order->status === 'pending' || $mayResend), 403);
        }
        if ($order->is_controlled && $this->isProvider() && in_array($data['via'], ['email', 'phone'], true)) {
            return back()->withErrors(['via' => 'Controlled medicines need an e-prescribing system with controlled-substance approval (EPCS) or a signed paper prescription. Use "e-prescribing" or "printed and signed".']);
        }
        if (! empty($data['pharmacy_id'])) {
            $ph = Pharmacy::where('facility_id', $order->facility_id)->findOrFail($data['pharmacy_id']);
            $order->forceFill(['pharmacy_id' => $ph->id, 'pharmacy_name' => $ph->name, 'pharmacy_email' => $ph->email,
                'pharmacy_phone' => $ph->phone, 'pharmacy_fax' => $ph->fax])->save();
        }
        if ($data['via'] === 'email' && ! $order->pharmacy_email) {
            return back()->withErrors(['via' => 'This pharmacy has no email. Add it to the pharmacy list, or fax the PDF and choose "Faxed".']);
        }

        PharmacyFlow::send($order, $data['via'], $data['note'] ?? null);
        PharmacyFlow::notify($order, 'sent to ' . ($order->pharmacy_name ?: 'the pharmacy'), [$this->isProvider() ? 'home' : 'provider'], 'low');

        return back()->with('success', $data['via'] === 'email'
            ? 'Sent. The pharmacy got a secure link and can answer you here.'
            : 'Marked as sent. Share the pharmacy link below so they can update the order.');
    }

    public function note(Request $request, $id)
    {
        $order = $this->order($id);
        $note = $request->validate(['note' => ['required', 'string', 'max:2000']])['note'];
        PharmacyFlow::log($order, 'note', $this->isProvider() ? 'provider' : 'home', $note);
        PharmacyFlow::notify($order, 'new message from the ' . ($this->isProvider() ? 'provider' : 'home'), [$this->isProvider() ? 'home' : 'provider'], 'low');

        return back()->with('success', 'Message added. The pharmacy sees it on its page too.');
    }

    /** The home confirms the medicine arrived: stock goes up, and a new medicine goes onto the eMAR. */
    public function receive(Request $request, $id)
    {
        abort_if($this->isProvider(), 403);
        $order = $this->order($id);
        abort_unless(in_array($order->status, ['sent', 'received', 'filled', 'delivered', 'problem'], true), 403);
        $data = $request->validate([
            'quantity' => [$order->order_type === 'discontinue' ? 'nullable' : 'required', 'nullable', 'integer', 'min:0', 'max:100000'],
            'emar_times' => ['nullable', 'array'],
            'emar_times.*' => [Rule::in(['Morning', 'Noon', 'Evening', 'Bedtime', 'PRN'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $qty = (int) ($data['quantity'] ?? 0);

        DB::transaction(function () use ($order, $data, $qty) {
            $med = $order->medication_id ? Medication::find($order->medication_id) : null;
            if (! $med && in_array($order->order_type, ['new', 'change'], true)) {
                $med = Medication::create([
                    'client_id' => $order->client_id,
                    'medication_name' => $order->medication_name,
                    'dose' => $order->dosage,
                    'frequency' => $order->frequency,
                    'route' => $order->route,
                    'instructions' => $order->instructions,
                    'is_prn' => $order->is_prn,
                    'is_controlled' => $order->is_controlled,
                    'emar_times' => $order->is_prn ? ['PRN'] : ($data['emar_times'] ?? ['Morning']),
                    'prescribed_by' => $order->provider_id ?: auth()->id(),
                    'approval_status' => $order->provider_id ? 'approved' : 'pending',
                    'approved_by' => $order->provider_id,
                    'approved_at' => $order->provider_id ? now() : null,
                    'status' => $order->provider_id ? 'active' : 'pending',
                    'start_date' => now(config('app.local_timezone'))->toDateString(),
                ]);
                $order->medication_id = $med->id;
                PharmacyFlow::log($order, 'note', 'system', 'Added to the eMAR so caregivers can give it.');
            } elseif ($med && $order->order_type === 'change') {
                $med->forceFill(array_filter(['dose' => $order->dosage, 'frequency' => $order->frequency, 'route' => $order->route,
                    'instructions' => $order->instructions]))->save();
                PharmacyFlow::log($order, 'note', 'system', 'eMAR updated with the new dose.');
            }
            if ($med && $qty > 0) {
                MedStock::record($med, 'received', $qty, ['note' => 'From pharmacy order ' . $order->rxNumber()]);
            }
            $order->forceFill(['status' => 'completed', 'completed_at' => now(), 'quantity_received' => $qty ?: null,
                'received_by' => auth()->id(), 'delivered_at' => $order->delivered_at ?? now()])->save();
            PharmacyFlow::log($order, 'completed', 'home', trim(($qty ? "{$qty} received. " : '') . ($data['note'] ?? '')) ?: null);
        });
        PharmacyFlow::notify($order, 'received at the home', ['provider'], 'low');

        return back()->with('success', 'Received. Medicine stock and the eMAR are up to date.');
    }

    public function cancel(Request $request, $id)
    {
        $order = $this->order($id);
        abort_unless($order->isOpen(), 403);
        abort_if(! $this->isProvider() && $order->signed_at && $order->route_to === 'provider' && $order->status !== 'requested', 403,
            'Ask the provider to cancel a signed prescription.');
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $order->forceFill(['status' => 'cancelled', 'closed_reason' => $reason])->save();
        PharmacyFlow::log($order, 'cancelled', $this->isProvider() ? 'provider' : 'home', $reason);
        PharmacyFlow::notify($order, 'cancelled', [$this->isProvider() ? 'home' : 'provider'], 'low');

        return back()->with('success', 'Order cancelled. The pharmacy page shows it as cancelled.');
    }

    public function pdf($id)
    {
        $order = $this->order($id)->load(['client', 'provider']);
        \App\Services\AuditLogger::log(action: 'pharmacy_order_printed', description: 'Printed ' . $order->rxNumber(),
            targetType: 'pharmacy_order', targetId: $order->id, clientId: $order->client_id);

        return Pdf::loadView('pharmacy.pdf', ['order' => $order])->setPaper('letter')->download($order->rxNumber() . '.pdf');
    }

    /* ---------- helpers ---------- */

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'client_id' => [$creating ? 'required' : 'nullable', 'integer'],
            'order_type' => [$creating ? 'required' : 'nullable', Rule::in(array_keys(config('pharmacy.order_types')))],
            'route_to' => ['nullable', Rule::in(['provider', 'pharmacy'])],
            'medication_id' => ['nullable', 'integer'],
            'medication_name' => ['required', 'string', 'max:255'],
            'dosage' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:100'],
            'frequency' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'days_supply' => ['nullable', 'integer', 'min:1', 'max:365'],
            'refills' => ['nullable', 'integer', 'min:0', 'max:11'],
            'indication' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_prn' => ['nullable', 'boolean'],
            'is_controlled' => ['nullable', 'boolean'],
            'dispense_as_written' => ['nullable', 'boolean'],
            'pharmacy_id' => ['nullable', 'integer'],
            'pharmacy_name' => ['nullable', 'string', 'max:255'],
            'pharmacy_phone' => ['nullable', 'string', 'max:50'],
            'pharmacy_fax' => ['nullable', 'string', 'max:50'],
            'pharmacy_email' => ['nullable', 'email', 'max:255'],
            'request_note' => ['nullable', 'string', 'max:2000'],
            'sign' => [$this->isProvider() ? 'accepted' : 'nullable'],
        ], ['sign.accepted' => 'Tick the box to sign the prescription.']);
    }

    private function linkedMedication(array $data, Client $client): ?Medication
    {
        if (empty($data['medication_id'])) {
            return null;
        }

        return Medication::where('client_id', $client->id)->findOrFail($data['medication_id']);
    }

    private function fill(PharmacyOrder $order, array $data, Client $client, ?Medication $med): void
    {
        $pharmacy = ! empty($data['pharmacy_id']) ? Pharmacy::where('facility_id', $client->facility_id)->find($data['pharmacy_id']) : null;
        if (! $pharmacy && empty($data['pharmacy_name']) && ! $order->pharmacy_name) {
            $pharmacy = Pharmacy::where('facility_id', $client->facility_id)->orderByDesc('is_default')->first();
        }
        $order->fill([
            'client_id' => $client->id,
            'medication_id' => $med?->id,
            'medication_name' => $data['medication_name'],
            'dosage' => $data['dosage'] ?? null,
            'route' => $data['route'] ?? null,
            'frequency' => $data['frequency'] ?? null,
            'quantity' => $data['quantity'] ?? null,
            'days_supply' => $data['days_supply'] ?? null,
            'refills' => (int) ($data['refills'] ?? 0),
            'indication' => $data['indication'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'is_prn' => (bool) ($data['is_prn'] ?? false),
            'is_controlled' => (bool) ($data['is_controlled'] ?? ($med?->is_controlled ?? false)),
            'dispense_as_written' => (bool) ($data['dispense_as_written'] ?? false),
            'allergies' => trim((string) $client->allergies) ?: 'No known allergies recorded',
            'request_note' => $order->request_note ?? ($data['request_note'] ?? null),
            'pharmacy_id' => $pharmacy?->id ?? $order->pharmacy_id,
            'pharmacy_name' => $pharmacy?->name ?? ($data['pharmacy_name'] ?? $order->pharmacy_name ?? $client->pharmacy),
            'pharmacy_phone' => $pharmacy?->phone ?? ($data['pharmacy_phone'] ?? $order->pharmacy_phone),
            'pharmacy_fax' => $pharmacy?->fax ?? ($data['pharmacy_fax'] ?? $order->pharmacy_fax),
            'pharmacy_email' => $pharmacy?->email ?? ($data['pharmacy_email'] ?? $order->pharmacy_email),
        ]);
    }

    private function stopMedication(PharmacyOrder $order): void
    {
        if ($order->medication_id && ($med = Medication::find($order->medication_id)) && $med->status === 'active') {
            $med->forceFill(['status' => 'discontinued', 'end_date' => now(config('app.local_timezone'))->toDateString(),
                'provider_note' => 'Stopped by ' . auth()->user()->name . ' (' . $order->rxNumber() . ')'])->save();
            PharmacyFlow::log($order, 'stopped', 'provider');
            PharmacyFlow::notify($order, 'medicine stopped — caregivers will no longer see it on the eMAR', ['home'], 'high');
        }
    }

    private function homeHasProvider($facilityId): bool
    {
        return DB::table('facility_provider')->where('facility_id', $facilityId)->exists()
            || \App\Models\Facility::whereKey($facilityId)->whereNotNull('provider_id')->exists();
    }

    private function homeProviderId(Client $client): ?int
    {
        return $client->provider_id
            ?: \App\Models\Facility::whereKey($client->facility_id)->value('provider_id')
            ?: DB::table('facility_provider')->where('facility_id', $client->facility_id)->value('provider_id');
    }
}
