<?php

namespace Tests\Feature;

use App\Models\Invite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RsvpLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_new_invites_get_a_short_code(): void
    {
        $invite = Invite::factory()->create();

        $this->assertMatchesRegularExpression('/^[a-z2-9]{8}$/', $invite->code);
    }

    public function test_each_invite_gets_a_unique_code(): void
    {
        $invites = Invite::factory()->count(20)->create();

        $this->assertCount(20, $invites->pluck('code')->unique());
    }

    public function test_rsvp_url_includes_the_invitee_name_and_code(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jamie & Sam Rivera']);

        $this->assertSame(url("/rsvp/jamie-sam-rivera-{$invite->code}"), $invite->rsvpUrl());
    }

    public function test_rsvp_url_is_just_the_code_when_the_name_has_no_url_characters(): void
    {
        $invite = Invite::factory()->create(['name' => '💍']);

        $this->assertSame(url("/rsvp/{$invite->code}"), $invite->rsvpUrl());
    }

    public function test_readable_link_opens_the_rsvp_page(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jamie Rivera']);

        $this->get($invite->rsvpUrl())
            ->assertOk()
            ->assertSee('Jamie Rivera');
    }

    public function test_link_still_works_after_the_invite_is_renamed(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jamie Rivera']);
        $originalUrl = $invite->rsvpUrl();

        $invite->update(['name' => 'Jamie Rivera-Smith']);

        $this->get($originalUrl)->assertOk();
    }

    public function test_original_uuid_links_still_work(): void
    {
        $invite = Invite::factory()->create();

        $this->get(route('rsvp.show', $invite->token))->assertOk();
    }

    public function test_name_alone_does_not_open_an_rsvp(): void
    {
        Invite::factory()->create(['name' => 'Jamie Rivera']);

        $this->get('/rsvp/jamie-rivera')->assertNotFound();
    }

    public function test_right_name_with_wrong_code_does_not_open_an_rsvp(): void
    {
        Invite::factory()->create(['name' => 'Jamie Rivera']);

        $this->get('/rsvp/jamie-rivera-zzzzzzzz')->assertNotFound();
    }

    public function test_migration_backfills_codes_for_existing_invites(): void
    {
        $invite = Invite::factory()->create();
        Invite::query()->whereKey($invite->id)->update(['code' => null]);

        $migration = require database_path('migrations/2026_12_21_033858_add_code_to_invites_table.php');
        $migration->down();
        $migration->up();

        $this->assertMatchesRegularExpression('/^[a-z2-9]{8}$/', $invite->fresh()->code);
    }
}
