<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\UserInvitationNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** BACKEND-PLAN 5.4 step 2 (also used for "Resend": a new token invalidates the old one). */
final class InviteUser
{
    public const EXPIRES_HOURS = 72;

    /** @return array{user: User, invitation: UserInvitation, token: string} */
    public function handle(string $name, string $email, string $role, ?User $invitedBy): array
    {
        if ($invitedBy !== null && ! $invitedBy->can('assignRole', [User::class, $role])) {
            throw new AuthorizationException('You may not invite a user with this role.');
        }

        return DB::transaction(function () use ($name, $email, $role, $invitedBy): array {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => null,
                'is_active' => true,
                'email_verified_at' => null,
            ]);
            $user->syncRoles([$role]);

            return $this->issue($user, $role, $invitedBy);
        });
    }

    /**
     * "Resend": revokes every pending invitation of the user and issues a new token.
     *
     * @return array{user: User, invitation: UserInvitation, token: string}
     */
    public function resend(User $user, ?User $by): array
    {
        $role = $user->invitations()->latest('id')->value('role') ?? $user->roles->first()?->name ?? 'viewer';

        return DB::transaction(fn (): array => $this->issue($user, (string) $role, $by));
    }

    /** @return array{user: User, invitation: UserInvitation, token: string} */
    private function issue(User $user, string $role, ?User $by): array
    {
        UserInvitation::query()->where('user_id', $user->id)->pending()->update(['revoked_at' => now()]);

        $token = Str::random(64);
        $invitation = UserInvitation::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $role,
            'token_hash' => UserInvitation::hashToken($token),
            'invited_by' => $by?->id,
            'expires_at' => now()->addHours(self::EXPIRES_HOURS),
        ]);

        $user->notify(new UserInvitationNotification($token, $invitation->expires_at, $by?->name));

        activity('users')->performedOn($user)->causedBy($by)->event('invited')->log('User invited as '.$role);

        return ['user' => $user, 'invitation' => $invitation, 'token' => $token];
    }
}
