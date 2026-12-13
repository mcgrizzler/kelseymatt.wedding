<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Models\Invite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RsvpController extends Controller
{
    public function show(Request $request, string $token): View
    {
        /** @var Invite $invite */
        $invite = $request->attributes->get('invite');
        $invite->load('guests');

        return view('rsvp.show', compact('invite'));
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        /** @var Invite $invite */
        $invite = $request->attributes->get('invite');
        $validated = $request->validate([
            'attending' => ['required', 'in:yes,no'],
            'email' => ['required', 'email', 'max:255'],
            'guests' => ['required_if:attending,yes', 'array', 'min:1', "max:{$invite->max_guests}"],
            'guests.*.name' => ['required_if:attending,yes', 'string', 'max:255'],
        ]);

        $attending = $validated['attending'] === 'yes';

        $invite->guests()->delete();

        if ($attending) {
            foreach ($validated['guests'] as $index => $guestData) {
                $invite->guests()->create([
                    'name' => $guestData['name'],
                    'is_primary' => $index === 0,
                ]);
            }
        }

        $invite->update([
            'email' => $validated['email'],
            'rsvp_status' => $attending ? RsvpStatus::Confirmed : RsvpStatus::Declined,
            'rsvp_submitted_at' => now(),
        ]);

        return redirect()->route('rsvp.confirm', $token);
    }

    public function confirm(Request $request, string $token): View
    {
        /** @var Invite $invite */
        $invite = $request->attributes->get('invite');
        $invite->load('guests');

        return view('rsvp.confirm', compact('invite'));
    }
}
