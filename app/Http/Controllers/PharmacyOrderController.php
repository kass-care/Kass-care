<?php

namespace App\Http\Controllers;

use App\Mail\PharmacyPrescriptionMail;
use App\Models\Client;
use App\Models\PharmacyOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PharmacyOrderController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        $baseQuery = PharmacyOrder::with(['client', 'provider'])
            ->when($facilityId, function ($query) use ($facilityId) {
                $query->whereHas('client', function ($clientQuery) use ($facilityId) {
                    $clientQuery->where('facility_id', $facilityId);
                });
            });

        $orders = (clone $baseQuery)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->whereLike('medication_name', "%{$search}%")
                        ->orWhereLike('pharmacy_name', "%{$search}%")
                        ->orWhereLike('pharmacy_email', "%{$search}%")
                        ->orWhereHas('client', function ($clientQuery) use ($search) {
                            $clientQuery->whereLike('name', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'sent' => (clone $baseQuery)->where('status', 'sent')->count(),
            'filled' => (clone $baseQuery)->where('status', 'filled')->count(),
            'delivered' => (clone $baseQuery)->where('status', 'delivered')->count(),
        ];

        return view('provider.pharmacy.index', compact('orders', 'stats'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();

        $facilityIds = DB::table('facility_provider')
            ->where('provider_id', $user->id)
            ->pluck('facility_id')
            ->toArray();

        if ($user->facility_id && !in_array($user->facility_id, $facilityIds)) {
            $facilityIds[] = $user->facility_id;
        }

        $clients = Client::query()
            ->when(!empty($facilityIds), function ($query) use ($facilityIds) {
                $query->whereIn('facility_id', $facilityIds);
            })
            ->orderBy('name')
            ->get();

        $selectedClientId = $request->get('client_id');
        $mode = $request->get('mode');

        return view('provider.pharmacy.create', compact(
            'clients',
            'selectedClientId',
            'mode'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id'       => ['required', 'exists:clients,id'],
            'medication_name' => ['required', 'string', 'max:255'],
            'dosage'          => ['nullable', 'string', 'max:255'],
            'frequency'       => ['nullable', 'string', 'max:255'],
            'quantity'        => ['nullable', 'numeric'],
            'refills'         => ['nullable', 'numeric'],
            'pharmacy_name'   => ['nullable', 'string', 'max:255'],
            'pharmacy_phone'  => ['nullable', 'string', 'max:255'],
            'pharmacy_fax'    => ['nullable', 'string', 'max:255'],
            'pharmacy_email'  => ['required', 'email', 'max:255'],
            'instructions'    => ['nullable', 'string'],
        ]);

        $clientFacility = \App\Models\Client::withoutGlobalScopes()->whereKey($request->client_id)->value('facility_id');
        abort_unless(\App\Support\Tenant::mayAccess(auth()->user(), $clientFacility), 403);

        $order = PharmacyOrder::create([
            'client_id'       => $request->client_id,
            'provider_id'     => Auth::id(),
            'medication_name' => $request->medication_name,
            'dosage'          => $request->dosage,
            'frequency'       => $request->frequency,
            'quantity'        => $request->quantity,
            'refills'         => $request->refills,
            'pharmacy_name'   => $request->pharmacy_name,
            'pharmacy_phone'  => $request->pharmacy_phone,
            'pharmacy_fax'    => $request->pharmacy_fax,
            'pharmacy_email'  => $request->pharmacy_email,
            'instructions'    => $request->instructions,
            'status'          => 'pending',
            'prescribed_at'   => now(),
        ]);

        return redirect()
            ->route('provider.pharmacy.show', $order)
            ->with('success', 'Prescription created successfully!');
    }

    public function show(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load(['client', 'provider']);

        return view('provider.pharmacy.show', compact('order'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', 'in:pending,sent,filled,delivered,cancelled'],
        ]);

        $order = PharmacyOrder::findOrFail($id);
        $this->authorizeOrder($order);
        $order->update([
            'status' => $request->status,
        ]);

        return back()->with('success', 'Prescription status updated successfully!');
    }

    public function downloadPdf(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load(['client', 'provider']);

        $pdf = Pdf::loadView('provider.pharmacy.pdf', compact('order'));

        return $pdf->download('prescription-' . $order->id . '.pdf');
    }
    public function downloadPremiumPdf(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        $order->load(['client', 'provider']);

        $pdf = Pdf::loadView('provider.pharmacy.premium-pdf', compact('order'));

        return $pdf->download('kasscare-premium-prescription-' . $order->id . '.pdf');
    }

    public function emailPrescription(PharmacyOrder $order)
    {
        $this->authorizeOrder($order);
        if (!$order->pharmacy_email) {
            return back()->with('error', 'No pharmacy email saved for this prescription.');
        }

        $order->load(['client', 'provider']);

        Mail::to($order->pharmacy_email)->send(new PharmacyPrescriptionMail($order));

        $order->update([
            'status' => 'sent',
        ]);

        return back()->with('success', 'Prescription emailed successfully and marked as sent!');
    }

    /** Only people working with this resident's home may see or change the order. */
    private function authorizeOrder(PharmacyOrder $order): void
    {
        $facilityId = \App\Models\Client::withoutGlobalScopes()->whereKey($order->client_id)->value('facility_id');
        abort_unless(\App\Support\Tenant::mayAccess(auth()->user(), $facilityId), 404);
    }
}
