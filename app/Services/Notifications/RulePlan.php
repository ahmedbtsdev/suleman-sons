<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\User;

/**
 * What the matching notification rules decided for one event (RuleEngine::evaluate): who gets which
 * channels, which extra addresses get mail, and (lead.created only) who the lead is assigned to.
 */
final class RulePlan
{
    /** @var array<int, array{user: User, channels: list<string>}> keyed by user id */
    public array $users = [];

    /** @var list<string> lowercased addresses that get the mail channel */
    public array $emails = [];

    /** @var list<int> */
    public array $matchedRuleIds = [];

    public ?User $assignTo = null;

    public ?string $assignRuleName = null;

    /** @param list<string> $channels */
    public function addUser(User $user, array $channels): void
    {
        $id = (int) $user->getKey();
        $current = $this->users[$id]['channels'] ?? [];
        $this->users[$id] = ['user' => $user, 'channels' => array_values(array_unique([...$current, ...$channels]))];
    }

    public function addEmail(string $email): void
    {
        $email = mb_strtolower(trim($email));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && ! in_array($email, $this->emails, true)) {
            $this->emails[] = $email;
        }
    }

    /** @return list<int> */
    public function userIds(): array
    {
        return array_keys($this->users);
    }

    public function isEmpty(): bool
    {
        return $this->users === [] && $this->emails === [] && $this->assignTo === null;
    }
}
