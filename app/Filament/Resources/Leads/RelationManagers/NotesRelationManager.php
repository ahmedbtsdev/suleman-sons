<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Actions\Leads\AddLeadNote;
use App\Enums\LeadNoteType;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** 8.4 notes and activities (call, WhatsApp, email, meeting, site visit). */
class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static ?string $title = 'Notes & activities';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            ToggleButtons::make('type')->options(LeadNoteType::class)->default(LeadNoteType::Note->value)->inline()->required(),
            Textarea::make('body')->required()->rows(4)->maxLength(5000)->columnSpanFull(),
            DateTimePicker::make('occurred_at')->seconds(false)->default(now())->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        /** @var Lead $lead */
        $lead = $this->getOwnerRecord();
        $canWrite = auth()->user()?->can('update', $lead) ?? false;

        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('body')->wrap()->limit(200),
                TextColumn::make('user.name')->label('By')->placeholder('System'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add note')->visible($canWrite)
                    ->using(function (array $data) use ($lead): LeadNote {
                        $user = auth()->user();

                        return app(AddLeadNote::class)->handle(
                            $lead,
                            LeadNoteType::from((string) $data['type']),
                            (string) $data['body'],
                            $user instanceof User ? $user : null,
                            CarbonImmutable::parse($data['occurred_at']),
                        );
                    }),
            ]);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
