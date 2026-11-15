<?php

declare(strict_types=1);

namespace App\Policies;

class MediaAssetPolicy extends ShieldPolicy
{
    protected string $subject = 'MediaAsset';
}
