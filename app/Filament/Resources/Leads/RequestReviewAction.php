<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Actions\Reviews\RequestReview;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Review;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 6.12 "Request review" on a won lead (track H, M12): emails the customer the /review/{token} link,
 * or creates the link for staff to send on WhatsApp (shown in a persistent notification to copy).
 */
final class RequestReviewAction
{
    public static function make(): Action
    {
        return Action::make('requestReview')
            ->label('Request review')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('gray')
            ->visible(fn (Lead $record): bool => $record->status === LeadStatus::Won && (self::user()?->can('create', Review::class) ?? false))
            ->modalDescription('The customer gets a personal link, valid for 30 days, to write a review. Nothing is published until it is approved.')
            ->schema(fn (Lead $record): array => [
                Radio::make('via')->label('Send by')->required()
                    ->options(array_filter([
                        RequestReview::VIA_EMAIL => filled($record->email) ? 'Email to the customer' : null,
                        RequestReview::VIA_WHATSAPP => 'Copy a link for WhatsApp',
                    ]))
                    ->default(filled($record->email) ? RequestReview::VIA_EMAIL : RequestReview::VIA_WHATSAPP),
            ])
            ->action(function (Lead $record, array $data): void {
                $user = self::user();
                if ($user === null) {
                    return;
                }

                try {
                    $result = app(RequestReview::class)->handle($record, $user, (string) $data['via']);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Review request not sent')->body(collect($e->errors())->flatten()->first())->send();

                    return;
                }

                $note = Notification::make()->success()->persistent();
                if ($data['via'] === RequestReview::VIA_EMAIL) {
                    $note->title('Review request emailed')->body('Link (valid 30 days): '.$result['url']);
                } else {
                    $note->title('Review link ready')->body('Send this link to the customer: '.$result['url']);
                    if ($result['whatsapp_url'] !== null) {
                        $note->actions([Action::make('openWhatsapp')->label('Open WhatsApp')->url($result['whatsapp_url'], shouldOpenInNewTab: true)]);
                    }
                }
                $note->send();
            });
    }

    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
