<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Pages\EditDraftableRecord;
use App\Filament\Resources\Posts\PostResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class EditPost extends EditDraftableRecord
{
    protected static string $resource = PostResource::class;

    /** Preview renders the post page itself (with its pending changes), not the home page. */
    public static function previewUrl(Model $record, bool $all = false): string
    {
        return URL::temporarySignedRoute('site.blog.preview', now()->addMinutes(30), [
            'id' => $record->getKey(),
            'user' => auth()->id(),
        ]);
    }
}
