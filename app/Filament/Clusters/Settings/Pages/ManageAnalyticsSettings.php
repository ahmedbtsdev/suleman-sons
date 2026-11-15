<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\AnalyticsSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageAnalyticsSettings extends BaseSettingsPage
{
    protected static string $settings = AnalyticsSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Analytics';

    protected static ?int $navigationSort = 7;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('ga4_measurement_id')->label('GA4 measurement ID')->regex('/^G-[A-Z0-9]{4,}$/')->placeholder('G-XXXXXXX'),
                TextInput::make('gtm_container_id')->label('GTM container ID')->regex('/^GTM-[A-Z0-9]{4,}$/')->placeholder('GTM-XXXXXX'),
                TextInput::make('meta_pixel_id')->regex('/^\d{6,20}$/'),
                TextInput::make('clarity_project_id')->regex('/^[a-z0-9]{6,20}$/'),
                Select::make('consent_mode')->options(['none' => 'None (load immediately)', 'basic' => 'Basic (after cookie consent)'])->required(),
                Textarea::make('cookie_banner_text')->required()->columnSpanFull(),
            ]),
        ]);
    }
}
