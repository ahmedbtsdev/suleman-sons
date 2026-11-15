<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Enums\UserRole;
use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageNotificationSettings extends BaseSettingsPage
{
    protected static string $settings = NotificationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?int $navigationSort = 6;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TagsInput::make('extra_lead_emails')->nestedRecursiveRules(['email'])->columnSpanFull(),
                Toggle::make('daily_digest_enabled'),
                TimePicker::make('daily_digest_time')->seconds(false)->required(),
                CheckboxList::make('digest_recipients_roles')->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->getLabel()])->all()),
                Toggle::make('notify_customer_on_enquiry'),
            ]),
        ]);
    }
}
