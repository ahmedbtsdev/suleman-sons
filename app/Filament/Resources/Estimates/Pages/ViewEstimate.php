<?php

declare(strict_types=1);

namespace App\Filament\Resources\Estimates\Pages;

use App\Actions\Estimates\SendEstimateToCustomer;
use App\Actions\Quotations\CreateQuotationFromEstimate;
use App\Filament\Resources\Estimates\EstimateResource;
use App\Filament\Resources\Quotations\QuotationActions;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Estimate;
use App\Models\Quotation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** Track G (M9): estimate PDF, "Email PDF to the customer" and "Create quotation" from this estimate. */
class ViewEstimate extends ViewRecord
{
    protected static string $resource = EstimateResource::class;

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (Estimate $record): string => route('estimates.pdf', ['estimate' => $record]), shouldOpenInNewTab: true),
            Action::make('emailCustomer')
                ->label('Email PDF to the customer')
                ->icon(Heroicon::OutlinedEnvelope)
                ->requiresConfirmation()
                ->modalDescription(fn (Estimate $record): string => "The estimate PDF goes to {$record->lead?->email}. Prices appear only when the rates are client-verified and \"Show prices\" is on.")
                ->visible(fn (Estimate $record): bool => filled($record->lead?->email) && SendEstimateToCustomer::enabled())
                ->authorize(fn (Estimate $record): bool => $record->lead !== null
                    && QuotationActions::allows(fn (User $u): bool => $u->can('update', $record) && $u->can('update', $record->lead)))
                ->action(function (Estimate $record): void {
                    SendEstimateToCustomer::dispatch($record, (string) $record->lead?->email, (string) $record->lead?->name);
                    Notification::make()->success()->title('Estimate email queued')->send();
                }),
            Action::make('createQuotation')
                ->label('Create quotation')
                ->icon(Heroicon::OutlinedDocumentCurrencyRupee)
                ->visible(fn (Estimate $record): bool => $record->lead !== null)
                ->authorize(fn (Estimate $record): bool => $record->lead !== null
                    && QuotationActions::allows(fn (User $u): bool => $u->can('create', Quotation::class) && $u->can('update', $record->lead)))
                ->schema([
                    Select::make('basis')->label('Use the estimate\'s')->options(CreateQuotationFromEstimate::BASES)->default('mid')->required(),
                ])
                ->action(function (Estimate $record, array $data, Action $action): void {
                    $quotation = app(CreateQuotationFromEstimate::class)->handle($record->lead, $record, (string) $data['basis'], self::user());
                    Notification::make()->success()->title("Quotation {$quotation->reference} created")->send();
                    $action->redirect(QuotationResource::getUrl('edit', ['record' => $quotation]));
                }),
        ];
    }
}
