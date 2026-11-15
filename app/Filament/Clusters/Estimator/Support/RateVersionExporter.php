<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Support;

use App\Models\RateVersion;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "Export to XLSX" for a rate version (BACKEND-PLAN 7.6): factors, stage rates, add-on rates and
 * material weights in one sheet. OpenSpout ships with Filament's exporter.
 */
final class RateVersionExporter
{
    public static function download(RateVersion $version): BinaryFileResponse
    {
        $version->loadMissing(['rateLines.stage', 'rateLines.tier', 'addonRates.addon', 'addonRates.tier', 'materialWeights.stage', 'materialWeights.material']);

        $path = storage_path('app/private/tmp');
        if (! is_dir($path)) {
            mkdir($path, 0775, true);
        }
        $file = $path.'/'.$version->code.'-'.now()->format('YmdHis').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($file);
        $row = fn (array $values) => $writer->addRow(Row::fromValues($values));

        $row(['Rate version', $version->code, $version->name]);
        $row(['Status', $version->status->value, 'Verified', $version->is_verified ? 'yes' : 'no', 'Placeholder', $version->is_placeholder ? 'PLACEHOLDER' : 'no']);
        $row(['Effective from', $version->effective_from?->toDateString(), 'Effective to', $version->effective_to?->toDateString() ?? '']);
        $row(['Contingency %', (string) $version->contingency_pct, 'Tax', $version->tax_enabled ? (string) $version->tax_pct : 'off',
            'Rounding step', (string) $version->rounding_step_pkr, 'Per sq ft rounding', (string) $version->per_sqft_rounding,
            'Min spread %', (string) $version->min_spread_pct, 'Mumty factor', (string) $version->mumty_factor]);
        $row(['Storey factors', json_encode($version->storey_factors)]);
        $row([]);

        $row(['Stage', 'Tier', 'Unit', 'Rate min', 'Rate max', 'Notes']);
        foreach ($version->rateLines->sortBy(fn ($l) => [$l->stage?->sort, $l->tier?->sort]) as $line) {
            $row([$line->stage?->key, $line->tier?->key, $line->unit->value, (string) $line->rate_min, (string) $line->rate_max, (string) $line->notes]);
        }
        $row([]);

        $row(['Add-on', 'Tier', 'Pricing type', 'Rate min', 'Rate max', 'Applies location', 'Included in packages', 'Notes']);
        foreach ($version->addonRates as $rate) {
            $row([$rate->addon?->key, $rate->tier?->key ?? 'all', $rate->pricing_type->value, (string) $rate->rate_min, (string) $rate->rate_max,
                $rate->applies_location ? 'yes' : 'no', implode(', ', (array) $rate->included_in_packages), (string) $rate->notes]);
        }
        $row([]);

        $row(['Stage', 'Material', 'Weight']);
        foreach ($version->materialWeights as $weight) {
            $row([$weight->stage?->key, $weight->material?->key, (string) $weight->weight]);
        }

        $writer->close();

        return response()->download($file, basename($file))->deleteFileAfterSend();
    }
}
