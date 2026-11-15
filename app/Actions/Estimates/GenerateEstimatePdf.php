<?php

declare(strict_types=1);

namespace App\Actions\Estimates;

use App\Models\Estimate;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Pdf\PdfRenderer;
use App\Settings\EstimatorSettings;
use Throwable;

/**
 * 7.10 estimate PDF (pdf/estimate.blade.php) on the private disk at estimates/{yyyy}/{reference}.pdf.
 * Money lines only when EstimatePresenter::showsPrices(); the rest is the customer's inputs, the stage
 * scope, the disclaimer and the validity note.
 */
final class GenerateEstimatePdf
{
    public function __construct(private readonly PdfRenderer $renderer) {}

    public function handle(Estimate $estimate, ?string $customerName = null): string
    {
        $bytes = $this->bytes($estimate, $customerName);
        $path = sprintf('estimates/%s/%s.pdf', ($estimate->created_at ?? now())->format('Y'), $estimate->reference);
        $this->renderer->store($path, $bytes);

        $estimate->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    public function bytes(Estimate $estimate, ?string $customerName = null): string
    {
        return $this->renderer->render('pdf.estimate', $this->viewData($estimate, $customerName), (string) $estimate->reference);
    }

    /** @return array<string, mixed> */
    public function viewData(Estimate $estimate, ?string $customerName = null): array
    {
        $estimate->loadMissing(['package', 'tier', 'location', 'rateVersion', 'lead']);
        $show = EstimatePresenter::showsPrices($estimate);
        $fmt = EstimatePresenter::formatter();
        $breakdown = (array) ($estimate->breakdown ?? []);
        $money = is_array($breakdown['money'] ?? null) ? $breakdown['money'] : [];
        $range = fn (mixed $r): ?string => is_array($r) && isset($r['min'], $r['max']) ? $fmt->formatRange((int) $r['min'], (int) $r['max']) : null;

        // Stage ranges by key (only used when prices are shown).
        $stageRanges = [];
        foreach ((array) ($money['stages'] ?? []) as $line) {
            if (is_array($line) && isset($line['stage'])) {
                $stageRanges[(string) $line['stage']] = $range($line);
            }
        }

        $scope = [];
        foreach ((array) ($breakdown['scope'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $scope[] = [
                'name' => (string) ($row['name'] ?? $row['stage'] ?? ''),
                'status' => EstimatePresenter::scopeLabel((string) ($row['status'] ?? '')),
                'area' => isset($row['area_sqft']) ? EstimatePresenter::number($row['area_sqft']) : null,
                'range' => $show ? ($stageRanges[(string) ($row['stage'] ?? '')] ?? null) : null,
            ];
        }

        $addons = [];
        foreach ((array) ($estimate->addons ?? []) as $line) {
            if (! is_array($line) || in_array($line['status'] ?? '', ['not_in_package', 'deduplicated'], true)) {
                continue;
            }
            $addons[] = [
                'name' => (string) ($line['name'] ?? $line['key'] ?? ''),
                'status' => EstimatePresenter::addonLabel((string) ($line['status'] ?? '')),
                'range' => $show && isset($line['min'], $line['max']) ? $fmt->formatRange((int) $line['min'], (int) $line['max']) : null,
            ];
        }

        $moneyLines = [];
        if ($show) {
            $moneyLines = array_filter([
                'Structure estimate' => $range($money['structure_total'] ?? null),
                'Finishing estimate' => $range($money['finishing_total'] ?? null),
                'Additional work estimate' => $range($money['addons_total'] ?? null),
            ]);
            $moneyLines['Cost per covered sq ft'] = isset($money['per_sqft']['min'], $money['per_sqft']['max'])
                ? $fmt->formatRange((int) $money['per_sqft']['min'], (int) $money['per_sqft']['max'])
                : $fmt->formatRange((int) $estimate->internal_per_sqft_min, (int) $estimate->internal_per_sqft_max);
            $moneyLines['Estimated total'] = (string) EstimatePresenter::customerRange($estimate);
        }

        return [
            'estimate' => $estimate,
            'date' => ($estimate->updated_at ?? now())->timezone((string) config('app.timezone'))->format('j M Y'),
            'rateVersion' => $estimate->rateVersion?->code,
            'customerName' => $customerName ?? $estimate->lead?->name,
            'inputs' => $this->inputs($estimate),
            'scope' => $scope,
            'addons' => $addons,
            'showPrices' => $show,
            'money' => $moneyLines,
            'totalLabel' => $show && is_string($money['total']['label'] ?? null) ? $money['total']['label'] : null,
            'noPriceLine' => EstimatePresenter::NO_PRICE_LINE,
            'disclaimer' => $this->setting('disclaimer_text', 'This is a preliminary estimate, subject to site inspection, drawings, material specifications and final project scope.'),
            'validityDays' => (int) $this->setting('estimate_validity_days', 15),
        ];
    }

    /** @return array<string, string> */
    private function inputs(Estimate $estimate): array
    {
        $n = fn (mixed $v): string => EstimatePresenter::number($v);
        $rows = [
            'Package' => EstimatePresenter::name($estimate->package) ?? '—',
            'Construction quality' => EstimatePresenter::name($estimate->tier) ?? '—',
            'Location' => EstimatePresenter::name($estimate->location, 'label') ?? '—',
        ];

        if ($estimate->length_ft !== null && $estimate->width_ft !== null) {
            $rows['Plot dimensions'] = $n($estimate->length_ft).' ft × '.$n($estimate->width_ft).' ft';
        }
        if ($estimate->marla_count !== null && (float) $estimate->marla_count > 0) {
            $rows['Plot size'] = $n($estimate->marla_count).' marla'
                .($estimate->sqft_per_marla !== null ? ' ('.$n($estimate->sqft_per_marla).' sq ft per marla)' : '');
        }
        $rows['Plot area'] = $n($estimate->plot_area_sqft).' sq ft';
        $rows['Floors'] = (string) $estimate->floors;
        if ($estimate->existing_floors !== null) {
            $rows['Existing floors'] = (string) $estimate->existing_floors;
        }
        $rows['Covered area per floor'] = $n($estimate->covered_per_floor_sqft).' sq ft';
        if ((float) $estimate->mumty_sqft > 0) {
            $rows['Mumty'] = $n($estimate->mumty_sqft).' sq ft';
        }
        if ((float) $estimate->basement_sqft > 0) {
            $rows['Basement'] = $n($estimate->basement_sqft).' sq ft';
        }
        $rows['Total covered area'] = $n($estimate->total_covered_sqft).' sq ft';

        $rooms = array_filter((array) ($estimate->rooms ?? []), fn ($v): bool => is_numeric($v) && (int) $v > 0);
        if ($rooms !== []) {
            $rows['Rooms'] = implode(', ', array_map(fn ($k, $v): string => $v.' '.str_replace('_', ' ', (string) $k), array_keys($rooms), $rooms));
        }
        if (filled($estimate->roof_type)) {
            $rows['Roof'] = ucfirst(str_replace('_', ' ', (string) $estimate->roof_type));
        }
        if (filled($estimate->other_requirement)) {
            $rows['Other requirement'] = (string) $estimate->other_requirement;
        }
        if (filled($estimate->quality_note)) {
            $rows['Quality note'] = (string) $estimate->quality_note;
        }

        return $rows;
    }

    private function setting(string $name, mixed $default): mixed
    {
        try {
            return app(EstimatorSettings::class)->{$name} ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }
}
