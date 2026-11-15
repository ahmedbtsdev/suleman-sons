<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\SocialSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSocialSettings extends BaseSettingsPage
{
    protected static string $settings = SocialSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $navigationLabel = 'Social profiles';

    protected static ?int $navigationSort = 3;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profiles')->columns(2)->schema(array_map(
                fn (string $n): TextInput => TextInput::make($n)->url()->maxLength(500),
                ['facebook', 'instagram', 'youtube', 'tiktok', 'linkedin', 'x'],
            )),
        ]);
    }
}
