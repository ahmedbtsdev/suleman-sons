<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrackingEvents;

use App\Enums\TrackingEventType;
use App\Filament\Resources\TrackingEvents\Pages\ListTrackingEvents;
use App\Models\TrackingEvent;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** 8.1 click and funnel events (read-only for every role that has it, 5.2). */
class TrackingEventResource extends Resource
{
    protected static ?string $model = TrackingEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRays;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Tracking events';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('event')->badge()->formatStateUsing(fn (string $state): string => TrackingEventType::tryFrom($state)?->getLabel() ?? $state),
                TextColumn::make('target')->placeholder('—'),
                TextColumn::make('page_path')->label('Page')->placeholder('—'),
                TextColumn::make('session_id')->label('Session')->limit(12)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('utm.utm_source')->label('UTM source')->placeholder('—')->toggleable(),
                TextColumn::make('utm.utm_campaign')->label('UTM campaign')->placeholder('—')->toggleable(),
                TextColumn::make('lead.reference')->label('Lead')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event')->options(TrackingEventType::class)->multiple(),
                Filter::make('created')->schema([
                    DatePicker::make('from'),
                    DatePicker::make('until'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTrackingEvents::route('/')];
    }
}
