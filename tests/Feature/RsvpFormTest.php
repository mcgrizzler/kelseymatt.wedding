<?php

namespace Tests\Feature;

use App\Enums\RsvpStatus;
use App\Livewire\RsvpForm;
use App\Mail\RsvpConfirmationEmail;
use App\Models\Invite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class RsvpFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Mail::fake();
    }

    public function test_rsvp_page_does_not_ask_about_meals(): void
    {
        $invite = Invite::factory()->create();

        $this->get(route('rsvp.show', $invite->token))
            ->assertOk()
            ->assertDontSee('Meal Choice')
            ->assertDontSee('Dietary Restrictions');
    }

    public function test_email_is_prefilled_from_invite(): void
    {
        $invite = Invite::factory()->create(['email' => 'guest@example.com']);

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->assertSet('email', 'guest@example.com');
    }

    public function test_guest_can_accept_with_party_names_and_email(): void
    {
        $invite = Invite::factory()->withoutEmail()->create(['name' => 'Jane Doe', 'max_guests' => 2]);

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->set('attending', 'yes')
            ->set('email', 'jane@example.com')
            ->call('addGuest')
            ->set('guests.1.name', 'John Doe')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('rsvp.confirm', $invite->rsvpKey()));

        $invite->refresh();

        $this->assertSame(RsvpStatus::Confirmed, $invite->rsvp_status);
        $this->assertSame('jane@example.com', $invite->email);
        $this->assertSame(['Jane Doe', 'John Doe'], $invite->guests()->orderBy('id')->pluck('name')->all());
        $this->assertTrue($invite->guests()->where('name', 'Jane Doe')->value('is_primary'));
        Mail::assertQueued(RsvpConfirmationEmail::class, fn (RsvpConfirmationEmail $mail): bool => $mail->hasTo('jane@example.com'));
    }

    public function test_guest_can_decline_with_email(): void
    {
        $invite = Invite::factory()->withoutEmail()->create();

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->set('attending', 'no')
            ->set('email', 'decliner@example.com')
            ->call('submit')
            ->assertHasNoErrors();

        $invite->refresh();

        $this->assertSame(RsvpStatus::Declined, $invite->rsvp_status);
        $this->assertSame('decliner@example.com', $invite->email);
        $this->assertSame(0, $invite->guests()->count());
        Mail::assertQueued(RsvpConfirmationEmail::class);
    }

    public function test_email_is_required(): void
    {
        $invite = Invite::factory()->withoutEmail()->create();

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->set('attending', 'yes')
            ->set('email', '')
            ->call('submit')
            ->assertHasErrors(['email' => 'required']);

        $this->assertSame(RsvpStatus::Pending, $invite->refresh()->rsvp_status);
        Mail::assertNothingQueued();
    }

    public function test_email_must_be_valid(): void
    {
        $invite = Invite::factory()->create();

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->set('attending', 'yes')
            ->set('email', 'not-an-email')
            ->call('submit')
            ->assertHasErrors(['email' => 'email']);
    }

    public function test_guest_names_are_required_when_attending(): void
    {
        $invite = Invite::factory()->create(['max_guests' => 2]);

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->set('attending', 'yes')
            ->call('addGuest')
            ->call('submit')
            ->assertHasErrors(['guests.1.name' => 'required_if']);
    }

    public function test_cannot_add_more_guests_than_allowed(): void
    {
        $invite = Invite::factory()->create(['max_guests' => 2]);

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->call('addGuest')
            ->call('addGuest')
            ->assertCount('guests', 2);
    }

    public function test_updating_rsvp_reloads_existing_party(): void
    {
        $invite = Invite::factory()->create(['rsvp_status' => RsvpStatus::Confirmed, 'max_guests' => 2]);
        $invite->guests()->create(['name' => 'First Guest', 'is_primary' => true]);
        $invite->guests()->create(['name' => 'Second Guest', 'is_primary' => false]);

        Livewire::test(RsvpForm::class, ['invite' => $invite->fresh()])
            ->assertSet('attending', 'yes')
            ->assertSet('guests', [['name' => 'First Guest'], ['name' => 'Second Guest']]);
    }

    public function test_post_endpoint_saves_email_without_meals(): void
    {
        $invite = Invite::factory()->withoutEmail()->create(['max_guests' => 1]);

        $this->post(route('rsvp.store', $invite->token), [
            'attending' => 'yes',
            'email' => 'poster@example.com',
            'guests' => [['name' => 'Poster Person']],
        ])->assertRedirect(route('rsvp.confirm', $invite->token));

        $invite->refresh();

        $this->assertSame(RsvpStatus::Confirmed, $invite->rsvp_status);
        $this->assertSame('poster@example.com', $invite->email);
        $this->assertSame(['Poster Person'], $invite->guests()->pluck('name')->all());
    }

    public function test_confirmation_page_lists_party_without_meals(): void
    {
        $invite = Invite::factory()->create(['rsvp_status' => RsvpStatus::Confirmed]);
        $invite->guests()->create(['name' => 'Party Person', 'is_primary' => true]);

        $this->get(route('rsvp.confirm', $invite->token))
            ->assertOk()
            ->assertSee('Party Person')
            ->assertDontSee('No meal selected');
    }

    public function test_hotel_reminder_shows_only_when_accepting(): void
    {
        $invite = Invite::factory()->create();

        Livewire::test(RsvpForm::class, ['invite' => $invite])
            ->assertDontSee('Plan to stay overnight')
            ->set('attending', 'yes')
            ->assertSee('Plan to stay overnight')
            ->set('attending', 'no')
            ->assertDontSee('Plan to stay overnight');
    }

    public function test_confirmation_page_reminds_attendees_to_book_hotel(): void
    {
        $confirmed = Invite::factory()->create(['rsvp_status' => RsvpStatus::Confirmed]);
        $confirmed->guests()->create(['name' => 'Party Person', 'is_primary' => true]);
        $declined = Invite::factory()->create(['rsvp_status' => RsvpStatus::Declined]);

        $this->get(route('rsvp.confirm', $confirmed->token))
            ->assertSee("Don't forget to book a hotel", false)
            ->assertSee(route('info').'#travel', false);

        $this->get(route('rsvp.confirm', $declined->token))
            ->assertDontSee("Don't forget to book a hotel", false);
    }

    public function test_confirmation_email_reminds_attendees_to_book_hotel(): void
    {
        $confirmed = Invite::factory()->create(['rsvp_status' => RsvpStatus::Confirmed]);
        $confirmed->guests()->create(['name' => 'Party Person', 'is_primary' => true]);
        $declined = Invite::factory()->create(['rsvp_status' => RsvpStatus::Declined]);

        (new RsvpConfirmationEmail($confirmed->load('guests')))->assertSeeInHtml("Don't forget to book a hotel", false);
        (new RsvpConfirmationEmail($declined->load('guests')))->assertDontSeeInHtml("Don't forget to book a hotel", false);
    }
}
