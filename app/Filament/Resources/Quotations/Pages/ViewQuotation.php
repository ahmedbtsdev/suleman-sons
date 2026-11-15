<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationActions;
use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewQuotation extends ViewRecord
{
    protected static string $resource = QuotationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            QuotationActions::downloadPdf(),
            QuotationActions::send(),
            QuotationActions::whatsapp(),
            ActionGroup::make([
                QuotationActions::accept(),
                QuotationActions::reject(),
                DeleteAction::make(),
            ]),
        ];
    }
}
