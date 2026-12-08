<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageGeneralSettings extends BaseSettingsPage
{
    protected static string $settings = GeneralSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Company';

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Company')->columns(2)->schema([
                TextInput::make('company_name')->required()->maxLength(191),
                TextInput::make('short_name')->required()->maxLength(120),
                TextInput::make('legal_name')->maxLength(191),
                TextInput::make('tagline')->maxLength(191),
                Textarea::make('description')->required()->rows(3)->columnSpanFull(),
                TextInput::make('founded_year')->numeric()->minValue(1900)->maxValue((int) date('Y'))
                    ->helperText('Leave empty unless the client confirms it. Never invent it.'),
                Repeater::make('registration_numbers')->schema([
                    TextInput::make('label')->required(),
                    TextInput::make('value')->required(),
                ])->columns(2)->defaultItems(0)->columnSpanFull(),
            ]),
            Section::make('Location')->columns(2)->schema([
                TextInput::make('city')->required(),
                TextInput::make('province')->required(),
                TextInput::make('country')->required()->length(2),
                TextInput::make('postal_code'),
                Repeater::make('address_lines')->simple(TextInput::make('line')->required())->defaultItems(0)
                    ->helperText('Client to provide. Rendered only when set.')->columnSpanFull(),
                TextInput::make('latitude')->numeric(),
                TextInput::make('longitude')->numeric(),
                TextInput::make('map_embed_url')->url()->columnSpanFull(),
                TextInput::make('google_maps_url')->url(),
                TextInput::make('google_business_profile_url')->url(),
                Repeater::make('offices')->schema([
                    TextInput::make('name')->required()->placeholder('Royal Palm City'),
                    TextInput::make('address')->required()->placeholder('Royal Palm City, Gujranwala, Punjab'),
                    TextInput::make('link')->url()->label('Google Maps link (optional)'),
                    TextInput::make('embed')->url()->label('Map embed URL (optional)'),
                ])->columns(2)->defaultItems(0)->reorderable()->columnSpanFull()
                    ->helperText('Office locations for the top bar, the contact page map and search engines. The first one is the main office. Map links are made from the address when left empty.'),
            ]),
        ]);
    }
}
