<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** The home's list of pharmacies it works with. */
class PharmacyDirectoryController extends Controller
{
    private function facilityId(): int
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return $id;
    }

    public function index()
    {
        $pharmacies = Pharmacy::forHome($this->facilityId())->get();

        return view('pharmacy.directory', compact('pharmacies'));
    }

    public function store(Request $request)
    {
        $facilityId = $this->facilityId();
        $p = new Pharmacy($this->data($request));
        $p->facility_id = $facilityId;
        $p->save();
        $this->oneDefault($p);

        return back()->with('success', "{$p->name} added.");
    }

    public function update(Request $request, $id)
    {
        $p = Pharmacy::where('facility_id', $this->facilityId())->findOrFail($id);
        $p->fill($this->data($request))->save();
        $this->oneDefault($p);

        return back()->with('success', "{$p->name} saved.");
    }

    public function destroy($id)
    {
        $p = Pharmacy::where('facility_id', $this->facilityId())->findOrFail($id);
        $p->delete();

        return back()->with('success', 'Pharmacy removed. Old orders keep its details.');
    }

    private function data(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'fax' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:2'],
            'zip' => ['nullable', 'string', 'max:10'],
            'ncpdp_id' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $d['is_default'] = $request->boolean('is_default');

        return $d;
    }

    private function oneDefault(Pharmacy $p): void
    {
        if ($p->is_default) {
            Pharmacy::where('facility_id', $p->facility_id)->whereKeyNot($p->id)->update(['is_default' => false]);
        }
    }
}
