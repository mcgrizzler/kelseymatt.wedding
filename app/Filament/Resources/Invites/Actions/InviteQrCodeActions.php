<?php

namespace App\Filament\Resources\Invites\Actions;

use App\Models\Invite;
use App\Support\InviteQrCode;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InviteQrCodeActions
{
    /**
     * Show an invite's personal RSVP QR code, with a button to download it as an SVG.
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
                'svg' => app(InviteQrCode::class)->svg($record, withXmlHeader: false),
                'url' => $record->rsvpUrl(),
            ]))
            ->modalWidth('md')
            ->modalSubmitActionLabel('Download SVG')
            ->action(function (Invite $record): StreamedResponse {
                $qrCode = app(InviteQrCode::class);

                return response()->streamDownload(
                    fn () => print ($qrCode->svg($record)),
                    $qrCode->filename($record),
                    ['Content-Type' => 'image/svg+xml'],
                );
            });
    }

    /**
     * Download a ZIP containing an SVG QR code for every selected invite.
     */
    public static function bulkDownload(): BulkAction
    {
        return BulkAction::make('downloadQrCodes')
            ->label('Download QR codes')
            ->icon(Heroicon::OutlinedQrCode)
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): BinaryFileResponse {
                $path = app(InviteQrCode::class)->zip($records);

                return response()
                    ->download($path, 'wedding-qr-codes.zip', ['Content-Type' => 'application/zip'])
                    ->deleteFileAfterSend();
            });
    }
}
