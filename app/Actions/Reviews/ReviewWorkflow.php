<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * 6.12 approval workflow. Every status change of a review goes through here (the admin actions and the
 * tests call the same methods), so the rules hold everywhere:
 * - verify needs verify_review and evidence (lead, source URL or screenshot);
 * - approve needs approve_review, consent and evidence; a review that is not verified yet is verified by
 *   its lead link at approval (verified_at = approved_at, verified_by stays empty: the system verified it);
 *   otherwise it must have been verified first;
 * - separation of duties: the verifier may not approve, unless the approver is a super_admin;
 * - reject (with a reason) and hide need approve_review.
 */
final class ReviewWorkflow
{
    public static function verify(Review $review, User $by): Review
    {
        self::authorize($by, 'verify_review');

        if (! $review->hasEvidence()) {
            throw ValidationException::withMessages(['review' => 'Add the evidence first: a linked won lead, the public review URL or a screenshot.']);
        }

        $review->forceFill(['verified_by' => $by->getKey(), 'verified_at' => now()])->save();
        activity('reviews')->performedOn($review)->causedBy($by)->event('verified')->log('Review verified');

        return $review;
    }

    public static function approve(Review $review, User $by): Review
    {
        self::authorize($by, 'approve_review');

        if (! $review->consent_given) {
            throw ValidationException::withMessages(['review' => 'The customer has not given consent to publish this review.']);
        }

        if (! $review->hasEvidence()) {
            throw ValidationException::withMessages(['review' => 'This review has no evidence (lead, public URL or screenshot) and cannot be published.']);
        }

        $now = now();
        $changes = ['status' => ReviewStatus::Approved, 'approved_by' => $by->getKey(), 'approved_at' => $now, 'rejection_reason' => null];

        if ($review->verified_at === null) {
            if ($review->lead_id === null) {
                throw ValidationException::withMessages(['review' => 'Verify this review first (a user with "verify review" checks the source URL or screenshot).']);
            }
            // Auto-verified via the won lead it was requested from (6.12): verified at approval.
            $changes['verified_at'] = $now;
        } elseif (! self::mayApproveAfterVerifying($review, $by)) {
            throw new AuthorizationException('Separation of duties: the user who verified this review cannot also approve it.');
        }

        $review->forceFill($changes)->save();
        activity('reviews')->performedOn($review)->causedBy($by)->event('approved')->log('Review approved');

        return $review;
    }

    public static function reject(Review $review, User $by, string $reason): Review
    {
        self::authorize($by, 'approve_review');

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['rejection_reason' => 'A reason is required.']);
        }

        $review->forceFill(['status' => ReviewStatus::Rejected, 'rejection_reason' => mb_substr($reason, 0, 255)])->save();
        activity('reviews')->performedOn($review)->causedBy($by)->event('rejected')->log('Review rejected');

        return $review;
    }

    public static function hide(Review $review, User $by): Review
    {
        self::authorize($by, 'approve_review');

        $review->forceFill(['status' => ReviewStatus::Hidden])->save();
        activity('reviews')->performedOn($review)->causedBy($by)->event('hidden')->log('Review hidden');

        return $review;
    }

    public static function mayApproveAfterVerifying(Review $review, User $by): bool
    {
        return $review->verified_by === null
            || (int) $review->verified_by !== (int) $by->getKey()
            || $by->hasRole(UserRole::SuperAdmin->value);
    }

    private static function authorize(User $user, string $permission): void
    {
        if (! $user->can($permission)) {
            throw new AuthorizationException('You do not have permission to do this.');
        }
    }
}
