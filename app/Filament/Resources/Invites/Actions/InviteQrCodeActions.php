<?php

namespace App\Filament\Resources\Invites\Actions;

use App\Enums\QrCodeFormat;
use App\Models\Invite;
use App\Support\InviteQrCode;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InviteQrCodeActions
{
    /**
     * Show an invite's personal RSVP QR code, with a choice of file formats to download it in.
     */
    public static function view(): Action
    {
        return Action::make('qrCode')
            ->label('QR Code')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading(fn (Invite $record): string => 'QR Code for '.$record->name)
            ->modalDescription('Scanning this code opens this invite\'s personal RSVP page.')
            ->modalContent(fn (Invite $record): View => view('filament.invites.qr-code', [
                'svg' => app(InviteQrCode::class)->inlineSvg($record),
                'url' => $record->rsvpUrl(),
            ]))
            ->schema([
                self::formatSelect(),
            ])
            ->modalWidth('md')
            ->modalSubmitActionLabel('Download')
            ->action(function (Invite $record, array $data): StreamedResponse {
                $qrCode = app(InviteQrCode::class);
                $format = QrCodeFormat::from($data['format']);

                return response()->streamDownload(
                    fn () => print ($qrCode->render($record, $format)),
                    $qrCode->filename($record, $format),
                    ['Content-Type' => $format->mimeType()],
                );
            });
    }

    /**
     * Download a ZIP containing a QR code file for every selected invite.
     */
    public static function bulkDownload(): BulkAction
    {
        return BulkAction::make('downloadQrCodes')
            ->label('Download QR codes')
            ->icon(Heroicon::OutlinedQrCode)
            ->modalHeading('Download QR codes')
            ->modalDescription('You\'ll get a ZIP with one QR code file per selected invite.')
            ->schema([
                self::formatSelect(),
            ])
            ->modalSubmitActionLabel('Download ZIP')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): BinaryFileResponse {
                $format = QrCodeFormat::from($data['format']);
                $path = app(InviteQrCode::class)->zip($records, $format);

                return response()
                    ->download($path, "wedding-qr-codes-{$format->extension()}.zip", ['Content-Type' => 'application/zip'])
                    ->deleteFileAfterSend();
            });
    }

    private static function formatSelect(): Select
    {
        return Select::make('format')
            ->label('File format')
            ->options(QrCodeFormat::options())
            ->default(QrCodeFormat::Svg->value)
            ->selectablePlaceholder(false)
            ->required();
    }
}
