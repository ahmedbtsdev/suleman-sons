<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\EstimatorSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageEstimatorSettings extends BaseSettingsPage
{
    protected static string $settings = EstimatorSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Estimator';

    protected static ?int $navigationSort = 9;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Display')->columns(2)->schema([
                Toggle::make('show_prices')->helperText('Prices are shown only when this is on AND the active rate version is client-verified (7.9).'),
                Toggle::make('show_material_prices_publicly'),
                Toggle::make('show_rounding_note'),
                Toggle::make('email_pdf_enabled'),
                Select::make('money_format')->options(['lakh' => 'Lakh / crore', 'plain' => 'Plain'])->required(),
            ]),
            Section::make('Inputs')->columns(2)->schema([
                TextInput::make('max_floors')->numeric()->minValue(1)->maxValue(10)->required(),
                Toggle::make('allow_custom_marla'),
                TextInput::make('reference_marla_sqft')->numeric()->required()->helperText('PLACEHOLDER: client to confirm which marla standard per-marla rates use.'),
                TextInput::make('coverage_suggestion_pct')->numeric()->minValue(1)->maxValue(200)->required(),
                TextInput::make('estimate_validity_days')->numeric()->minValue(1)->required()->helperText('PLACEHOLDER: client to verify.'),
            ]),
            Section::make('Copy')->schema([
                Textarea::make('disclaimer_text')->required(),
                Textarea::make('request_quote_message')->required(),
                Textarea::make('rounding_note_text')->required(),
            ]),
        ]);
    }
}
