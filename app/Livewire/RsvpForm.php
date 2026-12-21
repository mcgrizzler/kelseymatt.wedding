<?php

namespace App\Livewire;

use App\Enums\RsvpStatus;
use App\Mail\RsvpConfirmationEmail;
use App\Models\Invite;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Livewire\Component;

class RsvpForm extends Component
{
    public Invite $invite;

    public string $attending = '';

    public string $email = '';

    /** @var array<int, array{name: string}> */
    public array $guests = [];

    public function mount(): void
    {
        $this->email = $this->invite->email ?? '';

        if ($this->invite->rsvp_status !== RsvpStatus::Pending && $this->invite->guests->isNotEmpty()) {
            $this->attending = 'yes';
            $this->guests = $this->invite->guests
                ->map(fn ($guest): array => ['name' => $guest->name])
                ->toArray();
        } else {
            if ($this->invite->rsvp_status === RsvpStatus::Declined) {
                $this->attending = 'no';
            }

            $this->guests = [
                ['name' => $this->invite->name],
            ];
        }
    }

    public function addGuest(): void
    {
        if (count($this->guests) < $this->invite->max_guests) {
            $this->guests[] = ['name' => ''];
        }
    }

    public function removeGuest(int $index): void
    {
        if ($index > 0 && isset($this->guests[$index])) {
            array_splice($this->guests, $index, 1);
        }
    }

    public function submit(): void
    {
        $this->validate([
            'attending' => ['required', 'in:yes,no'],
            'email' => ['required', 'email', 'max:255'],
            'guests' => ['required_if:attending,yes', 'array', 'min:1', 'max:'.$this->invite->max_guests],
            'guests.*.name' => ['required_if:attending,yes', 'string', 'max:255'],
        ], [
            'email.required' => 'Please enter your email so we can send your confirmation.',
            'guests.*.name.required_if' => 'Please enter a name for each guest.',
        ]);

        $attending = $this->attending === 'yes';

        $this->invite->guests()->delete();

        if ($attending) {
            foreach ($this->guests as $index => $guestData) {
                $this->invite->guests()->create([
                    'name' => $guestData['name'],
                    'is_primary' => $index === 0,
                ]);
            }
        }

        $this->invite->update([
            'email' => $this->email,
            'rsvp_status' => $attending ? RsvpStatus::Confirmed : RsvpStatus::Declined,
            'rsvp_submitted_at' => now(),
        ]);

        $this->invite->load('guests');
        Mail::to($this->invite->email)->queue(new RsvpConfirmationEmail($this->invite));

        $this->redirect(route('rsvp.confirm', $this->invite->rsvpKey()));
    }

    public function render(): View
    {
        return view('livewire.rsvp-form');
    }
}
