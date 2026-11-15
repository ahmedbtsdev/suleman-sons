<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews;

use App\Actions\Reviews\ReviewWorkflow;
use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** 6.12 workflow actions (table rows and the edit page header). The rules live in ReviewWorkflow. */
final class ReviewActions
{
    public static function verify(): Action
    {
        return Action::make('verify')
            ->label('Verify')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('info')
            ->requiresConfirmation()
            ->modalDescription('Confirm that you checked the source (the public review URL, the screenshot or the won lead) and that the customer gave consent.')
            ->visible(fn (Review $record): bool => $record->verified_at === null && $record->status === ReviewStatus::Pending && (self::user()?->can('verify_review') ?? false))
            ->action(self::run(fn (Review $record, User $user) => ReviewWorkflow::verify($record, $user), 'Review verified'));
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('The review will appear on the website (when the reviews section mode shows reviews).')
            ->visible(fn (Review $record): bool => ($user = self::user()) !== null
                && $record->status !== ReviewStatus::Approved
                && $user->can('approve_review')
                && ($record->verified_at !== null || $record->lead_id !== null)
                && ReviewWorkflow::mayApproveAfterVerifying($record, $user))
            ->action(self::run(fn (Review $record, User $user) => ReviewWorkflow::approve($record, $user), 'Review approved'));
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->schema([Textarea::make('rejection_reason')->label('Reason')->required()->maxLength(255)])
            ->visible(fn (Review $record): bool => $record->status !== ReviewStatus::Rejected && (self::user()?->can('approve_review') ?? false))
            ->action(function (Review $record, array $data): void {
                self::run(fn (Review $r, User $user) => ReviewWorkflow::reject($r, $user, (string) $data['rejection_reason']), 'Review rejected')($record);
            });
    }

    public static function hide(): Action
    {
        return Action::make('hide')
            ->label('Hide')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Review $record): bool => $record->status === ReviewStatus::Approved && (self::user()?->can('approve_review') ?? false))
            ->action(self::run(fn (Review $record, User $user) => ReviewWorkflow::hide($record, $user), 'Review hidden'));
    }

    /** @param Closure(Review, User): mixed $step */
    private static function run(Closure $step, string $success): Closure
    {
        return function (Review $record) use ($step, $success): void {
            $user = self::user();
            if ($user === null) {
                throw new AuthorizationException;
            }

            try {
                $step($record, $user);
            } catch (ValidationException $e) {
                Notification::make()->danger()->title('Not possible')->body(collect($e->errors())->flatten()->first())->send();

                return;
            } catch (AuthorizationException $e) {
                Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();

                return;
            }

            Notification::make()->success()->title($success)->send();
        };
    }

    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
