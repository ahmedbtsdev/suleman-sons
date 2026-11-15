<?php

declare(strict_types=1);

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Models\ContentRevision;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Revisions of a draftable record (6.2): view, compare with live, restore to draft (never publishes). */
class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    protected static ?string $title = 'Revisions';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return EditDraftableRecord::isDraftable($ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->defaultSort('version', 'desc')
            ->columns([
                TextColumn::make('version')->prefix('v'),
                TextColumn::make('event')->badge(),
                TextColumn::make('created_at')->label('Date')->dateTime(),
                TextColumn::make('user.name')->label('User')->placeholder('System'),
                TextColumn::make('note')->limit(60),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalSubmitAction(false)
                    ->schema(fn (ContentRevision $record): array => [
                        Section::make('Snapshot v'.$record->version)->schema(
                            collect($record->data['attributes'] ?? [])->map(fn ($value, $key) => TextEntry::make('snap_'.$key)
                                ->label((string) $key)
                                ->state(self::display($value)))->values()->all()
                        ),
                    ]),
                Action::make('compare')
                    ->label('Compare with live')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->modalSubmitAction(false)
                    ->schema(fn (ContentRevision $record): array => [
                        Section::make('Changed fields (revision → live)')->schema($this->diffEntries($record)),
                    ]),
                Action::make('restore')
                    ->label('Restore to draft')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->requiresConfirmation()
                    ->modalDescription('The snapshot is copied into the draft (pending changes). The live site does not change until you publish.')
                    ->action(function (ContentRevision $record): void {
                        $owner = $this->getOwnerRecord();
                        $owner->restoreRevision($record, auth()->user());
                        Notification::make()->success()->title('Revision v'.$record->version.' restored to draft')->send();
                        $this->redirect(request()->header('Referer') ?? url()->previous());
                    }),
            ]);
    }

    /** @return list<TextEntry> */
    private function diffEntries(ContentRevision $revision): array
    {
        $live = $this->getOwnerRecord()->snapshot()['attributes'];
        $entries = [];

        foreach ($revision->data['attributes'] ?? [] as $key => $value) {
            if (($live[$key] ?? null) != $value) {
                $entries[] = TextEntry::make('diff_'.$key)->label((string) $key)
                    ->state(self::display($value).'  →  '.self::display($live[$key] ?? null));
            }
        }

        return $entries === [] ? [TextEntry::make('none')->hiddenLabel()->state('No differences.')] : $entries;
    }

    private static function display(mixed $value): string
    {
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

        return $value === null ? '—' : (string) $value;
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }
}
