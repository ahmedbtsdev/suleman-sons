<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\MaintenanceSettings;
use BackedEnum;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageMaintenanceSettings extends BaseSettingsPage
{
    protected static string $settings = MaintenanceSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'Maintenance mode';

    protected static ?int $navigationSort = 12;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Toggle::make('enabled')->helperText('Public pages return 503; enquiries and callbacks keep working.'),
                TextInput::make('retry_after_minutes')->numeric()->minValue(1)->required(),
                Textarea::make('message')->required()->columnSpanFull(),
                TagsInput::make('allowed_ips')->nestedRecursiveRules(['ip'])->columnSpanFull(),
            ]),
        ]);
    }
}
