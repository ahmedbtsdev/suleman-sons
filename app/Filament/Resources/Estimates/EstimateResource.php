<?php

declare(strict_types=1);

namespace App\Filament\Resources\Estimates;

use App\Enums\EstimateSource;
use App\Filament\Resources\Estimates\Pages\ListEstimates;
use App\Filament\Resources\Estimates\Pages\ViewEstimate;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Estimate;
use App\Services\Leads\LeadPresenter;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Saved estimates (7.10; Phase 1 per 18.0): internal ranges with a PLACEHOLDER badge while the rate
 * version is not client-verified, and the linked lead. Read-only; M9 adds the PDF, email and "Create quotation" (ViewEstimate).
 */
class EstimateResource extends Resource
{
    protected static ?string $model = Estimate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 25;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function range(Estimate $e): ?string
    {
        if ($e->internal_total_min_pkr === null || $e->internal_total_max_pkr === null) {
            return null;
        }

        return LeadPresenter::money($e->internal_total_min_pkr).' – '.LeadPresenter::money($e->internal_total_max_pkr);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['package', 'tier', 'rateVersion', 'lead']))
            ->columns([
                TextColumn::make('reference')->searchable()->copyable(),
                TextColumn::make('created_at')->since()->sortable(),
                TextColumn::make('source')->badge(),
                TextColumn::make('package.name')->label('Package'),
                TextColumn::make('tier.name')->label('Quality'),
                TextColumn::make('total_covered_sqft')->label('Covered sq ft')->numeric(),
                IconColumn::make('priced')->boolean(),
                TextColumn::make('range')->label('Internal range')->state(fn (Estimate $r): ?string => self::range($r))->placeholder('—'),
                TextColumn::make('placeholder')->label('')->badge()->color('danger')
                    ->state(fn (Estimate $r): ?string => $r->rateVersion !== null && ! $r->rateVersion->is_verified ? 'PLACEHOLDER' : null),
                IconColumn::make('prices_visible')->label('Shown')->boolean(),
                TextColumn::make('lead.reference')->label('Lead')->placeholder('—')
                    ->url(fn (Estimate $r): ?string => $r->lead !== null && (auth()->user()?->can('view', $r->lead) ?? false)
                        ? LeadResource::getUrl('view', ['record' => $r->lead]) : null),
            ])
            ->filters([
                SelectFilter::make('source')->options(EstimateSource::class)->default(EstimateSource::Public->value),
                TernaryFilter::make('lead_id')->label('Linked to a lead')->nullable(),
                TernaryFilter::make('priced'),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Estimate')->columns(3)->schema([
                TextEntry::make('reference'),
                TextEntry::make('source')->badge(),
                TextEntry::make('created_at')->dateTime(),
                TextEntry::make('package.name')->label('Package'),
                TextEntry::make('tier.name')->label('Quality'),
                TextEntry::make('rateVersion.code')->label('Rate version')
                    ->badge()->color(fn (Estimate $r): string => $r->rateVersion?->is_verified ? 'success' : 'danger')
                    ->suffix(fn (Estimate $r): string => $r->rateVersion?->is_verified ? '' : ' (PLACEHOLDER)'),
                TextEntry::make('plot_area_sqft')->label('Plot area (sq ft)'),
                TextEntry::make('floors'),
                TextEntry::make('total_covered_sqft')->label('Total covered (sq ft)'),
                TextEntry::make('range')->label('Internal range')->state(fn (Estimate $r): ?string => self::range($r))->placeholder('Not priced'),
                TextEntry::make('unpriced_reason')->placeholder('—'),
                TextEntry::make('prices_visible')->label('Shown to customer')->formatStateUsing(fn ($state): string => $state ? 'Yes' : 'No'),
                TextEntry::make('lead.reference')->label('Lead')->placeholder('Not linked'),
            ]),
            Section::make('Input and breakdown')->collapsed()->schema([
                // Track G: CodeEntry needs phiki/phiki (not installed; the page crashed), so plain pre-formatted JSON.
                TextEntry::make('input')->html()->state(fn (Estimate $r): string => self::json($r->input)),
                TextEntry::make('breakdown')->html()->state(fn (Estimate $r): string => self::json($r->breakdown)),
            ]),
        ]);
    }

    /** Escaped, pre-formatted JSON for the infolist. */
    public static function json(mixed $value): string
    {
        return '<pre style="font-size:12px;white-space:pre-wrap;">'.e((string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre>';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEstimates::route('/'),
            'view' => ViewEstimate::route('/{record}'),
        ];
    }
}
