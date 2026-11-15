<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Actions\Leads\AddLeadNote;
use App\Actions\Leads\AssignLead;
use App\Actions\Leads\ChangeLeadStatus;
use App\Actions\Leads\MergeLeads;
use App\Enums\FollowUpType;
use App\Enums\LeadNoteType;
use App\Enums\LeadStatus;
use App\Enums\LostReason;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Tag;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * 8.6 lead actions, shared by the table rows and the view page header. Every action goes through the
 * Actions\Leads classes, so the UI never bypasses the workflow rules.
 */
final class LeadActions
{
    public static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function changeStatus(): Action
    {
        return Action::make('changeStatus')
            ->label('Change status')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->authorize(fn (Lead $record): bool => self::user()?->can('update', $record) ?? false)
            ->visible(fn (Lead $record): bool => $record->status->allowedTransitions() !== [])
            ->schema(fn (Lead $record): array => [
                Select::make('status')->label('New status')->required()->live()
                    ->options(collect($record->status->allowedTransitions())
                        ->mapWithKeys(fn (LeadStatus $s): array => [$s->value => $s->getLabel()])->all()),
                Select::make('lost_reason')->label('Lost reason')->options(LostReason::class)
                    ->visible(fn (Get $get): bool => $get('status') === LeadStatus::Lost->value)
                    ->required(fn (Get $get): bool => $get('status') === LeadStatus::Lost->value)->live(),
                TextInput::make('lost_reason_text')->label('Details')->maxLength(255)
                    ->visible(fn (Get $get): bool => $get('status') === LeadStatus::Lost->value)
                    ->required(fn (Get $get): bool => $get('lost_reason') === LostReason::Other->value),
                TextInput::make('won_value_pkr')->label('Won value (PKR, optional)')->numeric()->minValue(0)
                    ->visible(fn (Get $get): bool => $get('status') === LeadStatus::Won->value),
                DateTimePicker::make('site_visit_at')->label('Site visit date')->seconds(false)
                    ->visible(fn (Get $get): bool => $get('status') === LeadStatus::SiteVisit->value),
                Textarea::make('note')->label('Note (optional)')->maxLength(500)->rows(2),
            ])
            ->action(function (Lead $record, array $data, Action $action): void {
                try {
                    app(ChangeLeadStatus::class)->handle($record, LeadStatus::from((string) $data['status']), self::user(), $data['note'] ?? null, $data);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Status not changed')->body(collect($e->errors())->flatten()->implode(' '))->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Status changed to '.$record->status->getLabel())->send();
            });
    }

    public static function assign(): Action
    {
        return Action::make('assign')
            ->label('Assign')
            ->icon(Heroicon::OutlinedUserPlus)
            ->authorize(fn (Lead $record): bool => self::user()?->can('assign', $record) ?? false)
            ->schema([
                Select::make('assigned_to')->label('Assign to')->options(fn (): array => self::assigneeOptions())
                    ->placeholder('Unassigned')
                    ->default(fn (Lead $record) => $record->assigned_to),
            ])
            ->action(function (Lead $record, array $data): void {
                $assignee = filled($data['assigned_to'] ?? null) ? User::query()->find($data['assigned_to']) : null;
                try {
                    app(AssignLead::class)->assign($record, $assignee, self::user());
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title($assignee ? 'Assigned to '.$assignee->name : 'Unassigned')->send();
            });
    }

    public static function addNote(): Action
    {
        return Action::make('addNote')
            ->label('Add note')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->authorize(fn (Lead $record): bool => self::user()?->can('update', $record) ?? false)
            ->schema([
                ToggleButtons::make('type')->options(LeadNoteType::class)->default(LeadNoteType::Note->value)->inline()->required(),
                Textarea::make('body')->label('Note')->required()->rows(4)->maxLength(5000),
                DateTimePicker::make('occurred_at')->label('When')->seconds(false)->default(now()),
            ])
            ->action(function (Lead $record, array $data): void {
                app(AddLeadNote::class)->handle(
                    $record,
                    LeadNoteType::from((string) $data['type']),
                    (string) $data['body'],
                    self::user(),
                    filled($data['occurred_at'] ?? null) ? CarbonImmutable::parse($data['occurred_at']) : null,
                );
                Notification::make()->success()->title('Note added')->send();
            });
    }

    public static function addFollowUp(): Action
    {
        return Action::make('addFollowUp')
            ->label('Add follow-up')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->authorize(fn (Lead $record): bool => (self::user()?->can('update', $record) ?? false)
                && (self::user()?->can('create', FollowUp::class) ?? false))
            ->schema([
                ToggleButtons::make('preset')->label('When')->inline()->live()
                    ->options(['tomorrow' => 'Tomorrow 11:00', 'three_days' => 'In 3 days', 'next_week' => 'Next week', 'custom' => 'Pick a time'])
                    ->default('tomorrow')
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('due_at', self::presetDue($state)?->toDateTimeString())),
                DateTimePicker::make('due_at')->label('Due')->seconds(false)->required()
                    ->default(fn () => self::presetDue('tomorrow')?->toDateTimeString()),
                Select::make('type')->options(FollowUpType::class)->default(FollowUpType::Call->value)->required(),
                Select::make('assigned_to')->label('Assign to')->options(fn (): array => self::assigneeOptions())
                    ->default(fn () => self::user()?->getKey())
                    ->disabled(fn (): bool => self::user() !== null && Lead::isRowScoped(self::user()))
                    ->dehydrated(),
                Textarea::make('note')->maxLength(500)->rows(2),
            ])
            ->action(function (Lead $record, array $data): void {
                $assignee = self::user() !== null && Lead::isRowScoped(self::user()) ? self::user()->getKey() : ($data['assigned_to'] ?? null);
                $record->followUps()->create([
                    'assigned_to' => $assignee,
                    'due_at' => $data['due_at'],
                    'type' => $data['type'],
                    'note' => $data['note'] ?? null,
                    'status' => 'pending',
                ]);
                Notification::make()->success()->title('Follow-up added')->send();
            });
    }

