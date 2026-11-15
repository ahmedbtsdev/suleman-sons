<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationActions;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Quotation;
use App\Services\Quotations\QuotationTotals;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/** Draft quotations only (QuotationPolicy::update). Totals are recomputed server-side on every save. */
class EditQuotation extends EditRecord
{
    protected static string $resource = QuotationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            QuotationActions::downloadPdf(),
            QuotationActions::send(),
            QuotationActions::whatsapp(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var Quotation $quotation */
        $quotation = $this->getRecord();
        QuotationTotals::recalculate($quotation);
    }

    protected function getRedirectUrl(): ?string
    {
        return QuotationResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
