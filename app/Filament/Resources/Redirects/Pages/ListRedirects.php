<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectExporter;
use App\Filament\Resources\Redirects\RedirectImporter;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            // 10.4 (Phase 2, track H): CSV import / export.
            ImportAction::make()
                ->label('Import CSV')
                ->importer(RedirectImporter::class)
                ->authorize(fn (): bool => Auth::user()?->can('create', Redirect::class) ?? false),
            ExportAction::make()
                ->label('Export CSV')
                ->exporter(RedirectExporter::class)
                ->formats([ExportFormat::Csv])
                ->authorize(fn (): bool => Auth::user()?->can('viewAny', Redirect::class) ?? false),
        ];
    }
}
