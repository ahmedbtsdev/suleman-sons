<?php

declare(strict_types=1);

namespace App\Policies;

/** Blog posts (optional M12): 5.2 content row (F, F, D + publish_content, R, R). */
class PostPolicy extends ShieldPolicy
{
    protected string $subject = 'Post';
}
