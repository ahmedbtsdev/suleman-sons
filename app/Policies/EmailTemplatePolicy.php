<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * 5.2 "Email templates": super_admin / admin full, content_editor edits copy only (viewAny, view, update).
 * The keys are fixed by the code that sends them, so templates are never created or deleted in the UI.
 */
class EmailTemplatePolicy extends ShieldPolicy
{
    protected string $subject = 'EmailTemplate';

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, mixed $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /** Activate / deactivate a template: admins only (an editor changes copy, not delivery). */
    public function toggle(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin']);
    }
}
