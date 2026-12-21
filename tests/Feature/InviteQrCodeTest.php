<?php

namespace Tests\Feature;

use App\Enums\QrCodeFormat;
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

        $this->assertSame(route('rsvp.show', $invite->rsvpKey()), $invite->rsvpUrl());
        $this->get($invite->rsvpUrl())->assertOk();
    }

    public function test_each_invite_gets_a_distinct_qr_code(): void
    {
        [$first, $second] = Invite::factory()->count(2)->create();
        $qrCode = app(InviteQrCode::class);

        $firstSvg = $qrCode->render($first);

        $this->assertStringContainsString('<svg', $firstSvg);
        $this->assertStringStartsWith('<?xml', $firstSvg);
        $this->assertNotSame($firstSvg, $qrCode->render($second));
    }

    public function test_renders_png(): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            $this->markTestSkipped('PNG output requires the gd or imagick extension.');
        }

        $invite = Invite::factory()->create();

        $png = app(InviteQrCode::class)->render($invite, QrCodeFormat::Png);

        $this->assertStringStartsWith("\x89PNG", $png);
        $this->assertSame([1200, 1440], array_slice(getimagesizefromstring($png), 0, 2), 'PNG should be the QR code plus a band for the name and link.');
    }

    public function test_renders_eps(): void
    {
        $invite = Invite::factory()->create();

        $eps = app(InviteQrCode::class)->render($invite, QrCodeFormat::Eps);

        $this->assertStringStartsWith('%!PS-Adobe', $eps);
    }

    public function test_svg_includes_the_invitee_name_and_link(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jane & John Doe']);

        $svg = app(InviteQrCode::class)->render($invite);

        $this->assertStringContainsString('Jane &amp; John Doe', $svg);
        $this->assertStringContainsString(preg_replace('#^https?://#', '', $invite->rsvpUrl()), $svg);
        $this->assertStringContainsString('height="720"', $svg);
        $this->assertNotFalse(simplexml_load_string($svg), 'SVG should be well-formed XML.');
    }

    public function test_eps_includes_the_invitee_name_and_link(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jane (JJ) Doe']);

        $eps = app(InviteQrCode::class)->render($invite, QrCodeFormat::Eps);

        $this->assertStringContainsString('%%BoundingBox: 0 0 600 720', $eps);
        $this->assertStringContainsString('(Jane \\(JJ\\) Doe)', $eps);
        $this->assertStringContainsString('('.preg_replace('#^https?://#', '', $invite->rsvpUrl()).')', $eps);
    }

    public function test_eps_transliterates_accented_names(): void
    {
        $invite = Invite::factory()->create(['name' => 'José Núñez']);

        $eps = app(InviteQrCode::class)->render($invite, QrCodeFormat::Eps);

        $this->assertStringContainsString('(Jose Nunez)', $eps);
    }

    public function test_inline_svg_omits_the_xml_header(): void
    {
        $invite = Invite::factory()->create();

        $svg = app(InviteQrCode::class)->inlineSvg($invite);

        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_filename_is_slugged_name_with_id(): void
    {
        $invite = Invite::factory()->create(['name' => 'Jane & John Doe']);

        $qrCode = app(InviteQrCode::class);

        $this->assertSame("jane-john-doe-{$invite->id}.svg", $qrCode->filename($invite));
        $this->assertSame("jane-john-doe-{$invite->id}.png", $qrCode->filename($invite, QrCodeFormat::Png));
        $this->assertSame("jane-john-doe-{$invite->id}.eps", $qrCode->filename($invite, QrCodeFormat::Eps));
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
            $this->assertSame($qrCode->render($invite), $zip->getFromName($qrCode->filename($invite)));
        }

        $zip->close();
        unlink($path);
    }

    public function test_zip_uses_the_chosen_format(): void
    {
        $invites = Invite::factory()->count(2)->create();
        $qrCode = app(InviteQrCode::class);

        $path = $qrCode->zip($invites, QrCodeFormat::Eps);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        foreach ($invites as $invite) {
            $this->assertNotFalse($zip->locateName($qrCode->filename($invite, QrCodeFormat::Eps)));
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

    public function test_edit_page_shows_the_qr_code_link(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(EditInvite::class, ['record' => $invite->id])
            ->assertSchemaStateSet(['rsvp_link' => $invite->rsvpUrl()]);
    }

    public function test_saving_the_edit_page_does_not_persist_the_qr_code_link(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();
        $originalToken = $invite->token;

        Livewire::test(EditInvite::class, ['record' => $invite->id])
            ->fillForm(['name' => 'Renamed Guest'])
            ->call('save')
            ->assertHasNoFormErrors();

        $invite->refresh();

        $this->assertSame('Renamed Guest', $invite->name);
        $this->assertSame($originalToken, $invite->token);
    }

    public function test_table_shows_the_qr_code_link_by_default(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->assertTableColumnVisible('rsvp_link')
            ->assertTableColumnStateSet('rsvp_link', $invite->rsvpUrl(), $invite);
    }

    public function test_admin_can_download_qr_code_from_table(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->callAction(TestAction::make('qrCode')->table($invite))
            ->assertFileDownloaded(app(InviteQrCode::class)->filename($invite));
    }

    public function test_admin_can_download_qr_code_as_png(): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            $this->markTestSkipped('PNG output requires the gd or imagick extension.');
        }

        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->callAction(TestAction::make('qrCode')->table($invite), ['format' => QrCodeFormat::Png->value])
            ->assertHasNoFormErrors()
            ->assertFileDownloaded(app(InviteQrCode::class)->filename($invite, QrCodeFormat::Png), contentType: 'image/png');
    }

    public function test_download_rejects_unknown_format(): void
    {
        $this->actingAsAdmin();
        $invite = Invite::factory()->create();

        Livewire::test(ListInvites::class)
            ->callAction(TestAction::make('qrCode')->table($invite), ['format' => 'gif'])
            ->assertHasFormErrors(['format']);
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
            ->assertFileDownloaded('wedding-qr-codes-svg.zip');
    }

    public function test_admin_can_bulk_download_qr_codes_as_png(): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            $this->markTestSkipped('PNG output requires the gd or imagick extension.');
        }

        $this->actingAsAdmin();
        $invites = Invite::factory()->count(2)->create();

        Livewire::test(ListInvites::class)
            ->selectTableRecords($invites)
            ->callAction(TestAction::make('downloadQrCodes')->table()->bulk(), ['format' => QrCodeFormat::Png->value])
            ->assertFileDownloaded('wedding-qr-codes-png.zip');
    }

    public function test_guest_cannot_access_admin_invites(): void
    {
        $this->get('/admin/invites')->assertRedirect('/admin/login');
    }
}
