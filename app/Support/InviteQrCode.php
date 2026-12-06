<?php

namespace App\Support;

use App\Models\Invite;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class InviteQrCode
{
    /**
     * Render the invite's RSVP link as an SVG QR code.
     */
    public function svg(Invite $invite, bool $withXmlHeader = true): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'svgAddXmlHeader' => $withXmlHeader,
            'drawLightModules' => false,
            'connectPaths' => true,
        ]);

        return (new QRCode($options))->render($invite->rsvpUrl());
    }

    public function filename(Invite $invite): string
    {
        return Str::slug($invite->name).'-'.$invite->getKey().'.svg';
    }

    /**
     * Build a ZIP of QR code SVGs for the given invites and return its temporary path.
     *
     * @param  Collection<int, Invite>  $invites
     */
    public function zip(Collection $invites): string
    {
        $path = tempnam(sys_get_temp_dir(), 'invite-qr-').'.zip';

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create QR code archive.');
        }

        foreach ($invites as $invite) {
            $zip->addFromString($this->filename($invite), $this->svg($invite));
        }

        $zip->close();

        return $path;
    }
}
