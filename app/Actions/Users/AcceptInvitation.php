<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** BACKEND-PLAN 5.4 step 3: set the password, verify the email (proven by the link), mark accepted. */
final class AcceptInvitation
{
    public function handle(UserInvitation $invitation, string $password): User
    {
        if (! $invitation->isUsable()) {
            throw new InvalidArgumentException('This invitation is no longer valid.');
        }

        return DB::transaction(function () use ($invitation, $password): User {
            $user = $invitation->user;
            $user->forceFill([
                'password' => $password,
                'email_verified_at' => now(),
                'is_active' => true,
            ])->save();

            $invitation->update(['accepted_at' => now()]);

            activity('users')->performedOn($user)->causedBy($user)->event('invitation_accepted')->log('Invitation accepted');

            return $user;
        });
    }
}
