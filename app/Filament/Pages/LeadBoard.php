<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Enums\LostReason;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\User;
use App\Support\Permissions as P;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * BACKEND-PLAN 8.2 Kanban board (Phase 2): one column per LeadStatus. Dragging a card (or picking a
 * status from the card's "Move to" menu) changes the status through App\Actions\Leads\ChangeLeadStatus,
 * the same action as the table's "Change status": the 8.2 workflow is enforced, history and activity
 * are written, and lost needs a reason (a modal asks for it; won asks for the optional value).
 *
 * Row scope and masking match LeadResource: leads come from LeadResource::getEloquentQuery() (sales see
 * assigned + unassigned only), phones go through LeadResource::phone(), and a move needs
 * LeadPolicy::update on the lead (viewers see a read-only board). Drag and drop is native HTML5 with
 * Alpine (bundled with Livewire), so no package or CDN is involved.
 */
class LeadBoard extends Page
{
    public const PER_COLUMN = 50;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static string|UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 11;

    protected static ?string $navigationLabel = 'Lead board';

    protected static ?string $title = 'Lead board';

    protected static ?string $slug = 'lead-board';

    protected string $view = 'filament.pages.lead-board';

    public string $search = '';

    public bool $onlyMine = false;

    public static function canAccess(): bool
    {
        return Auth::user()?->can(P::key('viewAny', 'Lead')) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('table')
                ->label('Table view')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(LeadResource::getUrl('index')),
        ];
    }

    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /** @return Builder<Lead> the leads this user may see (LeadResource scope) with the board filters */
    public function boardQuery(): Builder
    {
        /** @var Builder<Lead> $query */
        $query = LeadResource::getEloquentQuery();
        $search = trim($this->search);

        return $query
            ->when($this->onlyMine, fn (Builder $query): Builder => $query->where('assigned_to', Auth::id()))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $digits = preg_replace('/\D/', '', $search);
                $query->where(function (Builder $q) use ($search, $digits): void {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('city_location', 'like', "%{$search}%")
                        ->orWhere('project_type', 'like', "%{$search}%");
                    if (is_string($digits) && strlen($digits) >= 4 && LeadResource::canSeePii()) {
                        $q->orWhere('phone_e164', 'like', '%'.$digits.'%');
                    }
                });
            });
    }

    /**
     * @return list<array{status: string, label: string, color: string, count: int, more: int, cards: list<array<string, mixed>>}>
     */
    public function columns(): array
    {
        $user = self::user();
        $counts = $this->boardQuery()->toBase()->reorder()->groupBy('status')->selectRaw('status, COUNT(*) c')->pluck('c', 'status');
        $columns = [];

        foreach (LeadStatus::cases() as $status) {
            $leads = $this->boardQuery()
                ->where('status', $status->value)
                ->with('assignee:id,name')
                ->latest('updated_at')->latest('id')
                ->limit(self::PER_COLUMN)
                ->get();

            $count = (int) ($counts[$status->value] ?? 0);
            $columns[] = [
                'status' => $status->value,
                'label' => $status->getLabel(),
                'color' => $status->getColor(),
                'count' => $count,
                'more' => max(0, $count - $leads->count()),
                'cards' => $leads->map(fn (Lead $lead): array => self::card($lead, $user))->values()->all(),
            ];
        }

        return $columns;
    }

    /** @return array<string, mixed> */
    public static function card(Lead $lead, ?User $user): array
    {
        $canMove = $user?->can('update', $lead) ?? false;

        return [
            'id' => (int) $lead->getKey(),
            'reference' => (string) $lead->reference,
            'name' => (string) $lead->name,
            'phone' => LeadResource::phone($lead->phone),
            'project' => (string) $lead->project_type,
            'city' => (string) $lead->city_location,
            'assignee' => $lead->assignee?->name,
            'created' => $lead->created_at?->diffForHumans(),
            'url' => LeadResource::getUrl('view', ['record' => $lead]),
            'can_move' => $canMove,
            'allowed' => $canMove
                ? array_map(fn (LeadStatus $s): array => ['value' => $s->value, 'label' => $s->getLabel()], $lead->status->allowedTransitions())
                : [],
        ];
    }

    /**
     * Called by the board when a card is dropped on a column (or picked in "Move to"). Statuses that need
     * input (lost: reason; won: optional value) open the completeMove modal first.
     */
    public function moveLead(int|string $leadId, string $status): void
    {
        $lead = $this->resolveMovableLead($leadId);
        $to = LeadStatus::tryFrom($status);

        if ($lead === null || $to === null) {
            return;
        }

        if ($lead->status === $to) {
            return;
        }

        if (! $lead->status->canTransitionTo($to)) {
            Notification::make()->danger()->title('Status not changed')
                ->body("A lead cannot move from \"{$lead->status->getLabel()}\" to \"{$to->getLabel()}\".")->send();

            return;
        }

        if (in_array($to, [LeadStatus::Lost, LeadStatus::Won, LeadStatus::SiteVisit], true)) {
            $this->mountAction('completeMove', ['lead' => $lead->getKey(), 'status' => $to->value]);

            return;
        }

        $this->apply($lead, $to, []);
    }

    public function completeMoveAction(): Action
    {
        return Action::make('completeMove')
            ->modalHeading(fn (array $arguments): string => 'Move to '.(LeadStatus::tryFrom((string) ($arguments['status'] ?? ''))?->getLabel() ?? '…'))
            ->modalSubmitActionLabel('Change status')
            ->schema(fn (array $arguments): array => match ((string) ($arguments['status'] ?? '')) {
                LeadStatus::Lost->value => [
                    Select::make('lost_reason')->label('Lost reason')->options(LostReason::class)->required()->live(),
                    TextInput::make('lost_reason_text')->label('Details')->maxLength(255)
                        ->required(fn (Get $get): bool => $get('lost_reason') === LostReason::Other->value),
                    Textarea::make('note')->label('Note (optional)')->maxLength(500)->rows(2),
                ],
                LeadStatus::Won->value => [
                    TextInput::make('won_value_pkr')->label('Won value (PKR, optional)')->numeric()->minValue(0),
                    Textarea::make('note')->label('Note (optional)')->maxLength(500)->rows(2),
                ],
                default => [
                    DateTimePicker::make('site_visit_at')->label('Site visit date')->seconds(false)->default(now()),
                    Textarea::make('note')->label('Note (optional)')->maxLength(500)->rows(2),
                ],
            })
            ->action(function (array $arguments, array $data, Action $action): void {
                $lead = $this->resolveMovableLead($arguments['lead'] ?? 0);
                $to = LeadStatus::tryFrom((string) ($arguments['status'] ?? ''));
                if ($lead === null || $to === null || ! $this->apply($lead, $to, $data)) {
                    $action->halt();
                }
            });
    }

    /** A lead the current user may see (board scope) and update (LeadPolicy), or null with a notification. */
    private function resolveMovableLead(int|string $leadId): ?Lead
    {
        /** @var Lead|null $lead */
        $lead = LeadResource::getEloquentQuery()->whereKey((int) $leadId)->first();
        $user = self::user();

        if ($lead === null || $user === null || ! $user->can('update', $lead)) {
            Notification::make()->danger()->title('You may not change this lead')->send();

            return null;
        }

        return $lead;
    }

    /** @param array<string, mixed> $data */
    private function apply(Lead $lead, LeadStatus $to, array $data): bool
    {
        try {
            $note = filled($data['note'] ?? null) ? (string) $data['note'] : null;
            app(ChangeLeadStatus::class)->handle($lead, $to, self::user(), $note, $data);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Status not changed')->body(collect($e->errors())->flatten()->implode(' '))->send();

            return false;
        }

        Notification::make()->success()->title("{$lead->reference} moved to {$to->getLabel()}")->send();

        return true;
    }
}
