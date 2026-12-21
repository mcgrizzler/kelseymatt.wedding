<?php

namespace App\Filament\Resources\Invites\Schemas;

use App\Models\Invite;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class InviteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->email()
                    ->maxLength(255)
                    ->helperText('Optional. Leave blank for paper-only invites (use the QR code instead).'),

                TextInput::make('max_guests')
                    ->label('Max Guests Allowed')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(10)
                    ->default(1)
                    ->required(),

                TextInput::make('rsvp_link')
                    ->label('RSVP / QR Code Link')
                    ->helperText('This is the link the QR code opens. It\'s unique to this invite.')
                    ->formatStateUsing(fn (?Invite $record): ?string => $record?->rsvpUrl())
                    ->readOnly()
                    ->dehydrated(false)
                    ->copyable(copyMessage: 'Link copied')
                    ->prefixAction(
                        Action::make('openRsvpLink')
                            ->label('Open link')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(fn (?Invite $record): ?string => $record?->rsvpUrl(), shouldOpenInNewTab: true),
                    )
                    ->visibleOn('edit')
                    ->columnSpanFull(),
            ]);
    }
}
