<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\EmarAdministration;
use App\Models\Medication;
use App\Support\MedStock;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * For the owner: medicine on hand, refills due, controlled-medicine counts
 * and log, and how well as-needed (PRN) doses work.
 */
class MedicationStockController extends Controller
{
    private function facilityId(): int
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return $id;
    }

    private function med(int $facilityId, $id): Medication
    {
        $med = Medication::findOrFail($id);
        abort_unless(Client::withoutGlobalScopes()->where('facility_id', $facilityId)->whereKey($med->client_id)->exists(), 404);

        return $med;
    }

    public function index()
    {
        $facilityId = $this->facilityId();
        $clients = Client::withoutGlobalScopes()->where('facility_id', $facilityId)->orderBy('name')->pluck('name', 'id');
        $meds = Medication::whereIn('client_id', $clients->keys())->where('status', 'active')
            ->orderBy('client_id')->orderBy('medication_name')->get()
            ->each(function ($m) use ($clients) {
                $m->client_name = $clients[$m->client_id] ?? '';
                $m->days_left = MedStock::daysLeft($m);
                $m->refill = MedStock::needsRefill($m);
            });

        $lastCounts = DB::table('medication_stock_events')->where('facility_id', $facilityId)->where('type', 'count')
            ->selectRaw('medication_id, max(created_at) as at')->groupBy('medication_id')->pluck('at', 'medication_id');

        $prn = EmarAdministration::with(['medication:id,medication_name', 'client:id,name', 'caregiver:id,name'])
            ->where('facility_id', $facilityId)->where('scheduled_time', 'PRN')->where('status', 'given')
            ->where('administered_at', '>=', now()->subDays(30))->orderByDesc('administered_at')->limit(50)->get();

        $log = DB::table('medication_stock_events as e')
            ->join('medications as m', 'm.id', '=', 'e.medication_id')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('clients as c', 'c.id', '=', 'e.client_id')
            ->where('e.facility_id', $facilityId)->where('m.is_controlled', true)
            ->orderByDesc('e.created_at')->limit(60)
            ->get(['e.*', 'm.medication_name', 'u.name as user_name', 'c.name as client_name']);

        return view('facility.medication-stock.index', compact('meds', 'lastCounts', 'prn', 'log'));
    }

    /** Settings for one medicine: controlled, tablets per dose, refill warning, and the starting count. */
    public function update(Request $request, $id)
    {
        $facilityId = $this->facilityId();
        $med = $this->med($facilityId, $id);
        $data = $request->validate([
            'is_controlled' => ['nullable', 'boolean'],
            'units_per_dose' => ['required', 'integer', 'min:1', 'max:20'],
            'refill_days' => ['required', 'integer', 'min:1', 'max:60'],
            'stock_on_hand' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $med->forceFill([
            'is_controlled' => $request->boolean('is_controlled'),
            'units_per_dose' => $data['units_per_dose'],
            'refill_days' => $data['refill_days'],
        ])->save();

        if ($request->filled('stock_on_hand') && (int) $data['stock_on_hand'] !== $med->stock_on_hand) {
            MedStock::record($med, 'adjust', 0, ['expected' => $med->stock_on_hand, 'counted' => (int) $data['stock_on_hand'], 'note' => 'Stock set by owner']);
        }

        return back()->with('success', $med->medication_name . ' updated.');
    }

    /** A refill arrived from the pharmacy, or medicine was wasted / destroyed. */
    public function movement(Request $request, $id)
    {
        $facilityId = $this->facilityId();
        $med = $this->med($facilityId, $id);
        $data = $request->validate([
            'type' => ['required', 'in:received,wasted'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'witness_name' => [$med->is_controlled && $request->input('type') === 'wasted' ? 'required' : 'nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        if ($med->stock_on_hand === null && $data['type'] === 'wasted') {
            return back()->withErrors(['quantity' => 'Set how many are on hand first.']);
        }
        if ($med->stock_on_hand === null) {
            $med->stock_on_hand = 0; // start tracking with this refill
        }
        $balance = MedStock::record($med, $data['type'], $data['type'] === 'received' ? $data['quantity'] : -$data['quantity'],
            ['witness_name' => $data['witness_name'] ?? null, 'note' => $data['note'] ?? null]);

        return back()->with('success', "{$med->medication_name}: " . MedStock::TYPES[$data['type']] . " recorded. On hand now: {$balance}.");
    }

    /** The owner counts a controlled medicine. */
    public function count(Request $request, $id)
    {
        $facilityId = $this->facilityId();
        $med = $this->med($facilityId, $id);
        abort_unless($med->is_controlled, 403);
        $data = $request->validate([
            'counted' => ['required', 'integer', 'min:0', 'max:100000'],
            'witness_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $r = MedStock::count($med, (int) $data['counted'], $data['witness_name'], $data['note'] ?? null);

        return back()->with($r['difference'] ? 'error' : 'success', $r['difference']
            ? "Count is {$r['counted']} but the record said {$r['expected']}. An alert was created; please investigate."
            : 'Count matches.');
    }
}
