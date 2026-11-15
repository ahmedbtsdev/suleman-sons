<?php

declare(strict_types=1);

namespace App\Filament\Resources\Leads;

use App\Models\Lead;
use App\Models\User;
use App\Services\Leads\LeadPresenter;
use App\Support\PiiMasker;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * 8.6 LeadExporter (CSV + XLSX, queued; the actions require export_leads). Every lead column plus the
 * latest estimate summary, selectable. Phone and email are masked for users without
 * view_lead_pii_unmasked. Completed exports are logged as activity('export').
 */
class LeadExporter extends Exporter
{
    protected static ?string $model = Lead::class;

    public function canSeePii(): bool
    {
        $user = $this->export->user;

        return $user instanceof User && $user->can('view_lead_pii_unmasked');
    }

    public static function getColumns(): array
    {
        $enum = fn ($state): string => $state instanceof \BackedEnum ? (string) $state->value : (string) $state;

        return [
            ExportColumn::make('reference'),
            ExportColumn::make('created_at'),
            ExportColumn::make('name'),
            ExportColumn::make('phone')->formatStateUsing(fn (?string $state, LeadExporter $exporter): ?string => $exporter->canSeePii() ? $state : PiiMasker::phone($state)),
            ExportColumn::make('phone_e164')->label('Phone (E.164)')->formatStateUsing(fn (?string $state, LeadExporter $exporter): ?string => $exporter->canSeePii() ? $state : PiiMasker::phone($state)),
            ExportColumn::make('email')->formatStateUsing(fn (?string $state, LeadExporter $exporter): ?string => $exporter->canSeePii() ? $state : PiiMasker::email($state)),
            ExportColumn::make('city_location')->label('Location'),
            ExportColumn::make('project_type'),
            ExportColumn::make('plot_size_text')->label('Plot size'),
            ExportColumn::make('floors_text')->label('Floors'),
            ExportColumn::make('construction_type'),
            ExportColumn::make('budget_text')->label('Budget'),
            ExportColumn::make('start_timeframe')->label('Expected start'),
            ExportColumn::make('preferred_contact_time'),
            ExportColumn::make('details'),
            ExportColumn::make('status')->formatStateUsing($enum),
            ExportColumn::make('lost_reason')->formatStateUsing($enum),
            ExportColumn::make('lost_reason_text'),
            ExportColumn::make('priority')->formatStateUsing($enum),
            ExportColumn::make('source')->formatStateUsing($enum),
            ExportColumn::make('assignee.name')->label('Assigned to'),
            ExportColumn::make('assigned_at'),
            ExportColumn::make('first_contacted_at'),
            ExportColumn::make('site_visit_at'),
            ExportColumn::make('quoted_at'),
            ExportColumn::make('closed_at'),
            ExportColumn::make('won_value_pkr'),
            ExportColumn::make('submissions_count'),
            ExportColumn::make('last_submission_at'),
            ExportColumn::make('tags')->state(fn (Lead $record): string => $record->tags->pluck('name')->implode(', ')),
            ExportColumn::make('utm_source'),
            ExportColumn::make('utm_medium'),
            ExportColumn::make('utm_campaign'),
            ExportColumn::make('utm_term'),
            ExportColumn::make('utm_content'),
            ExportColumn::make('gclid'),
            ExportColumn::make('fbclid'),
            ExportColumn::make('referrer'),
            ExportColumn::make('landing_page'),
            ExportColumn::make('is_spam'),
            ExportColumn::make('spam_score'),
            ExportColumn::make('latest_estimate')->label('Latest estimate')
                ->state(fn (Lead $record): string => LeadPresenter::estimateSummary($record->latestEstimate)),
            ExportColumn::make('latest_estimate_min')->label('Estimate internal min (PKR)')
                ->state(fn (Lead $record): ?int => $record->latestEstimate?->internal_total_min_pkr),
            ExportColumn::make('latest_estimate_max')->label('Estimate internal max (PKR)')
                ->state(fn (Lead $record): ?int => $record->latestEstimate?->internal_total_max_pkr),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['assignee', 'tags', 'latestEstimate.package', 'latestEstimate.rateVersion']);
    }

    public function getJobQueue(): ?string
    {
        return 'exports';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        activity('export')->causedBy($export->user)->event('leads_exported')
            ->withProperties(['rows' => $export->successful_rows, 'total' => $export->total_rows, 'export_id' => $export->getKey()])
            ->log("Exported {$export->successful_rows} lead(s)");

        $body = 'Your lead export has completed and '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' '.str('row')->plural($failed).' failed to export.';
        }

        return $body;
    }
}
