<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * 5.2 step 4: a sales user may access a lead only if it is unassigned or assigned to them; admins and
 * viewers (read-only) see all. LeadResource::getEloquentQuery() applies the same scope to lists.
 */
class LeadPolicy extends ShieldPolicy
{
    protected string $subject = 'Lead';

    public function view(User $user, mixed $record): bool
    {
        return parent::view($user, $record) && $this->inScope($user, $record);
    }

    public function update(User $user, mixed $record): bool
    {
        return parent::update($user, $record) && $this->inScope($user, $record);
    }

    public function delete(User $user, mixed $record): bool
    {
        return parent::delete($user, $record) && $this->inScope($user, $record);
    }

    public function restore(User $user, mixed $record): bool
    {
        return parent::restore($user, $record) && $this->inScope($user, $record);
    }

    /** GDPR-style purge: super_admin only (ForceDelete:Lead is not granted to admin). */
    public function forceDelete(User $user, mixed $record): bool
    {
        return parent::forceDelete($user, $record);
    }

    public function assign(User $user, mixed $record): bool
    {
        return $user->checkPermissionTo('assign_lead') && $this->update($user, $record);
    }

    public function merge(User $user, mixed $record = null): bool
    {
        return $user->checkPermissionTo('merge_leads') && ($record === null || $this->update($user, $record));
    }

    public function export(User $user): bool
    {
        return $user->checkPermissionTo('export_leads');
    }

    private function inScope(User $user, mixed $record): bool
    {
        if (! $record instanceof Lead || ! Lead::isRowScoped($user)) {
            return true;
        }

        return $record->assigned_to === null || (int) $record->assigned_to === (int) $user->getKey();
    }
}
