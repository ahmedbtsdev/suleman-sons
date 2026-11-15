<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\ContactSettings;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageContactSettings extends BaseSettingsPage
{
    protected static string $settings = ContactSettings::class;

    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $navigationLabel = 'Contact & hours';

    protected static ?int $navigationSort = 2;

    public function form(Schema $schema): Schema
    {
        $e164 = ['regex:/^\+[1-9]\d{7,14}$/'];

        return $schema->components([
            Section::make('Contact')->description('All empty by default: the launch checklist stays red until a public WhatsApp or email exists.')->columns(2)->schema([
                Repeater::make('phones')->schema([
                    TextInput::make('label')->required(),
                    TextInput::make('number_e164')->label('Number (E.164, e.g. +923001234567)')->required()->rules($e164),
                    Toggle::make('is_whatsapp'),
                    Toggle::make('show_on_site'),
                ])->columns(2)->defaultItems(0)->columnSpanFull(),
                TextInput::make('whatsapp_number_e164')->label('WhatsApp number (E.164)')->rules($e164),
                TextInput::make('enquiry_inbox')->email()->label('Enquiry inbox'),
                Textarea::make('whatsapp_default_message')->required()->columnSpanFull(),
                Repeater::make('emails')->schema([
                    TextInput::make('label')->required(),
                    TextInput::make('address')->email()->required(),
                    Toggle::make('show_on_site'),
                ])->columns(3)->defaultItems(0)->columnSpanFull(),
                Toggle::make('show_floating_whatsapp')
                    ->helperText('Adds visible UI (13.3 item 7). Turn on only after the client approves it (Q14) and a public number exists.')
                    ->columnSpanFull(),
            ]),
            Section::make('Business hours')->description('Client to provide. Omitted from the site and JSON-LD while empty.')->schema([
                Repeater::make('business_hours')->schema([
                    Select::make('day')->options(['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'])->required(),
                    TimePicker::make('open')->seconds(false),
                    TimePicker::make('close')->seconds(false),
                    Toggle::make('closed'),
                ])->columns(4)->defaultItems(0),
                TextInput::make('hours_note'),
            ]),
        ]);
    }
}
