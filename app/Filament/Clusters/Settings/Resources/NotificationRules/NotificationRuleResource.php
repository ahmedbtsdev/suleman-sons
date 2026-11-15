<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Resources\NotificationRules;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\NotificationEvent;
use App\Enums\UserRole;
use App\Filament\Clusters\Settings\Resources\NotificationRules\Pages\ManageNotificationRules;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Http\Requests\Api\V1\StoreEnquiryRequest;
use App\Models\NotificationRule;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * 9.4 notification routing rules (M10), applied by App\Services\Notifications\RuleEngine in sort order.
 * Example: "Commercial → Bilal": event New lead, project type Commercial Construction, assign to Bilal and
 * notify Bilal.
 */
class NotificationRuleResource extends Resource
{
    protected static ?string $model = NotificationRule::class;

    protected static ?string $cluster = SettingsCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Notification rules';

    protected static ?int $navigationSort = 21;

    /** @return array<string, string> */
    public static function roleOptions(): array
    {
        return collect(UserRole::cases())->mapWithKeys(fn (UserRole $r): array => [$r->value => str_replace('_', ' ', ucfirst($r->value))])->all();
    }

    /** @return array<int, string> */
    public static function staffOptions(): array
    {
        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'admin', 'sales']))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** The event field state is the enum (Select with enum options) or its value. */
    private static function event(Get $get): ?NotificationEvent
    {
        $state = $get('event');

        return $state instanceof NotificationEvent ? $state : NotificationEvent::tryFrom((string) $state);
    }

    public static function form(Schema $schema): Schema
    {
        $isLeadEvent = fn (Get $get): bool => self::event($get)?->hasLead() ?? true;

        return $schema->components([
            Section::make()->columns(4)->schema([
                TextInput::make('name')->required()->maxLength(120)->columnSpan(2),
                Select::make('event')->options(NotificationEvent::class)->required()->live()->default(NotificationEvent::LeadCreated->value),
                TextInput::make('sort')->numeric()->minValue(0)->default(100)->required()->helperText('Lower runs first.'),
                Toggle::make('is_active')->label('Active')->default(true),
                Toggle::make('stop_processing')->label('Stop after this rule')->helperText('Later rules of the event are skipped when this one matches.')->columnSpan(3),
            ]),
            Section::make('When (all set conditions must match; leave empty to match every lead)')->columns(2)
                ->visible($isLeadEvent)
                ->schema([
                    Select::make('conditions.source')->label('Source is one of')->multiple()->options(LeadSource::class),
                    Select::make('conditions.project_type')->label('Project type is one of')->multiple()
                        ->options(array_combine(StoreEnquiryRequest::PROJECT_TYPES, StoreEnquiryRequest::PROJECT_TYPES)),
                    TextInput::make('conditions.city_contains')->label('City / location contains')->maxLength(120),
                    Select::make('conditions.status')->label('Status is one of')->multiple()->options(LeadStatus::class),
                ]),
            Section::make('Then')->columns(2)->schema([
                Select::make('actions.notify_roles')->label('Notify roles')->multiple()->options(self::roleOptions())
                    ->helperText('Active users with the role. For lead events, sales users only when "Accepts leads" is on.'),
                Select::make('actions.notify_users')->label('Notify users')->multiple()->options(fn (): array => self::staffOptions()),
                Toggle::make('actions.notify_assignee')->label('Notify the lead\'s assignee')->visible($isLeadEvent)->live(),
                Select::make('actions.unassigned_notify_roles')->label('…or these roles when unassigned')->multiple()->options(self::roleOptions())
                    ->visible(fn (Get $get): bool => (bool) $get('actions.notify_assignee')),
                TagsInput::make('actions.notify_emails')->label('Also email these addresses')->nestedRecursiveRules(['email'])->placeholder('name@example.com'),
                Toggle::make('actions.include_extra_lead_emails')->label('Include "Extra lead emails" (Notification settings)')->visible($isLeadEvent),
                CheckboxList::make('actions.channels')->label('Channels')->options(['mail' => 'Email', 'database' => 'Admin bell (database)'])
                    ->default(['mail', 'database'])->required()->columns(2),
                Select::make('actions.assign_to_user_id')->label('Assign the lead to')->options(fn (): array => self::staffOptions())
                    ->placeholder('Do not assign')
                    ->visible(fn (Get $get): bool => self::event($get) === NotificationEvent::LeadCreated)
                    ->helperText('New leads only, when still unassigned. The first matching rule wins; the assignee gets the "Lead assigned" email.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('sort')->sortable(),
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('event')->badge()->formatStateUsing(fn (string $state): string => NotificationEvent::tryFrom($state)?->getLabel() ?? $state),
                TextColumn::make('summary')->label('Does')->wrap()->state(fn (NotificationRule $r): string => self::summary($r)),
                IconColumn::make('stop_processing')->label('Stops')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([SelectFilter::make('event')->options(NotificationEvent::class)])
            ->recordActions([EditAction::make(), ReplicateAction::make(), DeleteAction::make()]);
    }

    public static function summary(NotificationRule $rule): string
    {
        $a = $rule->actions;
        $parts = [];
        if (($a['notify_roles'] ?? []) !== []) {
            $parts[] = 'roles: '.implode(', ', (array) $a['notify_roles']);
        }
        if (($a['notify_users'] ?? []) !== []) {
            $parts[] = 'users: '.User::query()->whereKey((array) $a['notify_users'])->pluck('name')->implode(', ');
        }
        if ($a['notify_assignee'] ?? false) {
            $parts[] = 'assignee';
        }
        if (($a['notify_emails'] ?? []) !== [] || ($a['include_extra_lead_emails'] ?? false)) {
            $parts[] = 'extra emails';
        }
        if (filled($a['assign_to_user_id'] ?? null)) {
            $parts[] = 'assign to '.(User::query()->whereKey($a['assign_to_user_id'])->value('name') ?? '#'.$a['assign_to_user_id']);
        }

        return ($parts === [] ? 'nothing' : implode(' · ', $parts)).' ('.implode(' + ', (array) ($a['channels'] ?? ['mail', 'database'])).')';
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotificationRules::route('/')];
    }
}
