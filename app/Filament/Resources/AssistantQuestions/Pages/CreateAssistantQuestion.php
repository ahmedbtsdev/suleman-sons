<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssistantQuestions\Pages;

use App\Filament\Resources\AssistantQuestions\AssistantQuestionResource;
use Filament\Resources\Pages\CreateRecord;

/** New records start as drafts (6.2). */
class CreateAssistantQuestion extends CreateRecord
{
    protected static string $resource = AssistantQuestionResource::class;
}
