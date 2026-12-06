<?php

namespace Tests\Feature;

use App\Filament\Resources\Invites\Pages\EditInvite;
use App\Filament\Resources\Invites\Pages\ListInvites;
use App\Models\Invite;
use App\Models\User;
use App\Support\InviteQrCode;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class InviteQrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'matt@gravis.dev']));
    }

    public function test_rsvp_url_points_to_the_invites_rsvp_page(): void
    {
        $invite = Invite::factory()->create();

        $this->assertSame(route('rsvp.show', $invite->token), $invite->rsvpUrl());
        $this->get($invite->rsvpUrl())->assertOk();
    }

    public function test_each_invite_gets_a_distinct_qr_code(): void
    {
        [$first, $second] = Invite::factory()->count(2)->create();
        $qrCode = app(InviteQrCode::class);

        $firstSvg = $qrCode->svg($first);

        $this->assertStringContainsString('<svg', $firstSvg);
        $this->assertStringStartsWith('<?xml', $firstSvg);
        $this->assertNotSame($firstSvg, $qrCode->svg($second));
    }

    public function test_inline_svg_omits_the_xml_header(): void
    {
        $invite = Invite::factory()->create();

        $svg = app(InviteQrCode::class)->svg($invite, withXmlHeader: false);

        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_filename_is_slugged_name_with_id(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jane & John Doe']);

        $this->assertSame("jane-john-doe-{$invite->id}.svg", app(InviteQrCode::class)->filename($invite));
    }

    public function test_zip_contains_one_svg_per_invite(): void
    {
        $invites = Invite::factory()->count(3)->create();
        $qrCode = app(InviteQrCode::class);

        $path = $qrCode->zip($invites);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $this->assertSame(3, $zip->numFiles);

        foreach ($invites as $invite) {
            $this->assertSame($qrCode->svg($invite), $zip->getFromName($qrCode->filename($invite)));
        }

        $zip->close();
        unlink($path);
    }

    public function test_admin_can_view_qr_code_modal(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->mountAction(TestAction::make('qrCode')->table($invite))
            ->assertMountedActionModalSee($invite->rsvpUrl())
            ->assertMountedActionModalSeeHtml('<svg');
    }

    public function test_admin_can_download_qr_code_from_table(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->callAction(TestAction::make('qrCode')->table($invite))
            ->assertFileDownloaded(app(InviteQrCode::class)->filename($invite));
    }

    public function test_admin_can_download_qr_code_from_edit_page(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(EditInvite::class, ['record' => $invite->id])
            ->callAction('qrCode')
            ->assertFileDownloaded(app(InviteQrCode::class)->filename($invite));
    }

    public function test_admin_can_bulk_download_qr_codes(): void
    {
        $this->actingAsAdmin();
        $invites = Invite::factory()->count(2)->create();

        Livewire::test(ListInvites::class)
            ->selectTableRecords($invites)
            ->callAction(TestAction::make('downloadQrCodes')->table()->bulk())
            ->assertFileDownloaded('wedding-qr-codes.zip');
    }

    public function test_guest_cannot_access_admin_invites(): void
    {
        $this->get('/admin/invites')->assertRedirect('/admin/login');
    }
}
