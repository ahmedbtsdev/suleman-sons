<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quotations\Pages;

use App\Actions\Quotations\CreateQuotationFromEstimate;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Lead;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** 7.10: a new quotation starts from a lead (and optionally one of its estimates), then opens for editing. */
class CreateQuotation extends CreateRecord
{
    protected static string $resource = QuotationResource::class;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                Select::make('lead_id')->label('Lead')->required()->searchable()->live()
                    ->default(fn (): ?int => is_numeric(request()->query('lead')) ? (int) request()->query('lead') : null)
                    ->options(fn (): array => QuotationResource::leadOptions())
                    ->getSearchResultsUsing(fn (string $search): array => QuotationResource::leadOptions($search))
                    ->afterStateUpdated(fn (Set $set, $state) => $set('estimate_id', Lead::query()->find($state)?->latest_estimate_id)),
                Select::make('estimate_id')->label('Prefill from estimate')
                    ->options(fn (Get $get): array => QuotationResource::estimateOptions($get('lead_id')))
                    ->placeholder('No estimate (empty quotation)'),
                Select::make('basis')->label('Use the estimate\'s')->options(CreateQuotationFromEstimate::BASES)->default('mid')->required(),
            ]),
        ]);
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        $lead = Lead::query()->visibleTo($user instanceof User ? $user : null)->find($data['lead_id'] ?? null);

        if ($lead === null || ! ($user?->can('update', $lead) ?? false)) {
            throw ValidationException::withMessages(['data.lead_id' => 'Choose a lead you may work on.']);
        }

        $estimate = filled($data['estimate_id'] ?? null) ? $lead->estimates()->find($data['estimate_id']) : null;

        return app(CreateQuotationFromEstimate::class)->handle($lead, $estimate, (string) ($data['basis'] ?? 'mid'), $user instanceof User ? $user : null);
    }

    protected function getRedirectUrl(): string
    {
        return QuotationResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
