<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Actions\Leads\AssignLead;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Services\Leads\LeadReference;
use Filament\Resources\Pages\CreateRecord;

/** 8.1: leads created by staff (WhatsApp, phone, walk-in, referral, other). */
class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return array_merge($data, [
            'reference' => LeadReference::next(),
            'status' => 'new',
            'last_submission_at' => now(),
            'submissions_count' => 1,
        ]);
    }

    protected function afterCreate(): void
    {
        /** @var Lead $lead */
        $lead = $this->getRecord();
        activity('leads')->performedOn($lead)->causedBy(auth()->user())->event('created_manually')->log('Lead created by staff');
        app(AssignLead::class)->autoAssignIfConfigured($lead);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
