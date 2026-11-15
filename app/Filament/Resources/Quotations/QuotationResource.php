<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quotations;

use App\Actions\Quotations\CreateQuotationFromEstimate;
use App\Enums\QuotationStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Quotations\Pages\CreateQuotation;
use App\Filament\Resources\Quotations\Pages\EditQuotation;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Models\ConstructionStage;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\User;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Quotations\QuotationTotals;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * 7.10 / 5.2 QuotationResource (+ send_quotation): formal quotations with line items, discount, tax,
 * validity and terms; PDF, "Send to customer" (email with PDF, lead → quoted) and the WhatsApp text.
 * Sales see the quotations of their assigned + unassigned leads only. Only drafts are editable.
 */
class QuotationResource extends Resource
{
    protected static ?string $model = Quotation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyRupee;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 27;

    protected static ?string $recordTitleAttribute = 'reference';

    /** @return Builder<Quotation> */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return Quotation::query()->visibleTo($user instanceof User ? $user : null);
    }

    /** Record URLs resolve unscoped so the policy answers 403, not 404 (like LeadResource). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function money(mixed $value): string
    {
        return EstimatePresenter::formatter()->format((string) ($value ?? 0));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Quotation')->columns(3)->schema([
                TextInput::make('reference')->disabled()->dehydrated(false),
                DatePicker::make('valid_until')->label('Valid until')->required(),
                TextInput::make('status_label')->label('Status')->disabled()->dehydrated(false)
                    ->formatStateUsing(fn (?Quotation $record): string => $record?->status->getLabel() ?? 'Draft'),
                Textarea::make('intro_text')->label('Introduction (optional)')->rows(2)->maxLength(5000)->columnSpanFull(),
            ]),
            Section::make('Items')->schema([
                Repeater::make('items')
                    ->relationship('items')
                    ->orderColumn('sort')
                    ->defaultItems(0)
                    ->addActionLabel('Add line')
                    ->columns(12)
                    ->live(debounce: 500)
                    ->schema([
                        TextInput::make('description')->required()->maxLength(500)->columnSpan(5),
                        TextInput::make('unit')->maxLength(30)->placeholder('lump sum / sq ft')->columnSpan(2),
                        TextInput::make('qty')->numeric()->minValue(0)->default(1)->required()->columnSpan(2),
                        TextInput::make('rate')->label('Rate (PKR)')->numeric()->minValue(0)->default(0)->required()->columnSpan(3),
                        Select::make('construction_stage_id')->label('Stage (optional)')->columnSpan(6)
                            ->options(fn (): array => ConstructionStage::query()->orderBy('sort')->get()
                                ->mapWithKeys(fn (ConstructionStage $s): array => [$s->getKey() => (string) EstimatePresenter::name($s)])->all()),
                        TextInput::make('amount_preview')->label('Amount')->disabled()->dehydrated(false)->columnSpan(6)
                            ->formatStateUsing(fn (Get $get): string => self::money(QuotationTotals::amount($get('qty'), $get('rate')))),
                    ]),
            ]),
            Section::make('Totals')->columns(3)->schema([
                TextInput::make('discount_pkr')->label('Discount (PKR)')->numeric()->minValue(0)->default(0)->live(debounce: 500),
                TextInput::make('tax_pct')->label('Tax %')->numeric()->minValue(0)->maxValue(100)->default(0)->live(debounce: 500),
                TextInput::make('totals_preview')->label('Total')->disabled()->dehydrated(false)
                    ->formatStateUsing(fn (Get $get): string => self::previewTotal($get)),
            ]),
            Section::make('Terms and notes')->schema([
                Textarea::make('terms_text')->label('Terms')->rows(5)->maxLength(10000)
                    ->helperText('Defaults to Quotation settings → default terms (PLACEHOLDER until the client writes them).'),
                Textarea::make('internal_notes')->label('Internal notes (never on the PDF)')->rows(2)->maxLength(5000),
            ]),
        ]);
    }

    private static function previewTotal(Get $get): string
    {
        $subtotal = 0;
        foreach ((array) ($get('items') ?? []) as $item) {
            if (is_array($item)) {
                $subtotal += QuotationTotals::amount($item['qty'] ?? 0, $item['rate'] ?? 0);
            }
        }
        $totals = QuotationTotals::compute($subtotal, (int) ($get('discount_pkr') ?? 0), $get('tax_pct') ?? 0);

        return self::money($totals['total_pkr']).' (subtotal '.self::money($totals['subtotal_pkr']).')';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Quotation')->columns(4)->schema([
                TextEntry::make('reference')->copyable(),
                TextEntry::make('status')->badge(),
                TextEntry::make('lead.reference')->label('Lead')
                    ->url(fn (Quotation $record): ?string => (auth()->user()?->can('view', $record->lead) ?? false)
                        ? LeadResource::getUrl('view', ['record' => $record->lead]) : null),
                TextEntry::make('lead.name')->label('Customer'),
                TextEntry::make('estimate.reference')->label('From estimate')->placeholder('—'),
                TextEntry::make('valid_until')->date('j M Y')->placeholder('—'),
                TextEntry::make('sent_at')->dateTime('d M Y H:i')->placeholder('Not sent'),
                TextEntry::make('creator.name')->label('Created by')->placeholder('—'),
                TextEntry::make('intro_text')->label('Introduction')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->table([
                    RepeatableEntry\TableColumn::make('Description'),
                    RepeatableEntry\TableColumn::make('Qty'),
                    RepeatableEntry\TableColumn::make('Unit'),
                    RepeatableEntry\TableColumn::make('Rate'),
                    RepeatableEntry\TableColumn::make('Amount'),
                ])->schema([
                    TextEntry::make('description'),
                    TextEntry::make('qty')->formatStateUsing(fn ($state): string => EstimatePresenter::number($state)),
                    TextEntry::make('unit')->placeholder('—'),
                    TextEntry::make('rate')->formatStateUsing(fn ($state): string => self::money($state)),
                    TextEntry::make('amount_pkr')->formatStateUsing(fn ($state): string => self::money($state)),
                ]),
            ]),
            Section::make('Totals')->columns(4)->schema([
                TextEntry::make('subtotal_pkr')->label('Subtotal')->formatStateUsing(fn ($state): string => self::money($state)),
                TextEntry::make('discount_pkr')->label('Discount')->formatStateUsing(fn ($state): string => self::money($state)),
                TextEntry::make('tax_pkr')->label('Tax')->formatStateUsing(fn ($state, Quotation $record): string => self::money($state).' ('.EstimatePresenter::number($record->tax_pct).' %)'),
                TextEntry::make('total_pkr')->label('Total')->weight('bold')->formatStateUsing(fn ($state): string => self::money($state)),
            ]),
            Section::make('Terms and notes')->collapsed()->schema([
                TextEntry::make('terms_text')->label('Terms')->placeholder('—'),
                TextEntry::make('internal_notes')->label('Internal notes')->placeholder('—')->color('danger'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['lead']))
            ->columns([
                TextColumn::make('reference')->searchable()->copyable(),
                TextColumn::make('created_at')->since()->sortable(),
                TextColumn::make('lead.name')->label('Customer')->searchable(),
                TextColumn::make('lead.reference')->label('Lead')->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('total_pkr')->label('Total')->sortable()->formatStateUsing(fn ($state): string => self::money($state)),
                TextColumn::make('valid_until')->date('j M Y')->sortable()
                    ->color(fn (Quotation $record): ?string => $record->status === QuotationStatus::Sent && $record->isPastValidity() ? 'danger' : null),
                TextColumn::make('sent_at')->dateTime('d M Y')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(QuotationStatus::class)->multiple(),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    EditAction::make(),
                    QuotationActions::downloadPdf(),
                    QuotationActions::send(),
                    QuotationActions::whatsapp(),
                ]),
            ]);
    }

    /**
     * Leads the current user may quote (for the create page).
     *
     * @return array<int, string>
     */
    public static function leadOptions(string $search = ''): array
    {
        $user = auth()->user();

        return Lead::query()->visibleTo($user instanceof User ? $user : null)
            ->where('is_spam', false)
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('reference', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
            ->latest()->limit(50)->get()
            ->mapWithKeys(fn (Lead $l): array => [$l->getKey() => "{$l->reference} · {$l->name}"])->all();
    }

    /** @return array<int, string> */
    public static function estimateOptions(mixed $leadId): array
    {
        $lead = filled($leadId) ? Lead::query()->find($leadId) : null;

        return $lead !== null ? CreateQuotationFromEstimate::estimateOptions($lead) : [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotations::route('/'),
            'create' => CreateQuotation::route('/create'),
            'view' => ViewQuotation::route('/{record}'),
            'edit' => EditQuotation::route('/{record}/edit'),
        ];
    }
}
