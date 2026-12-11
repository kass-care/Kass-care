<?php

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Models\LegalAcceptance;
use Illuminate\Http\Request;

class BaaController extends Controller
{
    /** Public copy. Signed-in owners also see their own acceptance. */
    public function show(Request $request)
    {
        $acceptance = $request->user() ? LegalAcceptance::currentBaaFor($request->user()) : null;

        return view('legal.baa', compact('acceptance'));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        if (LegalAcceptance::hasCurrentBaa($user)) {
            return redirect()->intended(url('/dashboard'));
        }

        $organization = $user->facility?->name
            ?? ($user->billing_name ?: $user->name);

        return view('legal.baa-accept', compact('organization'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'signer_name' => ['required', 'string', 'max:120'],
            'signer_title' => ['required', 'string', 'max:120'],
            'organization' => ['required', 'string', 'max:190'],
            'agree' => ['accepted'],
        ], ['agree.accepted' => 'Please tick the box to accept the agreement.']);

        LegalAcceptance::record($request->user(), 'baa', $data, $request);

        return redirect()->intended(url('/dashboard'))
            ->with('success', 'Thank you. Your Business Associate Agreement is on file. You can view or print it any time from the Privacy or Terms pages.');
    }
}
