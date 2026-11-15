<?php

declare(strict_types=1);

namespace App\Policies;

/** Blog post categories (optional M12): 5.2 content row. */
class PostCategoryPolicy extends ShieldPolicy
{
    protected string $subject = 'PostCategory';
}
