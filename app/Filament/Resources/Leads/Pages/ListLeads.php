<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadExporter;
use App\Filament\Resources\Leads\LeadResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** 8.6 tabs: All open · New · Contacted · Site visit · Quoted · Won · Lost · On hold · Spam · My leads · Unassigned. */
class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New lead'),
            ExportAction::make()
                ->exporter(LeadExporter::class)
                ->authorize(fn (): bool => Auth::user()?->can('export_leads') ?? false)
                ->visible(fn (): bool => Auth::user()?->can('export_leads') ?? false),
        ];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tabs = [
            'open' => Tab::make('All open')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', LeadStatus::openValues())),
        ];

        foreach (LeadStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        }

        $tabs['mine'] = Tab::make('My leads')->modifyQueryUsing(fn (Builder $query) => $query->where('assigned_to', Auth::id()));
        $tabs['unassigned'] = Tab::make('Unassigned')->modifyQueryUsing(fn (Builder $query) => $query->whereNull('assigned_to')
            ->whereIn('status', LeadStatus::openValues()));

        return $tabs;
    }
}
