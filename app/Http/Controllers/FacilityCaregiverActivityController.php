<?php

namespace App\Http\Controllers;

use App\Models\CareLog;
use App\Models\EmarAdministration;
use App\Models\User;
use App\Models\Visit;
use App\Models\Shift;

class FacilityCaregiverActivityController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_if(!$user, 403);

        $facilityId = session('facility_id') ?? $user->facility_id;
        abort_if(!$facilityId, 403, 'No facility selected.');

        $today = now(config('app.local_timezone'))->toDateString();

        $visitsToday = Visit::with(['client', 'caregiver'])
            ->where('facility_id', $facilityId)
            ->whereDate('visit_date', $today)
            ->latest()
            ->get();

        $visitIdsToday = $visitsToday->pluck('id');

        $careLogsToday = CareLog::with(['visit.client', 'visit.caregiver'])
            ->whereIn('visit_id', $visitIdsToday)
            ->latest()
            ->get();

        $emarToday = EmarAdministration::with(['client', 'caregiver', 'medication'])
            ->where('facility_id', $facilityId)
            ->whereDate('scheduled_date', $today)
            ->latest()
            ->get();

        $shiftsToday = Shift::with(['clients'])
    ->where('facility_id', $facilityId)
    ->whereDate('shift_date', $today)
    ->get();

$caregivers = User::where('role', 'caregiver')
    ->where('facility_id', $facilityId)
    ->orderBy('name')
    ->get()
    ->map(function ($caregiver) use ($visitsToday, $careLogsToday, $emarToday, $shiftsToday) {
        $caregiverVisits = $visitsToday->where('caregiver_id', $caregiver->id);

        $caregiverLogs = $careLogsToday->filter(function ($log) use ($caregiver) {
            return optional($log->visit)->caregiver_id === $caregiver->id;
        });

        $caregiverMeds = $emarToday->where('caregiver_id', $caregiver->id);

        $caregiverShift = $shiftsToday
            ->where('caregiver_id', $caregiver->id)
            ->sortByDesc('updated_at')
            ->first();

        $lastVisit = $caregiverVisits->sortByDesc('updated_at')->first();
        $lastLog = $caregiverLogs->sortByDesc('updated_at')->first();
        $lastMed = $caregiverMeds->sortByDesc('updated_at')->first();

        $lastActivityAt = collect([
            optional($caregiverShift)->updated_at,
            optional($lastVisit)->updated_at,
            optional($lastLog)->updated_at,
            optional($lastMed)->updated_at,
        ])->filter()->sortDesc()->first();

        $caregiver->today_visits_count = $caregiverVisits->count();
        $caregiver->completed_visits_count = $caregiverVisits->where('status', 'completed')->count();
        $caregiver->care_logs_count = $caregiverLogs->count();
        $caregiver->meds_signed_count = $caregiverMeds->where('status', 'administered')->count();
        $caregiver->last_activity_at = $lastActivityAt;

        $caregiver->today_shift = $caregiverShift;
        if ($caregiverShift?->clock_out_at) {
    $caregiver->shift_status = 'completed';
} elseif ($caregiverShift?->clock_in_at) {
    $caregiver->shift_status = 'on_duty';
} elseif ($caregiverShift) {
    $caregiver->shift_status = 'scheduled';
} else {
    $caregiver->shift_status = 'off_duty';
}
        $caregiver->clock_in_at = $caregiverShift?->clock_in_at;
        $caregiver->clock_out_at = $caregiverShift?->clock_out_at;
        $caregiver->assigned_residents_count = $caregiverShift?->clients?->count() ?? 0;
        $caregiver->gps_verified = (bool) (
            $caregiverShift?->clock_in_latitude &&
            $caregiverShift?->clock_in_longitude
        );
$shiftScore = $caregiverShift
    ? (($caregiverShift->clock_in_at && $caregiverShift->clock_out_at) ? 100 : ($caregiverShift->clock_in_at ? 70 : 40))
    : 0;

$gpsScore = $caregiver->gps_verified ? 100 : 0;

$visitScore = $caregiver->today_visits_count > 0
    ? round(($caregiver->completed_visits_count / max($caregiver->today_visits_count, 1)) * 100)
    : 0;

$medScore = $caregiverMeds->count() > 0
    ? round(($caregiver->meds_signed_count / max($caregiverMeds->count(), 1)) * 100)
    : 0;

$caregiver->shift_score = $shiftScore;
$caregiver->gps_score = $gpsScore;
$caregiver->visit_score = $visitScore;
$caregiver->med_score = $medScore;

$caregiver->accountability_score = round((
    $shiftScore +
    $gpsScore +
    $visitScore +
    $medScore
) / 4);

$caregiver->accountability_grade = match (true) {
    $caregiver->accountability_score >= 90 => 'A',
    $caregiver->accountability_score >= 80 => 'B',
    $caregiver->accountability_score >= 70 => 'C',
    $caregiver->accountability_score >= 60 => 'D',
    default => 'Needs Attention',
};

        return $caregiver;
    }); 
$lateCaregivers = $shiftsToday->filter(function ($shift) {
    return $shift->clock_in_at
        && $shift->clock_in_at->format('H:i:s') > $shift->start_time;
})->count();

$missingClockIns = $shiftsToday->filter(function ($shift) {
    return !$shift->clock_in_at
        && now()->format('H:i:s') > $shift->start_time;
})->count();

$medicationIssues = $emarToday->whereIn('status', [
    'missed',
    'refused',
    'held',
    'side_effects'
])->count();

$correctionsToday = EmarAdministration::where('facility_id', $facilityId)
    ->where('is_corrected', true)
    ->whereDate('corrected_at', today(config('app.local_timezone')))
    ->count();

$gpsPending = $shiftsToday->filter(function ($shift) {
    return !$shift->clock_in_latitude
        || !$shift->clock_in_longitude;
})->count();

      $summary = [

    // Accountability Alerts
    'late_caregivers'   => $lateCaregivers,
    'missing_clock_ins' => $missingClockIns,
    'medication_issues' => $medicationIssues,
    'corrections_today' => $correctionsToday,
    'gps_pending'       => $gpsPending,

    // Activity Summary
    'visits_today' => $visitsToday->count(),

    'completed_visits' => $visitsToday
        ->where('status', 'completed')
        ->count(),

    'in_progress_visits' => $visitsToday
        ->where('status', 'in_progress')
        ->count(),

    'care_logs_today' => $careLogsToday->count(),

    'meds_administered' => $emarToday
        ->where('status', 'administered')
        ->count(),

    'meds_not_administered' => $emarToday
        ->whereIn('status', ['missed', 'refused', 'held'])
        ->count(),

    // Shift Engine KPIs
    'on_duty' => $caregivers
        ->where('shift_status', 'on_duty')
        ->count(),

    'scheduled' => $caregivers
        ->where('shift_status', 'scheduled')
        ->count(),

    'completed_shifts' => $caregivers
        ->where('shift_status', 'completed')
        ->count(),
];
        return view('facility.caregiver-activity.index', compact(
            'summary',
            'visitsToday',
            'careLogsToday',
            'emarToday',
            'caregivers'
        ));
    }
}
