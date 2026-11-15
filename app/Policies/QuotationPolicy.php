<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\QuotationStatus;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\User;

/**
 * 5.2 QuotationResource (+ send_quotation): F / F / – / F / R. Row rule (5.2 step 4) through the lead: a
 * sales user may access a quotation only while its lead is unassigned or assigned to them. Only drafts
 * can be edited (a sent quotation is a record of what the customer received).
 */
class QuotationPolicy extends ShieldPolicy
{
    protected string $subject = 'Quotation';

    public function view(User $user, mixed $record): bool
    {
        return parent::view($user, $record) && $this->inScope($user, $record);
    }

    public function update(User $user, mixed $record): bool
    {
        return parent::update($user, $record) && $this->inScope($user, $record)
            && $record instanceof Quotation && $record->status === QuotationStatus::Draft;
    }

    public function delete(User $user, mixed $record): bool
    {
        return parent::delete($user, $record) && $this->inScope($user, $record);
    }

    public function restore(User $user, mixed $record): bool
    {
        return parent::restore($user, $record) && $this->inScope($user, $record);
    }

    /** send_quotation + row scope (sending a sent quotation again re-sends it). */
    public function send(User $user, mixed $record): bool
    {
        return $user->checkPermissionTo('send_quotation') && parent::update($user, $record) && $this->inScope($user, $record)
            && $record instanceof Quotation && $record->status->isOpen();
    }

    /** Accept / reject a sent quotation. */
    public function decide(User $user, mixed $record): bool
    {
        return parent::update($user, $record) && $this->inScope($user, $record)
            && $record instanceof Quotation && $record->status === QuotationStatus::Sent;
    }

    private function inScope(User $user, mixed $record): bool
    {
        if (! $record instanceof Quotation || ! Lead::isRowScoped($user)) {
            return true;
        }

        $lead = $record->lead()->withTrashed()->first();

        return $lead !== null && ($lead->assigned_to === null || (int) $lead->assigned_to === (int) $user->getKey());
    }
}
