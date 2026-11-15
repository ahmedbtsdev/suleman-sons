<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use App\Models\MediaAsset;
use App\Services\Content\ContentVersion;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

/** Shared columns/fields of content resources. */
final class ContentTable
{
    /** @return list<mixed> */
    public static function statusColumns(): array
    {
        return [
            TextColumn::make('status')->badge()->sortable(),
            IconColumn::make('pending_changes')->label('Draft')->boolean()
                ->state(fn ($record): bool => method_exists($record, 'hasPendingChanges') && $record->hasPendingChanges())
                ->trueIcon('heroicon-o-pencil-square')->falseIcon(null)->tooltip('Unpublished changes'),
            TextColumn::make('published_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')->options(ContentStatus::class);
    }

    public static function mediaSelect(string $name, string $label = 'Image'): Select
    {
        return Select::make($name)->label($label)
            ->options(fn (): array => MediaAsset::query()->orderBy('title')->pluck('title', 'id')->all())
            ->searchable();
    }

    /** Reordering and visibility toggles act on the live rows directly; bump the public version. */
    public static function afterLiveChange(): void
    {
        ContentVersion::bump();
    }
}
