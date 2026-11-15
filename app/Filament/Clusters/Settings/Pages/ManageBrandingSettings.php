<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Models\MediaAsset;
use App\Settings\BrandingSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBrandingSettings extends BaseSettingsPage
{
    protected static string $settings = BrandingSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Branding';

    protected static ?int $navigationSort = 4;

    public function form(Schema $schema): Schema
    {
        $asset = fn (string $name, string $label): Select => Select::make($name)->label($label)
            ->options(fn (): array => MediaAsset::query()->orderBy('title')->pluck('title', 'id')->all())
            ->searchable();

        return $schema->components([
            Section::make('Images')->columns(2)->schema([
                $asset('logo_asset_id', 'Logo'),
                $asset('logo_light_asset_id', 'Logo for dark backgrounds (empty = same)'),
                $asset('favicon_asset_id', 'Favicon'),
                $asset('apple_touch_icon_asset_id', 'Apple touch icon'),
                $asset('og_default_asset_id', 'Default share image'),
            ]),
            Section::make('Colour tokens')
                ->description('These are the :root CSS variables of the approved design. Changing them changes the live site colours.')
                ->columns(3)
                ->schema(array_map(
                    fn (string $token): ColorPicker => ColorPicker::make('colors.'.$token)->label('--'.$token)->required()->regex('/^#[0-9A-Fa-f]{6}$/'),
                    array_keys(BrandingSettings::DEFAULT_COLORS),
                )),
            Section::make('Typography')->columns(2)->schema([
                TextInput::make('font_family')->required(),
                TextInput::make('font_weights')->required()->regex('/^\d{3}(;\d{3})*$/'),
            ]),
        ]);
    }

    public function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Save')
            ->requiresConfirmation()
            ->modalHeading('Save branding?')
            ->modalDescription('This changes the live site colours.')
            ->action(fn () => $this->save())
            ->keyBindings(['mod+s']);
    }
}
