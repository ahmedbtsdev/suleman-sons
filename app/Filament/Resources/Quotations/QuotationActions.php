<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quotations;

use App\Actions\Quotations\CreateQuotationFromEstimate;
use App\Actions\Quotations\QuotationWorkflow;
use App\Actions\Quotations\SendQuotation;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/** 7.10 quotation actions shared by the quotation pages, the lead page and the estimate page. */
final class QuotationActions
{
    public static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** @param  callable(User): bool  $check */
    public static function allows(callable $check): bool
    {
        $user = self::user();

        return $user !== null && $check($user);
    }

    /** "Create quotation" on a lead (8.6), optionally prefilled from one of its estimates. */
    public static function createForLead(): Action
    {
        return Action::make('createQuotation')
            ->label('Create quotation')
            ->icon(Heroicon::OutlinedDocumentCurrencyRupee)
            ->authorize(fn (Lead $record): bool => self::allows(fn (User $u): bool => $u->can('create', Quotation::class) && $u->can('update', $record)))
            ->schema(fn (Lead $record): array => self::createSchema($record))
            ->action(function (Lead $record, array $data, Action $action): void {
                $estimate = filled($data['estimate_id'] ?? null) ? $record->estimates()->find($data['estimate_id']) : null;
                $quotation = app(CreateQuotationFromEstimate::class)->handle($record, $estimate, (string) ($data['basis'] ?? 'mid'), self::user());
                Notification::make()->success()->title("Quotation {$quotation->reference} created")->send();
                $action->redirect(QuotationResource::getUrl('edit', ['record' => $quotation]));
            });
    }

    /** @return list<mixed> */
    public static function createSchema(Lead $lead): array
    {
        return [
            Select::make('estimate_id')->label('Prefill from estimate')
                ->options(CreateQuotationFromEstimate::estimateOptions($lead))
                ->default($lead->latest_estimate_id)
                ->placeholder('No estimate (empty quotation)'),
            Select::make('basis')->label('Use the estimate\'s')
                ->options(CreateQuotationFromEstimate::BASES)->default('mid')->required(),
        ];
    }

    public static function downloadPdf(): Action
    {
        return Action::make('pdf')
            ->label('PDF')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize(fn (Quotation $record): bool => self::user()?->can('view', $record) ?? false)
            ->url(fn (Quotation $record): string => route('quotations.pdf', ['quotation' => $record]), shouldOpenInNewTab: true);
    }

    public static function send(): Action
    {
        return Action::make('send')
            ->label('Send to customer')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->authorize(fn (Quotation $record): bool => self::user()?->can('send', $record) ?? false)
            ->modalDescription(fn (Quotation $record): string => filled($record->lead->email)
                ? "The PDF is emailed to {$record->lead->email}. The lead moves to \"Quoted\"."
                : 'This lead has no email address: record the quotation as sent (e.g. after sharing it on WhatsApp). The lead moves to "Quoted".')
            ->schema(fn (Quotation $record): array => array_values(array_filter([
                filled($record->internal_notes) && str_contains((string) $record->internal_notes, 'PLACEHOLDER')
                    ? Text::make(CreateQuotationFromEstimate::PLACEHOLDER_NOTE)->color('danger') : null,
                filled($record->internal_notes) && str_contains((string) $record->internal_notes, 'PLACEHOLDER')
                    ? Checkbox::make('rates_checked')->label('I have checked every rate in this quotation.')->accepted() : null,
                Toggle::make('email')->label('Email the PDF to the customer')
                    ->default(filled($record->lead->email))->disabled(blank($record->lead->email))->dehydrated(),
            ])))
            ->action(function (Quotation $record, array $data, Action $action): void {
                try {
                    app(SendQuotation::class)->handle($record, self::user(), (bool) ($data['email'] ?? false));
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Quotation not sent')->body(collect($e->errors())->flatten()->implode(' '))->persistent()->send();
                    $action->halt();
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title("Quotation {$record->reference} sent")->send();
                $action->redirect(QuotationResource::getUrl('view', ['record' => $record]));
            });
    }

    /** "Copy WhatsApp message": shows the text and a wa.me link; never sends anything by itself. */
    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp text')
            ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
            ->color('success')
            ->authorize(fn (Quotation $record): bool => self::allows(fn (User $u): bool => $u->can('view', $record) && $u->can('view_lead_pii_unmasked')))
            ->modalHeading('WhatsApp message')
            ->modalDescription('Copy the text, or open WhatsApp with it pre-filled. Nothing is sent automatically.')
            ->schema(fn (Quotation $record): array => [
                Textarea::make('text')->label('Message')->rows(5)->readOnly()
                    ->default(QuotationWorkflow::whatsappText($record))
                    ->extraInputAttributes(['onclick' => 'this.select()']),
            ])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions(fn (Quotation $record): array => QuotationWorkflow::whatsappUrl($record) === null ? [] : [
                Action::make('openWhatsapp')->label('Open WhatsApp')->color('success')
                    ->url(QuotationWorkflow::whatsappUrl($record), shouldOpenInNewTab: true),
            ]);
    }

    public static function accept(): Action
    {
        return Action::make('accept')
            ->label('Mark accepted')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->authorize(fn (Quotation $record): bool => self::user()?->can('decide', $record) ?? false)
            ->action(function (Quotation $record): void {
                app(QuotationWorkflow::class)->accept($record, self::user());
                Notification::make()->success()->title('Quotation accepted')->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Mark rejected')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (Quotation $record): bool => self::user()?->can('decide', $record) ?? false)
            ->action(function (Quotation $record): void {
                app(QuotationWorkflow::class)->reject($record, self::user());
                Notification::make()->success()->title('Quotation rejected')->send();
            });
    }
}
