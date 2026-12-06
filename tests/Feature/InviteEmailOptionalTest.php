<?php

namespace Tests\Feature;

use App\Filament\Resources\Invites\Pages\CreateInvite;
use App\Filament\Resources\Invites\Pages\ListInvites;
use App\Jobs\SendInviteEmail;
use App\Models\Invite;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class InviteEmailOptionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_invite_without_email_does_not_queue_invite_email(): void
    {
        Invite::factory()->withoutEmail()->create();

        Queue::assertNotPushed(SendInviteEmail::class);
    }

    public function test_invite_with_email_queues_invite_email(): void
    {
        $invite = Invite::factory()->create();

        Queue::assertPushed(SendInviteEmail::class, fn (SendInviteEmail $job): bool => $job->invite->is($invite));
    }

    public function test_admin_can_create_invite_without_email(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'matt@gravis.dev']));

        Livewire::test(CreateInvite::class)
            ->fillForm([
                'name' => 'Paper Guest',
                'email' => null,
                'max_guests' => 2,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Invite::class, [
            'name' => 'Paper Guest',
            'email' => null,
        ]);
        Queue::assertNotPushed(SendInviteEmail::class);
    }

    public function test_send_invite_action_is_hidden_without_email(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'matt@gravis.dev']));
        $withEmail = Invite::factory()->create();
        $withoutEmail = Invite::factory()->withoutEmail()->create();

        Livewire::test(ListInvites::class)
            ->assertActionVisible(TestAction::make('sendInvite')->table($withEmail))
            ->assertActionHidden(TestAction::make('sendInvite')->table($withoutEmail));
    }
}
