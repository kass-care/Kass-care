<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityProviderCycle;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FacilityProviderCycleController extends Controller
{
    /** Facilities this user may see: all for super admin, their own for an owner, linked ones for a provider. */
    private function allowedFacilityIds(): ?array
    {
        $user = auth()->user();
        if ($user->role === 'super_admin') {
            return null; // no limit
        }
        if ($user->role === 'provider') {
            return $user->linkedFacilityIds();
        }

        return array_filter([(int) (session('facility_id') ?? $user->facility_id)]);
    }

    private function facilities()
    {
        $ids = $this->allowedFacilityIds();

        return Facility::when($ids !== null, fn ($q) => $q->whereIn('id', $ids ?: [0]))->orderBy('name')->get();
    }

    private function providers()
    {
        $ids = $this->allowedFacilityIds();
        $q = User::where('role', 'provider')->orderBy('name');
        if ($ids !== null) {
            $linked = \Illuminate\Support\Facades\DB::table('facility_provider')->whereIn('facility_id', $ids ?: [0])->pluck('provider_id')
                ->merge(Facility::whereIn('id', $ids ?: [0])->whereNotNull('provider_id')->pluck('provider_id'))
                ->push(auth()->user()->role === 'provider' ? auth()->id() : 0);
            $q->whereIn('id', $linked->unique()->all());
        }

        return $q->get();
    }

    private function authorizeCycle(FacilityProviderCycle $cycle): void
    {
        $ids = $this->allowedFacilityIds();
        abort_unless($ids === null || in_array((int) $cycle->facility_id, $ids, true), 404);
    }

    private function facilityRule(): array
    {
        $ids = $this->allowedFacilityIds();

        return ['required', 'exists:facilities,id', $ids === null ? 'integer' : \Illuminate\Validation\Rule::in($ids)];
    }

    public function index()
    {
        $ids = $this->allowedFacilityIds();
        $cycles = FacilityProviderCycle::with(['facility', 'provider'])
            ->when($ids !== null, fn ($q) => $q->whereIn('facility_id', $ids ?: [0]))
            ->orderBy('next_due_at')
            ->get();

        $currentCount = $cycles->filter(fn ($cycle) => $cycle->computed_status === 'current')->count();
        $dueSoonCount = $cycles->filter(fn ($cycle) => $cycle->computed_status === 'due_soon')->count();
        $dueCount = $cycles->filter(fn ($cycle) => $cycle->computed_status === 'due')->count();
        $overdueCount = $cycles->filter(fn ($cycle) => $cycle->computed_status === 'overdue')->count();

        return view('facility-provider-cycles.index', compact(
            'cycles',
            'currentCount',
            'dueSoonCount',
            'dueCount',
            'overdueCount'
        ));
    }

    public function create()
    {
        $facilities = $this->facilities();
        $providers = $this->providers();

        return view('facility-provider-cycles.create', compact('facilities', 'providers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'facility_id' => $this->facilityRule(),
            'provider_id' => ['nullable', 'exists:users,id'],
            'review_interval_days' => ['required', 'integer', 'min:1'],
            'last_completed_at' => ['nullable', 'date'],
            'scheduled_for' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $lastCompletedAt = !empty($validated['last_completed_at'])
            ? Carbon::parse($validated['last_completed_at'])
            : null;

        $nextDueAt = $lastCompletedAt
            ? (clone $lastCompletedAt)->addDays((int) $validated['review_interval_days'])
            : null;

        FacilityProviderCycle::create([
            'facility_id' => $validated['facility_id'],
            'provider_id' => $validated['provider_id'] ?? null,
            'review_interval_days' => (int) $validated['review_interval_days'],
            'last_completed_at' => $lastCompletedAt,
            'next_due_at' => $nextDueAt,
            'scheduled_for' => !empty($validated['scheduled_for']) ? Carbon::parse($validated['scheduled_for']) : null,
            'completed_for_cycle_at' => null,
            'status' => 'active',
            'priority' => $validated['priority'] ?? 'normal',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('facility-provider-cycles.index')
            ->with('success', 'Facility provider cycle created successfully.');
    }

    public function edit(FacilityProviderCycle $facilityProviderCycle)
    {
        $this->authorizeCycle($facilityProviderCycle);
        $facilities = $this->facilities();
        $providers = $this->providers();

        return view('facility-provider-cycles.edit', [
            'cycle' => $facilityProviderCycle,
            'facilities' => $facilities,
            'providers' => $providers,
        ]);
    }

    public function update(Request $request, FacilityProviderCycle $facilityProviderCycle)
    {
        $this->authorizeCycle($facilityProviderCycle);
        $validated = $request->validate([
            'facility_id' => $this->facilityRule(),
            'provider_id' => ['nullable', 'exists:users,id'],
            'review_interval_days' => ['required', 'integer', 'min:1'],
            'last_completed_at' => ['nullable', 'date'],
            'scheduled_for' => ['nullable', 'date'],
            'completed_for_cycle_at' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $lastCompletedAt = !empty($validated['last_completed_at'])
            ? Carbon::parse($validated['last_completed_at'])
            : null;

        $nextDueAt = $lastCompletedAt
            ? (clone $lastCompletedAt)->addDays((int) $validated['review_interval_days'])
            : null;

        $facilityProviderCycle->update([
            'facility_id' => $validated['facility_id'],
            'provider_id' => $validated['provider_id'] ?? null,
            'review_interval_days' => (int) $validated['review_interval_days'],
            'last_completed_at' => $lastCompletedAt,
            'next_due_at' => $nextDueAt,
            'scheduled_for' => !empty($validated['scheduled_for']) ? Carbon::parse($validated['scheduled_for']) : null,
            'completed_for_cycle_at' => !empty($validated['completed_for_cycle_at']) ? Carbon::parse($validated['completed_for_cycle_at']) : null,
            'priority' => $validated['priority'] ?? 'normal',
            'status' => $validated['status'] ?? $facilityProviderCycle->status,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('facility-provider-cycles.index')
            ->with('success', 'Facility provider cycle updated successfully.');
    }

    public function destroy(FacilityProviderCycle $facilityProviderCycle)
    {
        $this->authorizeCycle($facilityProviderCycle);
        $facilityProviderCycle->delete();

        return redirect()
            ->route('facility-provider-cycles.index')
            ->with('success', 'Facility provider cycle deleted successfully.');
    }
}
