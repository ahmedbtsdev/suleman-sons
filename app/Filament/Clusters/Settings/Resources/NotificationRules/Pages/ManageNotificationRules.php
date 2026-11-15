<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Resources\NotificationRules\Pages;

use App\Filament\Clusters\Settings\Resources\NotificationRules\NotificationRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageNotificationRules extends ManageRecords
{
    protected static string $resource = NotificationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
