<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Enums\LeadNoteType;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\User;
use Carbon\CarbonInterface;

/** 8.4 notes / activities. A call, WhatsApp, email or meeting note sets first_contacted_at once (8.2). */
final class AddLeadNote
{
    public function handle(Lead $lead, LeadNoteType $type, string $body, ?User $by = null, ?CarbonInterface $occurredAt = null): LeadNote
    {
        $note = $lead->notes()->create([
            'user_id' => $by?->getKey(),
            'type' => $type->value,
            'body' => $body,
            'occurred_at' => $occurredAt ?? now(),
        ]);

        if ($type->isContact() && $lead->first_contacted_at === null) {
            $lead->forceFill(['first_contacted_at' => $note->occurred_at])->save();
        }

        return $note;
    }
}
