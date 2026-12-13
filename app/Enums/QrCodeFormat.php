<?php

namespace App\Enums;

enum QrCodeFormat: string
{
    case Svg = 'svg';
    case Png = 'png';
    case Eps = 'eps';

    public function label(): string
    {
        return match ($this) {
            QrCodeFormat::Svg => 'SVG (vector, best for printing)',
            QrCodeFormat::Png => 'PNG (image, works everywhere)',
            QrCodeFormat::Eps => 'EPS (vector, for print shops)',
        };
    }

    public function extension(): string
    {
        return $this->value;
    }

    public function mimeType(): string
    {
        return match ($this) {
            QrCodeFormat::Svg => 'image/svg+xml',
            QrCodeFormat::Png => 'image/png',
            QrCodeFormat::Eps => 'application/postscript',
        };
    }

    /**
     * Pixel size to render at. Raster output is rendered larger so it stays sharp when printed.
     */
    public function size(): int
    {
        return match ($this) {
            QrCodeFormat::Png => 1200,
            default => 600,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (QrCodeFormat $format): array => [$format->value => $format->label()])
            ->all();
    }
}
