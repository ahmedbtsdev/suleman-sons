<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\QuotationSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageQuotationSettings extends BaseSettingsPage
{
    protected static string $settings = QuotationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Quotations';

    protected static ?int $navigationSort = 11;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('default_validity_days')->numeric()->minValue(1)->required(),
                TextInput::make('signature_name'),
                Toggle::make('show_logo'),
                Textarea::make('default_terms')->required()->rows(6)->columnSpanFull(),
                Textarea::make('bank_details')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }
}
