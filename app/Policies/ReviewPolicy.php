<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * 5.2 ReviewResource: F for admins, R for content_editor and viewer, "create pending + send review
 * request" for sales. Verifying and approving are the custom permissions verify_review / approve_review
 * (checked in App\Actions\Reviews\ReviewWorkflow).
 */
class ReviewPolicy extends ShieldPolicy
{
    protected string $subject = 'Review';

    public function verify(User $user, mixed $record): bool
    {
        return $user->can('verify_review');
    }

    public function approve(User $user, mixed $record): bool
    {
        return $user->can('approve_review');
    }
}
