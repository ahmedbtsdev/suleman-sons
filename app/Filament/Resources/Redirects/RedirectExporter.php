<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Models\Redirect;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * 10.4: redirect CSV export (Filament exporter, queued). The column names match RedirectImporter, so an
 * exported file can be edited and imported again.
 */
class RedirectExporter extends Exporter
{
    protected static ?string $model = Redirect::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('from_path'),
            ExportColumn::make('to_url'),
            ExportColumn::make('status_code'),
            ExportColumn::make('match_type'),
            ExportColumn::make('preserve_query')->formatStateUsing(fn (mixed $state): string => $state ? 'yes' : 'no'),
            ExportColumn::make('is_active')->formatStateUsing(fn (mixed $state): string => $state ? 'yes' : 'no'),
            ExportColumn::make('notes'),
            ExportColumn::make('source')->enabledByDefault(false),
            ExportColumn::make('hits')->enabledByDefault(false),
            ExportColumn::make('last_hit_at')->enabledByDefault(false),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your redirect export has completed and '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if (($failed = $export->getFailedRowsCount()) > 0) {
            $body .= ' '.Number::format($failed).' '.str('row')->plural($failed).' failed to export.';
        }

        return $body;
    }
}
