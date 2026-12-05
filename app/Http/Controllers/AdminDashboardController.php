<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Client;
use App\Models\ComplianceDocument;
use App\Models\Facility;
use App\Models\User;
use App\Models\Visit;

class AdminDashboardController extends Controller
{
    public function index(\App\Services\FacilityHealth $health)
    {
        // Every number here is real. Nothing is made up for show.
        $facilities = Facility::orderBy('name')->get();
        $healthReport = $health->forFacilities($facilities);

        $statusCounts = $facilities->countBy(fn ($f) => $f->subscription_status ?? 'inactive');
        $kpis = [
            'facilities' => $facilities->count(),
            'facilities_paying' => $statusCounts->get('active', 0),
            'facilities_trial' => $statusCounts->get('trialing', 0),
            'facilities_blocked' => $facilities->count() - $statusCounts->get('active', 0) - $statusCounts->get('trialing', 0),
            'providers' => User::where('role', 'provider')->count(),
            'providers_solo' => User::where('role', 'provider')->where('plan', 'provider_solo')->count(),
            'providers_pro' => User::where('role', 'provider')->where('plan', 'provider_pro')->count(),
            'patients' => Client::count(),
            'visits_7d' => Visit::where('created_at', '>=', now()->subDays(7))->count(),
            'missed_7d' => Visit::where('status', 'missed')->where('updated_at', '>=', now()->subDays(7))->count(),
            'claims_waiting' => \Illuminate\Support\Facades\Schema::hasColumn('claims', 'is_test')
                ? Claim::where('status', 'submitted')->where('is_test', false)->count()
                : Claim::where('status', 'submitted')->count(),
        ];

        // Facilities that need help: red first, then amber; most problems first.
        $needsAttention = $facilities
            ->filter(fn ($f) => $healthReport[$f->id]['status'] !== 'green')
            ->sortBy([
                fn ($a, $b) => ($healthReport[$a->id]['status'] === 'red' ? 0 : 1) <=> ($healthReport[$b->id]['status'] === 'red' ? 0 : 1),
                fn ($a, $b) => count($healthReport[$b->id]['issues']) <=> count($healthReport[$a->id]['issues']),
            ])
            ->values();

        $recentErrors = \Illuminate\Support\Facades\Schema::hasTable('error_logs')
            ? \App\Models\ErrorLog::latest()->take(5)->get()
            : collect();

        $recentSupport = \Illuminate\Support\Facades\Schema::hasTable('support_logs')
            ? \App\Models\SupportLog::with(['facility', 'user'])->latest()->take(8)->get()
            : collect();

        return view('admin.dashboard', compact(
            'facilities',
            'healthReport',
            'kpis',
            'needsAttention',
            'recentErrors',
            'recentSupport'
        ));
    }

    public function facilityHome()
    {
        $user = auth()->user();

        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = session('facility_id') ?? $user->facility_id;

        abort_if(!$facilityId, 403, 'No facility selected.');

        $facility = Facility::findOrFail($facilityId);

        $patients = Client::where('facility_id', $facilityId)->count();

        $caregivers = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->count();

        $providers = User::where('role', 'provider')->count();

        $visits = Visit::where('facility_id', $facilityId)->count();

        $expiredDocuments = ComplianceDocument::where('facility_id', $facilityId)
            ->whereDate('expires_at', '<', now())
            ->count();

        $expiringSoonDocuments = ComplianceDocument::where('facility_id', $facilityId)
            ->whereDate('expires_at', '>=', now())
            ->whereDate('expires_at', '<=', now()->addDays(30))
            ->count();

        return view('admin.facility-home', compact(
            'facility',
            'patients',
            'caregivers',
            'providers',
            'visits',
            'expiredDocuments',
            'expiringSoonDocuments'
        ));
    }

    public function revenue()
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id ?? null;

        abort_if(!$facilityId, 403, 'No facility selected.');

        $totalPaid = Claim::where('facility_id', $facilityId)
            ->where('status', 'paid')
            ->sum('estimated_amount');

        $totalPending = Claim::where('facility_id', $facilityId)
            ->whereIn('status', ['draft', 'submitted'])
            ->sum('estimated_amount');

        $totalDenied = Claim::where('facility_id', $facilityId)
            ->where('status', 'denied')
            ->sum('estimated_amount');

        $claims = Claim::with(['client', 'provider'])
            ->where('facility_id', $facilityId)
            ->latest()
            ->get();

        return view('facility.revenue.index', compact(
            'totalPaid',
            'totalPending',
            'totalDenied',
            'claims'
        ));
    }
}
