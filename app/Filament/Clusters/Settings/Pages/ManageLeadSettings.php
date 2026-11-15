<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Settings\LeadSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageLeadSettings extends BaseSettingsPage
{
    protected static string $settings = LeadSettings::class;

    /** The captcha provider and site key are public (SS_CONFIG.captcha, GET /site forms.captcha): bump the content version. */
    protected static bool $isPublic = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?string $navigationLabel = 'Leads & spam';

    protected static ?int $navigationSort = 10;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Assignment')->columns(2)->schema([
                Select::make('assignment_mode')->options(['manual' => 'Manual', 'round_robin' => 'Round robin', 'least_open' => 'Least open leads'])->required(),
                TextInput::make('duplicate_window_days')->numeric()->minValue(1)->required(),
                TextInput::make('retention_months_lost')->numeric()->minValue(1)->helperText('Empty = keep lost leads.'),
            ]),
            Section::make('Spam protection')->columns(2)->schema([
                Select::make('captcha_provider')->options(['none' => 'None', 'turnstile' => 'Cloudflare Turnstile', 'recaptcha_v3' => 'reCAPTCHA v3'])->required(),
                TextInput::make('min_form_seconds')->numeric()->minValue(0)->required(),
                TextInput::make('turnstile_site_key'),
                TextInput::make('turnstile_secret')->password()->revealable(),
                TextInput::make('recaptcha_site_key'),
                TextInput::make('recaptcha_secret')->password()->revealable(),
                TextInput::make('recaptcha_min_score')->numeric()->minValue(0)->maxValue(1)->required(),
                TextInput::make('spam_score_threshold')->numeric()->minValue(1)->required(),
                TagsInput::make('blocked_phrases')->columnSpanFull(),
                TagsInput::make('blocked_emails')->columnSpanFull(),
                TagsInput::make('blocked_phones')->columnSpanFull(),
            ]),
        ]);
    }
}
