<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Filament\Resources\Quotations\QuotationActions;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Quotation;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Track G (M9): the lead's quotations (create one with the "Create quotation" header action). */
class QuotationsRelationManager extends RelationManager
{
    protected static string $relationship = 'quotations';

    protected static ?string $title = 'Quotations';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', Quotation::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference'),
                TextColumn::make('status')->badge(),
                TextColumn::make('total_pkr')->label('Total')->formatStateUsing(fn ($state): string => QuotationResource::money($state)),
                TextColumn::make('valid_until')->date('j M Y'),
                TextColumn::make('sent_at')->dateTime('d M Y')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('open')->label('Open')->icon('heroicon-o-eye')
                    ->url(fn (Quotation $record): string => QuotationResource::getUrl('view', ['record' => $record])),
                QuotationActions::downloadPdf(),
            ]);
    }
}
