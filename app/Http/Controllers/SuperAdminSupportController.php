<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\SupportLog;
use App\Models\User;
use App\Services\FacilityHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

/**
 * Facility Support: everything the super admin needs to help a facility
 * that has a problem, on one page. Every action is written to support_logs.
 * Routes are super-admin only (see routes/web.php).
 */
class SuperAdminSupportController extends Controller
{
    public function show(Facility $facility, FacilityHealth $health)
    {
        $report = $health->forFacility($facility);

        $staff = User::where('facility_id', $facility->id)
            ->whereIn('role', ['admin', 'caregiver'])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $linkedProviderIds = DB::table('facility_provider')
            ->where('facility_id', $facility->id)
            ->pluck('provider_id');

        $linkedProviders = User::whereIn('id', $linkedProviderIds)->orderBy('name')->get();
        $otherProviders = User::where('role', 'provider')
            ->whereNotIn('id', $linkedProviderIds)
            ->orderBy('name')
            ->get();

        $logs = SupportLog::with('user')
            ->where('facility_id', $facility->id)
            ->latest()
            ->take(30)
            ->get();

        $canSwitchOff = Schema::hasColumn('facilities', 'is_active');
        $isEmpty = app(\App\Services\SpamFacilities::class)->isEmpty($facility);

        return view('admin.support.show', compact(
            'facility',
            'report',
            'staff',
            'linkedProviders',
            'otherProviders',
            'logs',
            'canSwitchOff',
            'isEmpty'
        ));
    }

    /**
     * Give the facility free access for a number of days (trial).
     */
    public function grantAccess(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'in:7,14,30,60,90'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $until = now()->addDays((int) $data['days']);

        $facility->forceFill([
            'subscription_status' => 'trialing',
            'trial_ends_at' => $until,
        ])->save();

        SupportLog::record($facility->id, 'access_granted',
            "Free access for {$data['days']} days, until " . $until->format('M j, Y') . '.'
            . (! empty($data['reason']) ? " Reason: {$data['reason']}" : ''));

        return back()->with('success', "{$facility->name} now has free access until " . $until->format('M j, Y') . '.');
    }

    /**
     * Set the subscription status by hand (for example after a payment
     * was sorted out outside Stripe).
     */
    public function setStatus(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,trialing,past_due,inactive'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Write a short reason. It is kept in the support history.',
        ]);

        $old = $facility->subscription_status ?? 'none';
        $facility->forceFill(['subscription_status' => $data['status']])->save();

        SupportLog::record($facility->id, 'status_changed',
            "Subscription status changed from {$old} to {$data['status']}. Reason: {$data['reason']}");

        return back()->with('success', 'Subscription status is now ' . str_replace('_', ' ', $data['status']) . '.');
    }

    /**
     * Switch the whole facility off or back on.
     */
    public function toggleActive(Request $request, Facility $facility)
    {
        abort_unless(Schema::hasColumn('facilities', 'is_active'), 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Write a short reason. It is kept in the support history.',
        ]);

        $nowActive = $facility->is_active === false;
        $facility->forceFill(['is_active' => $nowActive])->save();

        SupportLog::record($facility->id, $nowActive ? 'facility_on' : 'facility_off',
            ($nowActive ? 'Facility switched back on.' : 'Facility switched off.') . " Reason: {$data['reason']}");

        return back()->with('success', $nowActive ? 'Facility switched back on.' : 'Facility switched off.');
    }

    /**
     * Email a staff member or linked provider a password reset link.
     * (Safer than seeing or setting their password.)
     */
    public function sendPasswordReset(Facility $facility, User $user)
    {
        $belongs = (int) $user->facility_id === (int) $facility->id
            || DB::table('facility_provider')
                ->where('facility_id', $facility->id)
                ->where('provider_id', $user->id)
                ->exists();
        abort_unless($belongs, 404);

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            report($e);
            $status = 'The email could not be sent (check the mail settings).';
        }

        if ($status !== Password::RESET_LINK_SENT) {
            SupportLog::record($facility->id, 'password_reset_failed', "Could not send a reset link to {$user->email}: " . __($status));

            return back()->with('error', 'Could not send the reset email: ' . __($status));
        }

        SupportLog::record($facility->id, 'password_reset_sent', "Password reset link emailed to {$user->name} ({$user->email}).");

        return back()->with('success', "Password reset link emailed to {$user->email}.");
    }

    /**
     * Link a provider to this facility. The super admin may go over the
     * provider's plan limit, and that is written in the history.
     */
    public function linkProvider(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $provider = User::where('role', 'provider')->findOrFail($data['provider_id']);
        $overLimit = ! $provider->canAddProviderFacility();

        DB::table('facility_provider')->updateOrInsert(
            ['facility_id' => $facility->id, 'provider_id' => $provider->id],
            ['created_at' => now(), 'updated_at' => now()]
        );

        SupportLog::record($facility->id, 'provider_linked',
            "Linked provider {$provider->name}." . ($overLimit ? ' (Over their plan limit, allowed by super admin.)' : ''));

        return back()->with('success', "{$provider->name} is now linked to {$facility->name}.");
    }

    public function unlinkProvider(Facility $facility, User $provider)
    {
        $deleted = DB::table('facility_provider')
            ->where('facility_id', $facility->id)
            ->where('provider_id', $provider->id)
            ->delete();

        if ($deleted) {
            SupportLog::record($facility->id, 'provider_unlinked', "Unlinked provider {$provider->name}.");
        }

        return back()->with('success', "{$provider->name} is no longer linked to {$facility->name}.");
    }

    /**
     * Delete a fake/empty sign-up. Only works when the facility has no
     * patients and no visits, so real facilities can never be removed here.
     */
    public function deleteEmpty(Request $request, Facility $facility, \App\Services\SpamFacilities $spam)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']], [
            'confirm.in' => 'Type DELETE in capitals to confirm.',
            'confirm.required' => 'Type DELETE in capitals to confirm.',
        ]);

        if ($problem = $spam->deleteIfSafe($facility, 'deleted by super admin from Facility Support')) {
            return back()->with('error', "Not deleted: {$problem}.");
        }

        return redirect()->route('admin.dashboard')->with('success', 'The empty sign-up was deleted.');
    }

    /**
     * A support note: what the facility reported and what was done.
     */
    public function addNote(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        SupportLog::record($facility->id, 'note', $data['note']);

        return back()->with('success', 'Support note saved.');
    }
}
