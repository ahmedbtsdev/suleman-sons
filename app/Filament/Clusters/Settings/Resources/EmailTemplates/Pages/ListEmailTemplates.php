<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Resources\EmailTemplates\Pages;

use App\Filament\Clusters\Settings\Resources\EmailTemplates\EmailTemplateResource;
use Filament\Resources\Pages\ListRecords;

class ListEmailTemplates extends ListRecords
{
    protected static string $resource = EmailTemplateResource::class;
}
