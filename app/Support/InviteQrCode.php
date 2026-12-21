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
     * Height of the name-and-link band under the QR code, as a fraction of the QR code's size.
     */
    private const LABEL_BAND_RATIO = 0.2;

    /**
     * Render the invite's RSVP link as a QR code file in the given format.
     */
    public function render(Invite $invite, QrCodeFormat $format = QrCodeFormat::Svg): string
    {
        $qrCode = (string) $this->generate($invite, $format);

        return match ($format) {
            QrCodeFormat::Svg => '<?xml version="1.0" encoding="UTF-8"?>'."\n".$this->labelSvg($qrCode, $invite, $format->size()),
            QrCodeFormat::Png => $this->labelPng($qrCode, $invite, $format->size()),
            QrCodeFormat::Eps => $this->labelEps($qrCode, $invite, $format->size()),
        };
    }

    /**
     * Render the invite's labelled QR code as inline SVG markup (no XML header) for embedding in HTML.
     */
    public function inlineSvg(Invite $invite): string
    {
        return $this->labelSvg((string) $this->generate($invite, QrCodeFormat::Svg), $invite, QrCodeFormat::Svg->size());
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

    /**
     * Work out where the name and link go in the band below a QR code of the given size.
     *
     * Font sizes shrink to fit long names and links within the image width.
     *
     * @return array{bandHeight: int, lines: list<array{text: string, fontSize: float, baseline: float, color: array{int, int, int}}>}
     */
    private function labelLayout(Invite $invite, int $size): array
    {
        $bandHeight = (int) round($size * self::LABEL_BAND_RATIO);
        $maxWidth = $size * 0.88;

        $line = fn (string $text, float $fontSize, float $baseline, array $color): array => [
            'text' => $text,
            'fontSize' => $this->fitFontSize($text, $fontSize, $maxWidth),
            'baseline' => $size + $bandHeight * $baseline,
            'color' => $color,
        ];

        return [
            'bandHeight' => $bandHeight,
            'lines' => [
                $line($invite->name, $size * 0.065, 0.36, [31, 77, 54]),
                $line(preg_replace('#^https?://#', '', $invite->rsvpUrl()), $size * 0.036, 0.72, [45, 115, 80]),
            ],
        ];
    }

    /**
     * Shrink a pixel font size until the text fits within the given width.
     */
    private function fitFontSize(string $text, float $fontSize, float $maxWidth): float
    {
        $width = $this->textWidth($text, $fontSize);

        return $width > $maxWidth ? $fontSize * $maxWidth / $width : $fontSize;
    }

    /**
     * Measure text set in the bundled font, in pixels.
     */
    private function textWidth(string $text, float $fontSize): float
    {
        $box = imagettfbbox($this->pointsFromPixels($fontSize), 0, $this->fontPath(), $text);

        return (float) ($box[2] - $box[0]);
    }

    /**
     * GD measures fonts in points at 96 dpi.
     */
    private function pointsFromPixels(float $pixels): float
    {
        return $pixels * 0.75;
    }

    private function fontPath(): string
    {
        return resource_path('fonts/EBGaramond.ttf');
    }

    private function labelSvg(string $qrCode, Invite $invite, int $size): string
    {
        $layout = $this->labelLayout($invite, $size);
        $height = $size + $layout['bandHeight'];
        $qrCode = trim(preg_replace('/^<\?xml[^>]*\?>/', '', $qrCode));

        $text = collect($layout['lines'])->map(fn (array $line): string => sprintf(
            '<text x="%s" y="%s" text-anchor="middle" font-family="\'EB Garamond\', Garamond, \'Times New Roman\', serif" font-size="%s" fill="rgb(%s)">%s</text>',
            $size / 2,
            round($line['baseline'], 2),
            round($line['fontSize'], 2),
            implode(',', $line['color']),
            e($line['text']),
        ))->implode('');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d"><rect x="0" y="0" width="%1$d" height="%2$d" fill="#ffffff"/>%3$s%4$s</svg>',
            $size,
            $height,
            $qrCode,
            $text,
        );
    }

    private function labelPng(string $qrCode, Invite $invite, int $size): string
    {
        $layout = $this->labelLayout($invite, $size);
        $source = imagecreatefromstring($qrCode);
        $canvas = imagecreatetruecolor($size, $size + $layout['bandHeight']);

        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

        foreach ($layout['lines'] as $line) {
            $points = $this->pointsFromPixels($line['fontSize']);
            $x = (int) round(($size - $this->textWidth($line['text'], $line['fontSize'])) / 2);

            imagettftext($canvas, $points, 0, $x, (int) round($line['baseline']), imagecolorallocate($canvas, ...$line['color']), $this->fontPath(), $line['text']);
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    /**
     * Grow the EPS canvas downwards and set the label in Times-Roman, which every PostScript interpreter has.
     */
    private function labelEps(string $qrCode, Invite $invite, int $size): string
    {
        $layout = $this->labelLayout($invite, $size);
        $band = $layout['bandHeight'];
        $height = $size + $band;

        $text = collect($layout['lines'])->map(function (array $line) use ($size, $height): string {
            $string = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($line['text']));
            $color = implode(' ', array_map(fn (int $channel): string => round($channel / 255, 3), $line['color']));

            // Times-Roman runs slightly wider than EB Garamond, so set it a touch smaller.
            return sprintf(
                "%s rgb /Times-Roman findfont %s scalefont setfont (%s) dup stringwidth pop %d exch sub 2 div %s m show\n",
                $color,
                round($line['fontSize'] * 0.95, 2),
                $string,
                $size,
                round($height - $line['baseline'], 2),
            );
        })->implode('');

        $label = "n 0 0 m {$size} 0 l {$size} {$height} l 0 {$height} l z 1 1 1 rgb f\n{$text}0 {$band} t\n";

        return str_replace(
            ["%%BoundingBox: 0 0 {$size} {$size}", "%%EndProlog\n"],
            ["%%BoundingBox: 0 0 {$size} {$height}", "%%EndProlog\n{$label}"],
            $qrCode,
        );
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
