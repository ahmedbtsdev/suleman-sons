<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssistantQuestions\Pages;

use App\Filament\Resources\AssistantQuestions\AssistantQuestionResource;
use App\Filament\Resources\Pages\EditDraftableRecord;

class EditAssistantQuestion extends EditDraftableRecord
{
    protected static string $resource = AssistantQuestionResource::class;
}