    public static function markSpam(): Action
    {
        return Action::make('markSpam')
            ->label('Mark spam')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (Lead $record): bool => self::user()?->can('update', $record) ?? false)
            ->visible(fn (Lead $record): bool => $record->status->canTransitionTo(LeadStatus::Spam))
            ->action(function (Lead $record): void {
                app(ChangeLeadStatus::class)->handle($record, LeadStatus::Spam, self::user(), 'Marked as spam');
                Notification::make()->success()->title('Marked as spam')->send();
            });
    }

    public static function markNotSpam(): Action
    {
        return Action::make('markNotSpam')
            ->label('Mark not spam')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('The lead goes back to "New" and the staff notifications it skipped are sent now.')
            ->authorize(fn (Lead $record): bool => self::user()?->can('update', $record) ?? false)
            ->visible(fn (Lead $record): bool => $record->status === LeadStatus::Spam)
            ->action(function (Lead $record): void {
                app(ChangeLeadStatus::class)->markNotSpam($record, self::user());
                Notification::make()->success()->title('Restored as a new lead')->send();
            });
    }

    public static function merge(): Action
    {
        return Action::make('merge')
            ->label('Merge into…')
            ->icon(Heroicon::OutlinedArrowsPointingIn)
            ->authorize(fn (Lead $record): bool => self::user()?->can('merge', $record) ?? false)
            ->modalDescription('This lead (secondary) moves its notes, follow-ups, submissions, estimates, tags and attachments to the primary lead, then is archived.')
            ->schema([
                Select::make('primary_id')->label('Primary lead')->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search, Lead $record): array => Lead::query()
                        ->whereKeyNot($record->getKey())
                        ->where(fn ($q) => $q->where('reference', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('phone_e164', 'like', '%'.preg_replace('/\D/', '', $search).'%'))
                        ->limit(20)->get()
                        ->mapWithKeys(fn (Lead $l): array => [$l->getKey() => "{$l->reference} · {$l->name}"])->all())
                    ->getOptionLabelUsing(fn ($value): ?string => ($l = Lead::query()->find($value)) ? "{$l->reference} · {$l->name}" : null),
            ])
            ->action(function (Lead $record, array $data, Action $action): void {
                $primary = Lead::query()->findOrFail($data['primary_id']);
                if (! (self::user()?->can('merge', $primary) ?? false)) {
                    Notification::make()->danger()->title('You may not merge into that lead')->send();
                    $action->halt();
                }
                app(MergeLeads::class)->handle($primary, $record, self::user());
                Notification::make()->success()->title("Merged into {$primary->reference}")->send();
                $action->redirect(LeadResource::getUrl('view', ['record' => $primary]));
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
            ->color('success')
            ->visible(fn (Lead $record): bool => (self::user()?->can('view_lead_pii_unmasked') ?? false) && $record->whatsappUrl() !== null)
            ->url(fn (Lead $record): ?string => $record->whatsappUrl(), shouldOpenInNewTab: true);
    }

    public static function call(): Action
    {
        return Action::make('call')
            ->label('Call')
            ->icon(Heroicon::OutlinedPhone)
            ->visible(fn (Lead $record): bool => (self::user()?->can('view_lead_pii_unmasked') ?? false) && filled($record->phone_e164))
            ->url(fn (Lead $record): string => 'tel:'.$record->phone_e164);
    }

    // Bulk actions (8.6: assign, status, tag; export is LeadExporter).

    public static function bulkAssign(): BulkAction
    {
        return BulkAction::make('bulkAssign')
            ->label('Assign')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => self::user()?->can('assign_lead') ?? false)
            ->schema([Select::make('assigned_to')->label('Assign to')->options(fn (): array => self::assigneeOptions())->placeholder('Unassigned')])
            ->action(function (Collection $records, array $data): void {
                $assignee = filled($data['assigned_to'] ?? null) ? User::query()->find($data['assigned_to']) : null;
                $done = 0;
                foreach ($records as $lead) {
                    try {
                        app(AssignLead::class)->assign($lead, $assignee, self::user());
                        $done++;
                    } catch (AuthorizationException) {
                        // skipped: not allowed for this lead
                    }
                }
                Notification::make()->success()->title("{$done} lead(s) updated")->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function bulkStatus(): BulkAction
    {
        return BulkAction::make('bulkStatus')
            ->label('Change status')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (): bool => self::user()?->can('Update:Lead') ?? false)
            ->schema([
                Select::make('status')->options(collect(LeadStatus::cases())->reject(fn (LeadStatus $s) => $s === LeadStatus::Lost)
                    ->mapWithKeys(fn (LeadStatus $s): array => [$s->value => $s->getLabel()])->all())->required(),
                Textarea::make('note')->maxLength(500)->rows(2),
            ])
            ->action(function (Collection $records, array $data): void {
                $done = 0;
                $skipped = 0;
                foreach ($records as $lead) {
                    if (! (self::user()?->can('update', $lead) ?? false)) {
                        $skipped++;

                        continue;
                    }
                    try {
                        app(ChangeLeadStatus::class)->handle($lead, LeadStatus::from((string) $data['status']), self::user(), $data['note'] ?? null);
                        $done++;
                    } catch (ValidationException) {
                        $skipped++;
                    }
                }
                Notification::make()->success()->title("{$done} changed, {$skipped} skipped (transition not allowed)")->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function bulkTag(): BulkAction
    {
        return BulkAction::make('bulkTag')
            ->label('Add tag')
            ->icon(Heroicon::OutlinedTag)
            ->visible(fn (): bool => self::user()?->can('Update:Lead') ?? false)
            ->schema([TextInput::make('tag')->label('Tag')->required()->maxLength(60)->datalist(fn (): array => Tag::query()->orderBy('name')->pluck('name')->all())])
            ->action(function (Collection $records, array $data): void {
                $tag = Tag::findOrCreateByName((string) $data['tag']);
                foreach ($records as $lead) {
                    if (self::user()?->can('update', $lead) ?? false) {
                        $lead->tags()->syncWithoutDetaching([$tag->getKey()]);
                    }
                }
                Notification::make()->success()->title("Tagged \"{$tag->name}\"")->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /** Assignable staff: active admins and sales users; a sales user only sees themselves. @return array<int, string> */
    public static function assigneeOptions(): array
    {
        $user = self::user();
        if ($user !== null && Lead::isRowScoped($user)) {
            return [$user->getKey() => $user->name];
        }

        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'sales', 'super_admin']))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function presetDue(?string $preset): ?CarbonImmutable
    {
        $now = CarbonImmutable::now((string) config('app.timezone'));

        return match ($preset) {
            'tomorrow' => $now->addDay()->setTime(11, 0),
            'three_days' => $now->addDays(3)->setTime(11, 0),
            'next_week' => $now->addWeek()->startOfWeek()->setTime(11, 0),
            default => null,
        };
    }
}
