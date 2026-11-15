<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Models\Redirect;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * 10.4: redirect CSV import (Filament importer, queued). One row per redirect; an existing from_path is
 * updated in place, a new one is created with source "import". Every row passes the same checks as the
 * redirect form (no self-loop, no chain, the 5,000-row cap); a failing row is reported in the
 * "failed rows" CSV and the rest of the file still imports.
 */
class RedirectImporter extends Importer
{
    protected static ?string $model = Redirect::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('from_path')->label('From path')->requiredMapping()->rules(['required', 'string', 'max:500'])->example('/old-page'),
            ImportColumn::make('to_url')->label('To')->requiredMapping()->rules(['required', 'string', 'max:1000'])->example('/new-page'),
            ImportColumn::make('status_code')->label('Status code')->integer()
                ->rules(['nullable', 'integer', 'in:'.implode(',', Redirect::STATUS_CODES)])->example('301'),
            ImportColumn::make('match_type')->label('Match type')->rules(['nullable', 'in:exact,prefix'])->example('exact'),
            ImportColumn::make('preserve_query')->label('Keep query string')->boolean()->rules(['nullable', 'boolean'])->example('yes'),
            ImportColumn::make('is_active')->label('Active')->boolean()->rules(['nullable', 'boolean'])->example('yes'),
            ImportColumn::make('notes')->rules(['nullable', 'string', 'max:255']),
        ];
    }

    public function resolveRecord(): Redirect
    {
        $from = Redirect::normalize((string) ($this->data['from_path'] ?? ''));

        return Redirect::query()->where('from_path_hash', hash('sha256', $from))->first()
            ?? new Redirect(['source' => 'import']);
    }

    protected function beforeSave(): void
    {
        /** @var Redirect $record */
        $record = $this->record;
        $problem = Redirect::problem((string) $record->from_path, (string) $record->to_url, $record->exists ? (int) $record->getKey() : null);
        if ($problem !== null) {
            throw new RowImportFailedException($problem);
        }

        // Empty optional cells keep the defaults (301, exact, keep query, active).
        $record->status_code = (int) ($record->status_code ?: 301);
        $record->match_type = $record->match_type ?: 'exact';
        $record->preserve_query ??= true;
        $record->is_active ??= true;
        if (! $record->exists) {
            $record->created_by = $this->import->user_id;
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your redirect import has completed and '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if (($failed = $import->getFailedRowsCount()) > 0) {
            $body .= ' '.Number::format($failed).' '.str('row')->plural($failed).' failed to import.';
        }

        return $body;
    }
}
