<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;

/** New posts start as drafts (6.2). */
class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;
}
