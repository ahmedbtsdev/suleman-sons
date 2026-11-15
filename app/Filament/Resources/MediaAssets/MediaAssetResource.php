<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaAssets;

use App\Filament\Resources\MediaAssets\Pages\CreateMediaAsset;
use App\Filament\Resources\MediaAssets\Pages\EditMediaAsset;
use App\Filament\Resources\MediaAssets\Pages\ListMediaAssets;
use App\Models\MediaAsset;
use App\Services\Media\MediaUsageFinder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/** Media library (6.4): grid with thumbnails, missing-alt / unused / credit filters, usage panel, bulk alt. */
class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Media library';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('File')->schema([
                SpatieMediaLibraryFileUpload::make('file')
                    ->collection(MediaAsset::COLLECTION)
                    ->image()
                    ->required()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
                    ->maxSize(15 * 1024)
                    ->imageEditor(false)
                    ->helperText('JPG, PNG, WebP or AVIF up to 15 MB. SVG is not allowed.'),
            ]),
            Section::make('Details')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(191),
                Select::make('folder')->options(MediaAsset::FOLDERS)->default('site')->required(),
                TextInput::make('alt')->label('Alt text')->maxLength(255)
                    ->helperText('Describe the image for screen readers. Leave empty only when the image is decorative.')
                    ->required(fn ($get): bool => ! $get('is_decorative')),
                Toggle::make('is_decorative')->label('Decorative (renders alt="")')->live(),
                TextInput::make('caption')->maxLength(255),
                TextInput::make('focal_x')->numeric()->minValue(0)->maxValue(100)->default(50)->label('Focal point X (%)'),
                TextInput::make('focal_y')->numeric()->minValue(0)->maxValue(100)->default(50)->label('Focal point Y (%)'),
            ]),
            Section::make('Credit and licence')->columns(2)->schema([
                Select::make('license')->options(MediaAsset::LICENSES)->default('own')->required(),
                TextInput::make('credit_name')->maxLength(191),
                TextInput::make('credit_url')->url()->maxLength(500),
                TextInput::make('source_url')->url()->maxLength(500),
            ]),
            Section::make('Usage')->schema([
                Text::make(fn (?MediaAsset $record): string => $record === null
                    ? 'Not used yet.'
                    : (($u = app(MediaUsageFinder::class)->usages($record)) === [] ? 'Not used anywhere.' : 'Used in: '.implode(', ', $u))),
            ])->visibleOn('edit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid(['md' => 3, 'xl' => 4])
            ->columns([
                Stack::make([
                    SpatieMediaLibraryImageColumn::make('file')->collection(MediaAsset::COLLECTION)->conversion('thumb')->imageHeight(160)->extraImgAttributes(['style' => 'object-fit:cover;width:100%']),
                    TextColumn::make('title')->weight('bold')->searchable(),
                    TextColumn::make('alt')->limit(60)->color('gray')->placeholder('Missing alt text'),
                    TextColumn::make('credit_name')->prefix('Credit: ')->placeholder('No credit')->size('xs'),
                    IconColumn::make('is_decorative')->boolean()->trueIcon(Heroicon::OutlinedEyeSlash)->falseIcon(null),
                ]),
            ])
            ->filters([
                Filter::make('missing_alt')->label('Missing alt')->query(fn (Builder $query) => $query->missingAlt()),
                Filter::make('unused')->label('Unused')->query(function (Builder $query): void {
                    $used = app(MediaUsageFinder::class)->usedIds();
                    $query->whereNotIn('id', $used === [] ? [0] : $used);
                }),
                Filter::make('has_credit')->label('Has credit')->query(fn (Builder $query) => $query->whereNotNull('credit_name')),
                SelectFilter::make('folder')->options(MediaAsset::FOLDERS),
                SelectFilter::make('license')->options(MediaAsset::LICENSES),
            ])
            ->recordActions([
                EditAction::make(),
                self::guardedDelete(DeleteAction::make()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkAlt')
                        ->label('Set alt text')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->schema([TextInput::make('alt')->required()->maxLength(255)])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (MediaAsset $a) => $a->setTranslation('alt', 'en', $data['alt'])->save());
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /** Blocks deleting an asset that is in use and lists where it is used (6.4). */
    public static function guardedDelete(Action $action): Action
    {
        return $action->before(function (Action $action, MediaAsset $record): void {
            $usages = app(MediaUsageFinder::class)->usages($record);

            if ($usages !== []) {
                Notification::make()->danger()->title('This image is in use')->body('Used in: '.implode(', ', $usages))->persistent()->send();
                $action->cancel();
            }
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaAssets::route('/'),
            'create' => CreateMediaAsset::route('/create'),
            'edit' => EditMediaAsset::route('/{record}/edit'),
        ];
    }
}
