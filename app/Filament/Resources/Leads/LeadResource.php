<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Leads\RelationManagers\FollowUpsRelationManager;
use App\Filament\Resources\Leads\RelationManagers\NotesRelationManager;
use App\Filament\Resources\Leads\RelationManagers\QuotationsRelationManager;
use App\Filament\Resources\Leads\RelationManagers\SubmissionsRelationManager;
use App\Filament\Resources\Quotations\QuotationActions;
use App\Http\Requests\Api\V1\StoreEnquiryRequest;
use App\Models\Lead;
use App\Models\Tag;
use App\Models\User;
use App\Services\Leads\LeadPresenter;
use App\Services\Leads\PhoneNormalizer;
use App\Support\PiiMasker;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** 8.6 LeadResource: tabs, filters, actions, timeline, PII masking (5.2), export (export_leads). */
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?bool $shouldSplitGlobalSearchTerms = false;

    /** 5.2 step 4: sales see assigned + unassigned only; the list is filtered like the policy. */
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        return parent::getEloquentQuery()->visibleTo($user instanceof User ? $user : null);
    }

    /** Direct URLs resolve every lead; LeadPolicy then answers 403 for one outside the sales scope (test 19). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function canSeePii(): bool
    {
        return Auth::user()?->can('view_lead_pii_unmasked') ?? false;
    }

    public static function phone(?string $phone): ?string
    {
        return self::canSeePii() ? $phone : PiiMasker::phone($phone);
    }

    public static function email(?string $email): ?string
    {
        return self::canSeePii() ? $email : PiiMasker::email($email);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('phone')->label('Phone / WhatsApp')->required()->maxLength(30)
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! PhoneNormalizer::isValid(is_string($value) ? $value : null)) {
                            $fail(StoreEnquiryRequest::MSG_PHONE);
                        }
                    })
                    ->visible(fn (?Lead $record): bool => $record === null || self::canSeePii()),
                TextInput::make('email')->email()->maxLength(191)
                    ->visible(fn (?Lead $record): bool => $record === null || self::canSeePii()),
                TextInput::make('city_location')->label('City and project location')->required()->maxLength(255),
                TextInput::make('preferred_contact_time')->maxLength(60),
                Select::make('source')->options(LeadSource::manualOptions())->required()
                    ->default(LeadSource::Phone->value)
                    ->visibleOn('create'),
            ]),
            Section::make('Project')->columns(2)->schema([
                Select::make('project_type')->required()
                    ->options(array_combine(StoreEnquiryRequest::PROJECT_TYPES, StoreEnquiryRequest::PROJECT_TYPES)),
                TextInput::make('plot_size_text')->label('Plot size')->maxLength(120),
                TextInput::make('floors_text')->label('Floors')->maxLength(60),
                TextInput::make('construction_type')->maxLength(60),
                TextInput::make('budget_text')->label('Budget range')->maxLength(120),
                TextInput::make('start_timeframe')->label('Expected start')->maxLength(60),
                Textarea::make('details')->columnSpanFull()->rows(4),
            ]),
            Section::make('Handling')->columns(2)->schema([
                Select::make('priority')->options(LeadPriority::class)->default(LeadPriority::Normal->value)->required(),
                Select::make('tags')->relationship('tags', 'name')->multiple()->preload()->searchable()
                    ->createOptionForm([TextInput::make('name')->required()->maxLength(60)])
                    ->createOptionUsing(fn (array $data): int => (int) Tag::findOrCreateByName((string) $data['name'])->getKey()),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Lead')->columnSpan(2)->columns(2)->schema([
                    TextEntry::make('reference')->copyable(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('name'),
                    TextEntry::make('phone')->formatStateUsing(fn (?string $state): ?string => self::phone($state))
                        ->url(fn (Lead $record): ?string => self::canSeePii() ? $record->whatsappUrl() : null, shouldOpenInNewTab: true),
                    TextEntry::make('email')->formatStateUsing(fn (?string $state): ?string => self::email($state))->placeholder('—'),
                    TextEntry::make('city_location')->label('Location'),
                    TextEntry::make('project_type'),
                    TextEntry::make('plot_size_text')->label('Plot size')->placeholder('—'),
                    TextEntry::make('floors_text')->label('Floors')->placeholder('—'),
                    TextEntry::make('construction_type')->placeholder('—'),
                    TextEntry::make('budget_text')->label('Budget')->placeholder('—'),
                    TextEntry::make('start_timeframe')->label('Expected start')->placeholder('—'),
                    TextEntry::make('preferred_contact_time')->placeholder('—'),
                    TextEntry::make('details')->columnSpanFull()->placeholder('—'),
                ]),
                Section::make('Handling')->columnSpan(1)->schema([
                    TextEntry::make('source')->badge(),
                    TextEntry::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                    TextEntry::make('priority')->badge(),
                    TextEntry::make('tags.name')->badge()->placeholder('—'),
                    TextEntry::make('returning')->label('')->badge()->color('info')
                        ->state(fn (Lead $record): ?string => $record->isReturningCustomer() ? 'Returning customer' : null),
                    TextEntry::make('submissions_count')->label('Submissions'),
                    TextEntry::make('spam_score')->visible(fn (Lead $record): bool => $record->spam_score > 0 || $record->is_spam),
                    TextEntry::make('captcha_unverified')->label('Captcha')->badge()->color('warning')
                        ->state(fn (Lead $record): ?string => $record->captcha_unverified ? 'Not verified (provider down)' : null),
                    TextEntry::make('latest_estimate')->label('Latest estimate')
                        ->state(fn (Lead $record): ?string => $record->latestEstimate ? LeadPresenter::estimateSummary($record->latestEstimate) : null)
                        ->placeholder('—'),
                    TextEntry::make('attachments')->label('Attachments')->html()
                        ->state(fn (Lead $record): ?string => self::attachmentLinks($record))->placeholder('—'),
                    TextEntry::make('lost_reason')->visible(fn (Lead $record): bool => $record->lost_reason !== null),
                    TextEntry::make('won_value_pkr')->label('Won value')->visible(fn (Lead $record): bool => $record->won_value_pkr !== null)
                        ->formatStateUsing(fn ($state): string => LeadPresenter::money((int) $state)),
                    TextEntry::make('utm')->label('Attribution')
                        ->state(fn (Lead $record): ?string => trim(LeadPresenter::utmSummary($record).' '.($record->landing_page ?? '')) ?: null)
                        ->placeholder('—'),
                    TextEntry::make('created_at')->dateTime(),
                ]),
            ]),
            Section::make('Timeline')->columnSpanFull()->schema([
                ViewEntry::make('timeline')->hiddenLabel()->view('filament.leads.timeline'),
            ]),
        ]);
    }

    public static function attachmentLinks(Lead $lead): ?string
    {
        $links = $lead->getMedia(Lead::DRAWINGS)->map(fn ($media): string => sprintf(
            '<a class="text-primary-600 underline" href="%s">%s</a> (%s)',
            e(route('leads.attachments.download', ['lead' => $lead->getKey(), 'media' => $media->getKey()])),
            e($media->name),
            e($media->human_readable_size),
        ));

        return $links->isEmpty() ? null : $links->implode('<br>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignee', 'tags', 'nextFollowUp', 'latestEstimate.rateVersion']))
            ->columns([
                TextColumn::make('reference')->searchable()->sortable()->copyable(),
                TextColumn::make('created_at')->label('Created')->since()->sortable()
                    ->tooltip(fn (Lead $record): string => (string) $record->created_at?->format('d M Y H:i')),
                TextColumn::make('name')->searchable()->limit(30),
                TextColumn::make('phone')->formatStateUsing(fn (?string $state): ?string => self::phone($state))
                    ->url(fn (Lead $record): ?string => self::canSeePii() ? $record->whatsappUrl() : null, shouldOpenInNewTab: true)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(function (Builder $q) use ($search): void {
                        $q->where('phone_e164', 'like', '%'.preg_replace('/\D/', '', $search).'%');
                        if (($e164 = PhoneNormalizer::toE164($search)) !== null) {
                            $q->orWhere('phone_e164', $e164);
                        }
                    })),
                TextColumn::make('city_location')->label('City')->limit(25)->toggleable(),
                TextColumn::make('project_type')->toggleable(),
                TextColumn::make('plot_size_text')->label('Plot')->toggleable(),
                TextColumn::make('source')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextColumn::make('nextFollowUp.due_at')->label('Next follow-up')->dateTime('d M H:i')
                    ->color(fn (Lead $record): ?string => $record->nextFollowUp?->isOverdue() ? 'danger' : null)->toggleable(),
                TextColumn::make('estimate_range')->label('Estimate (internal)')->toggleable()
                    ->state(function (Lead $record): ?string {
                        $e = $record->latestEstimate;
                        if ($e === null || $e->internal_total_min_pkr === null) {
                            return null;
                        }

                        return LeadPresenter::money($e->internal_total_min_pkr).' – '.LeadPresenter::money((int) $e->internal_total_max_pkr)
                            .($e->rateVersion?->is_verified ? '' : ' · PLACEHOLDER');
                    }),
                TextColumn::make('tags.name')->badge()->toggleable(),
            ])
            ->filters([
                Filter::make('created')->schema([
                    DatePicker::make('from')->label('Created from'),
                    DatePicker::make('until')->label('Created until'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
                SelectFilter::make('source')->options(LeadSource::class)->multiple(),
                SelectFilter::make('status')->options(LeadStatus::class)->multiple(),
                SelectFilter::make('assigned_to')->label('Assigned to')->relationship('assignee', 'name'),
                SelectFilter::make('project_type')->options(array_combine(StoreEnquiryRequest::PROJECT_TYPES, StoreEnquiryRequest::PROJECT_TYPES)),
                Filter::make('city')->schema([TextInput::make('city')->label('City contains')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['city'] ?? null, fn (Builder $q, $c) => $q->where('city_location', 'like', "%{$c}%"))),
                TernaryFilter::make('has_estimate')->label('Has estimate')->nullable()->attribute('latest_estimate_id'),
                TernaryFilter::make('has_attachment')->label('Has attachment')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('media', fn (Builder $m) => $m->where('collection_name', Lead::DRAWINGS)),
                        false: fn (Builder $query) => $query->whereDoesntHave('media', fn (Builder $m) => $m->where('collection_name', Lead::DRAWINGS)),
                    ),
                SelectFilter::make('tags')->relationship('tags', 'name')->multiple(),
                Filter::make('utm')->schema([
                    TextInput::make('utm_source')->label('UTM source'),
                    TextInput::make('utm_campaign')->label('UTM campaign'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['utm_source'] ?? null, fn (Builder $q, $v) => $q->where('utm_source', $v))
                    ->when($data['utm_campaign'] ?? null, fn (Builder $q, $v) => $q->where('utm_campaign', $v))),
                Filter::make('duplicates')->label('Duplicates only (repeat submissions)')
                    ->query(fn (Builder $query): Builder => $query->where('submissions_count', '>', 1))->toggle(),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    EditAction::make(),
                    LeadActions::changeStatus(),
                    LeadActions::assign(),
                    LeadActions::addNote(),
                    LeadActions::addFollowUp(),
                    QuotationActions::createForLead(),
                    LeadActions::whatsapp(),
                    LeadActions::call(),
                    LeadActions::markSpam(),
                    LeadActions::markNotSpam(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    LeadActions::bulkAssign(),
                    LeadActions::bulkStatus(),
                    LeadActions::bulkTag(),
                    ExportBulkAction::make()
                        ->exporter(LeadExporter::class)
                        ->authorize(fn (): bool => Auth::user()?->can('export_leads') ?? false)
                        ->visible(fn (): bool => Auth::user()?->can('export_leads') ?? false),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            NotesRelationManager::class,
            FollowUpsRelationManager::class,
            SubmissionsRelationManager::class,
            QuotationsRelationManager::class, // Track G (M9)
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'view' => ViewLead::route('/{record}'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }

    /** 8.6 global search: name, phone digits, email and reference, including submission references. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'name', 'email', 'phone_e164', 'submissions.reference'];
    }

    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $e164 = PhoneNormalizer::toE164($search);

        $query->where(function (Builder $outer) use ($search, $e164): void {
            $outer->where(fn (Builder $inner) => parent::applyGlobalSearchAttributeConstraints($inner, $search));
            if ($e164 !== null) {
                $outer->orWhere('phone_e164', $e164);
            }
        });
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Lead $record */
        return [
            'Reference' => $record->reference,
            'Phone' => (string) self::phone($record->phone),
            'Status' => $record->status->getLabel(),
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = static::getEloquentQuery()->where('status', LeadStatus::New->value)->count();
        } catch (\Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }
}
