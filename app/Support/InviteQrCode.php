<?php

namespace App\Support;

use App\Enums\QrCodeFormat;
use App\Models\Invite;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Linkxtr\QrCode\Facades\QrCode;
use Linkxtr\QrCode\Support\QrCodeResult;
use RuntimeException;
use ZipArchive;

class InviteQrCode
{
    /**
     * Render the invite's RSVP link as a QR code file in the given format.
     */
    public function render(Invite $invite, QrCodeFormat $format = QrCodeFormat::Svg): string
    {
        return (string) $this->generate($invite, $format);
    }

    /**
     * Render the invite's RSVP link as inline SVG markup (no XML header) for embedding in HTML.
     */
    public function inlineSvg(Invite $invite): string
    {
        return $this->generate($invite, QrCodeFormat::Svg)->toHtml();
    }

    public function filename(Invite $invite, QrCodeFormat $format = QrCodeFormat::Svg): string
    {
        return Str::slug($invite->name).'-'.$invite->getKey().'.'.$format->extension();
    }

    /**
     * Build a ZIP of QR code files for the given invites and return its temporary path.
     *
     * @param  Collection<int, Invite>  $invites
     */
    public function zip(Collection $invites, QrCodeFormat $format = QrCodeFormat::Svg): string
    {
        $path = tempnam(sys_get_temp_dir(), 'invite-qr-').'.zip';

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create QR code archive.');
        }

        foreach ($invites as $invite) {
            $zip->addFromString($this->filename($invite, $format), $this->render($invite, $format));
        }

        $zip->close();

        return $path;
    }

    private function generate(Invite $invite, QrCodeFormat $format): QrCodeResult
    {
        return QrCode::format($format->value)
            ->size($format->size())
            ->margin(4)
            ->errorCorrection('M')
            ->generate($invite->rsvpUrl());
    }
}
