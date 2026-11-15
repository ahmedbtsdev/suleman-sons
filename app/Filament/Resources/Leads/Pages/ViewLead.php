<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadActions;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\RequestReviewAction;
use App\Filament\Resources\Quotations\QuotationActions;
use App\Models\Lead;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/** Lead view: details, handling, timeline (8.4), with every workflow action in the header. */
class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LeadActions::changeStatus(),
            LeadActions::assign(),
            LeadActions::addNote(),
            LeadActions::addFollowUp(),
            QuotationActions::createForLead(),
            LeadActions::whatsapp(),
            RequestReviewAction::make(), // M12 (track H): won leads only (6.12)
            ActionGroup::make([
                EditAction::make(),
                LeadActions::call(),
                LeadActions::markSpam(),
                LeadActions::markNotSpam(),
                LeadActions::merge(),
                DeleteAction::make(),
                // 8.9: super admin "Purge lead" (hard delete with attachments, logged).
                ForceDeleteAction::make('purge')
                    ->label('Purge lead')
                    ->visible(fn (Lead $record): bool => auth()->user()?->can('forceDelete', $record) ?? false)
                    ->modalDescription('Deletes this lead, its submissions, notes, follow-ups and attachments permanently.')
                    ->before(function (Lead $record): void {
                        activity('leads')->causedBy(auth()->user())->event('purged')
                            ->withProperties(['reference' => $record->reference])
                            ->log("Purged lead {$record->reference}");
                        $record->clearMediaCollection(Lead::DRAWINGS);
                    })
                    ->after(fn () => Notification::make()->success()->title('Lead purged')->send()),
            ]),
        ];
    }
}
