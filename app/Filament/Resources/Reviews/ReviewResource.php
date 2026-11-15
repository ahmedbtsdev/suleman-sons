<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews;

use App\Enums\LeadStatus;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * 6.12 ReviewResource: verified customer reviews only. Reviews from a review link arrive pending and
 * linked to their won lead; manual entries (e.g. a Google review) need the public URL and/or a private
 * screenshot plus the consent method. Status changes go through ReviewActions / ReviewWorkflow.
 */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'display_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Review')->columns(2)->schema([
                TextInput::make('display_name')->label('Public name')->helperText('As the customer approved it, e.g. "Ahmed K."')->required()->maxLength(120),
                TextInput::make('city')->maxLength(80),
                TextInput::make('customer_name')->label('Customer name (private)')->required()->maxLength(120),
                Select::make('rating')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'])->placeholder('No rating'),
                Textarea::make('body')->label('Review text (exactly as the customer wrote it)')->required()->rows(5)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Source and evidence')->columns(2)->schema([
                Select::make('source')->options(ReviewSource::class)->required()->default(ReviewSource::Google->value)->live(),
                TextInput::make('source_url')->label('Public review URL')->url()->maxLength(500)
                    ->helperText('Google / Facebook link to the original review.')
                    ->required(fn (Get $get): bool => in_array($get('source'), [ReviewSource::Google->value, ReviewSource::Facebook->value], true) && blank($get('evidence_upload')) && blank($get('lead_id'))),
                Select::make('lead_id')->label('Won lead')
                    ->options(fn (): array => Lead::query()->where('status', LeadStatus::Won->value)->latest('closed_at')->limit(200)->get()
                        ->mapWithKeys(fn (Lead $l): array => [$l->id => $l->reference.' · '.$l->name])->all())
                    ->searchable()->live(),
                Select::make('project_id')->label('Project')->options(fn (): array => Project::query()->ordered()->get()
                    ->mapWithKeys(fn (Project $p): array => [$p->id => (string) $p->getTranslation('title', 'en')])->all())->searchable(),
                FileUpload::make('evidence_upload')->label('Evidence screenshot (private)')
                    ->disk((string) config('ss.leads.private_disk', 'local'))->directory('review-evidence-tmp')->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])->maxSize(5120)
                    ->helperText('Stored privately; never shown on the site.')->live()->columnSpanFull(),
                TextEntry::make('evidence_on_file')->label('Evidence on file')->columnSpanFull()
                    ->state(function (?Review $record): string {
                        $media = $record?->getFirstMedia(Review::EVIDENCE);

                        return $media !== null ? (string) $media->file_name : 'None';
                    })
                    ->visible(fn (?Review $record): bool => $record !== null),
            ]),
            Section::make('Consent')->columns(3)->schema([
                Toggle::make('consent_given')->label('Customer consented to publication')->required()->accepted(),
                Select::make('consent_method')->options(Review::CONSENT_METHODS)->required(),
                DateTimePicker::make('consent_at')->label('Consent date')->default(now())->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['lead', 'verifier', 'approver']))
            ->columns([
                TextColumn::make('display_name')->label('Public name')->searchable()->description(fn (Review $r): string => (string) $r->city),
                TextColumn::make('body')->label('Review')->state(fn (Review $r): string => $r->text('en'))->limit(60)->wrap(),
                TextColumn::make('rating')->placeholder('–'),
                TextColumn::make('source')->badge(),
                TextColumn::make('status')->badge()->sortable(),
                IconColumn::make('consent_given')->label('Consent')->boolean(),
                TextColumn::make('verified_at')->label('Verified')->since()->placeholder('–')
                    ->description(fn (Review $r): string => (string) $r->verifier?->name),
                TextColumn::make('approved_at')->label('Approved')->since()->placeholder('–')
                    ->description(fn (Review $r): string => (string) $r->approver?->name),
                TextColumn::make('lead.reference')->label('Lead')->placeholder('–'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ReviewStatus::class),
                SelectFilter::make('source')->options(ReviewSource::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    ReviewActions::verify(),
                    ReviewActions::approve(),
                    ReviewActions::reject(),
                    ReviewActions::hide(),
                ]),
            ]);
    }

    /**
     * Takes the uploaded evidence path out of the form data (it is not a column).
     *
     * @param  array<string, mixed>  $data
     */
    public static function extractEvidence(array &$data): ?string
    {
        $upload = $data['evidence_upload'] ?? null;
        unset($data['evidence_upload']);
        if (is_array($upload)) {
            $upload = array_values($upload)[0] ?? null;
        }

        return is_string($upload) && $upload !== '' ? $upload : null;
    }

    /** Moves an uploaded evidence file into the review's private "evidence" media collection and links it. */
    public static function attachEvidence(Review $record, ?string $path): void
    {
        if ($path === null) {
            return;
        }

        $media = $record->addMediaFromDisk($path, (string) config('ss.leads.private_disk', 'local'))->toMediaCollection(Review::EVIDENCE);
        $record->forceFill(['evidence_media_id' => $media->getKey()])->save();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            'create' => CreateReview::route('/create'),
            'edit' => EditReview::route('/{record}/edit'),
        ];
    }
}
