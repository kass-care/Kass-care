<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Facility;
use App\Notifications\CareNeedsAttention;
use App\Support\CareWatchSettings;
use App\Support\Sms;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/** The owner chooses med pass times, how late is late, and where alerts go. */
class CareAlertSettingsController extends Controller
{
    private function facility(): Facility
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return Facility::findOrFail($id);
    }

    public function edit()
    {
        $facility = $this->facility();
        $settings = CareWatchSettings::for($facility);
        $recent = Alert::withoutGlobalScopes()->where('facility_id', $facility->id)
            ->whereIn('type', ['late_visit', 'missed_med'])->latest()->limit(10)->get();

        return view('facility.care-alerts.edit', [
            'facility' => $facility,
            'settings' => $settings,
            'recent' => $recent,
            'smsReady' => Sms::enabled(),
        ]);
    }

    public function update(Request $request)
    {
        $facility = $this->facility();
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'emails' => ['nullable', 'boolean'],
            'texts' => ['nullable', 'boolean'],
            'alert_phone' => ['nullable', 'string', 'max:30'],
            'alert_email' => ['nullable', 'email', 'max:190'],
            'late_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'med_grace_minutes' => ['required', 'integer', 'min:15', 'max:240'],
            'med_times' => ['required', 'array'],
            'med_times.*' => ['required', 'date_format:H:i'],
        ]);

        $phone = trim((string) ($data['alert_phone'] ?? ''));
        if ($phone !== '' && ! Sms::normalize($phone)) {
            return back()->withInput()->withErrors(['alert_phone' => 'Please enter a full mobile number, like (206) 555-0100.']);
        }

        $times = array_intersect_key($data['med_times'], config('care_watch.med_times'));

        CareWatchSettings::save($facility, [
            'enabled' => $request->boolean('enabled'),
            'emails' => $request->boolean('emails'),
            'texts' => $request->boolean('texts'),
            'alert_phone' => $phone !== '' ? Sms::normalize($phone) : null,
            'alert_email' => $data['alert_email'] ?? null,
            'late_minutes' => (int) $data['late_minutes'],
            'med_grace_minutes' => (int) $data['med_grace_minutes'],
            'med_times' => $times,
        ]);

        return redirect()->route('facility.care-alerts.edit')->with('success', 'Alert settings saved.');
    }

    /** Send a test email (and text, if set up) so the owner knows alerts reach them. */
    public function test()
    {
        $facility = $this->facility();
        $s = CareWatchSettings::for($facility);
        $sent = [];

        try {
            Notification::send(auth()->user(), new CareNeedsAttention($facility->name . ' (test)', 1, 1));
            $sent[] = 'an email to ' . auth()->user()->email;
        } catch (\Throwable $e) {
            report($e);
        }
        if ($s['alert_phone'] && Sms::send($s['alert_phone'], 'KassCare test: missed-care texts will come to this phone. No reply needed.')) {
            $sent[] = 'a text to ' . $s['alert_phone'];
        }

        return back()->with($sent ? 'success' : 'error', $sent ? 'Sent ' . implode(' and ', $sent) . '.' : 'Nothing could be sent. Check the email and phone number.');
    }
}
