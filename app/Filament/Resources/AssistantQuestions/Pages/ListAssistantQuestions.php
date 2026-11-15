<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssistantQuestions\Pages;

use App\Filament\Resources\AssistantQuestions\AssistantQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssistantQuestions extends ListRecords
{
    protected static string $resource = AssistantQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
