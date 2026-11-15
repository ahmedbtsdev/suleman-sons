<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\LeadSubmission;
use Filament\Actions\Action;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** 8.5 raw submissions (read-only; they survive merges). PII in the payload is masked per permission. */
class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Submissions';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->copyable(),
                TextColumn::make('form')->badge(),
                TextColumn::make('created_at')->dateTime('d M Y H:i'),
                TextColumn::make('estimate.reference')->label('Estimate')->placeholder('—'),
                IconColumn::make('honeypot_tripped')->label('Honeypot')->boolean(),
                IconColumn::make('too_fast')->label('Too fast')->boolean(),
                IconColumn::make('captcha_passed')->label('Captcha')->boolean()->placeholder('n/a'),
            ])
            ->recordActions([
                Action::make('payload')->label('Payload')->icon('heroicon-o-code-bracket')
                    ->modalSubmitAction(false)
                    ->schema([
                        KeyValueEntry::make('payload')->state(fn (LeadSubmission $record): array => self::flatPayload($record)),
                    ]),
            ]);
    }

    /** @return array<string, string> */
    public static function flatPayload(LeadSubmission $record): array
    {
        $out = [];
        foreach ((array) $record->payload as $key => $value) {
            $value = is_array($value) ? (string) json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
            $out[(string) $key] = match ($key) {
                'phone' => (string) LeadResource::phone($value),
                'email' => (string) LeadResource::email($value),
                default => $value,
            };
        }

        return $out;
    }
}
