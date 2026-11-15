<?php

declare(strict_types=1);

namespace App\Actions\Quotations;

use App\Models\ConstructionStage;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\User;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Quotations\QuotationTotals;
use App\Settings\QuotationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * 7.10 "Create quotation" from a lead (optionally from one of its estimates). A draft is created with:
 *  - priced estimate: one lump-sum line per stage and per priced add-on, plus contingency (and travel)
 *    at the internal min, max or midpoint (the staff member chooses); the version's tax % is copied;
 *  - unpriced estimate: one line per included stage with its area (sq ft) and rate 0, for staff to price;
 *  - no estimate: no lines.
 * valid_until = today + QuotationSettings.default_validity_days; terms = QuotationSettings.default_terms
 * (PLACEHOLDER until the client writes them). Reference SS-Q-YYYY-NNNNN.
 */
final class CreateQuotationFromEstimate
{
    public const BASES = ['mid' => 'Midpoint of the internal range', 'min' => 'Internal minimum', 'max' => 'Internal maximum'];

    public function handle(Lead $lead, ?Estimate $estimate = null, string $basis = 'mid', ?User $by = null): Quotation
    {
        if ($estimate !== null && (int) $estimate->lead_id !== (int) $lead->getKey()) {
            $estimate = null; // never quote another lead's estimate
        }

        [$validity, $terms] = $this->settings();

        return DB::transaction(function () use ($lead, $estimate, $basis, $by, $validity, $terms): Quotation {
            $quotation = Quotation::query()->create([
                'reference' => 'TMP-'.Str::random(20),
                'lead_id' => $lead->getKey(),
                'estimate_id' => $estimate?->getKey(),
                'status' => 'draft',
                'valid_until' => now()->addDays($validity)->toDateString(),
                'terms_text' => $terms,
                'tax_pct' => $this->taxPct($estimate),
                'internal_notes' => self::fromPlaceholderRates($estimate) ? self::PLACEHOLDER_NOTE : null,
                'created_by' => $by?->getKey(),
            ]);
            $quotation->forceFill(['reference' => self::reference($quotation)])->saveQuietly();

            foreach ($this->lines($estimate, $basis) as $sort => $line) {
                $quotation->items()->create($line + ['sort' => $sort + 1]);
            }

            QuotationTotals::recalculate($quotation);

            activity('quotations')->performedOn($quotation)->causedBy($by)->event('created')
                ->withProperties(['lead' => $lead->reference, 'estimate' => $estimate?->reference, 'basis' => $basis])
                ->log("Quotation {$quotation->reference} created");

            return $quotation->refresh();
        });
    }

    /** Rule 0.1.4: prices prefilled from rates the client has not verified must be checked before sending. */
    public const PLACEHOLDER_NOTE = 'Prefilled from PLACEHOLDER rates (not client-verified). Check every rate before sending.';

    public static function fromPlaceholderRates(?Estimate $estimate): bool
    {
        if ($estimate === null || ! $estimate->priced) {
            return false;
        }
        $estimate->loadMissing('rateVersion');

        return $estimate->rateVersion?->is_verified !== true;
    }

    public static function reference(Quotation $quotation): string
    {
        return sprintf('%s-%s-%05d', (string) config('ss.quotations.reference_prefix', 'SS-Q'), ($quotation->created_at ?? now())->format('Y'), $quotation->getKey());
    }

    /** @return list<array{description: string, unit: ?string, qty: string, rate: string, construction_stage_id: ?int}> */
    private function lines(?Estimate $estimate, string $basis): array
    {
        if ($estimate === null) {
            return [];
        }

        $breakdown = (array) ($estimate->breakdown ?? []);
        $money = is_array($breakdown['money'] ?? null) ? $breakdown['money'] : null;
        $stageIds = ConstructionStage::query()->pluck('id', 'key')->all();
        $pick = function (mixed $min, mixed $max) use ($basis): string {
            $min = (int) $min;
            $max = (int) $max;

            return (string) match ($basis) {
                'min' => $min,
                'max' => $max,
                default => intdiv($min + $max, 2),
            };
        };

        $lines = [];
        if ($estimate->priced && $money !== null) {
            foreach ((array) ($money['stages'] ?? []) as $stage) {
                if (! is_array($stage)) {
                    continue;
                }
                $lines[] = [
                    'description' => (string) ($stage['name'] ?? $stage['stage'] ?? 'Stage'),
                    'unit' => 'lump sum',
                    'qty' => '1',
                    'rate' => $pick($stage['min'] ?? 0, $stage['max'] ?? 0),
                    'construction_stage_id' => $stageIds[(string) ($stage['stage'] ?? '')] ?? null,
                ];
            }
            foreach ((array) ($money['addons'] ?? []) as $addon) {
                if (is_array($addon) && ($addon['status'] ?? '') === 'priced' && isset($addon['min'], $addon['max'])) {
                    $lines[] = ['description' => (string) ($addon['name'] ?? $addon['key']), 'unit' => 'lump sum', 'qty' => '1',
                        'rate' => $pick($addon['min'], $addon['max']), 'construction_stage_id' => null];
                }
            }
            foreach (['travel' => 'Travel / site logistics', 'contingency' => 'Contingency'] as $key => $label) {
                $row = $money[$key] ?? null;
                if (is_array($row) && isset($row['min'], $row['max']) && ((int) $row['min'] > 0 || (int) $row['max'] > 0)) {
                    $lines[] = ['description' => $key === 'contingency' && isset($row['pct']) ? "{$label} ({$row['pct']} %)" : $label,
                        'unit' => 'lump sum', 'qty' => '1', 'rate' => $pick($row['min'], $row['max']), 'construction_stage_id' => null];
                }
            }

            return $lines;
        }

        foreach ((array) ($breakdown['scope'] ?? []) as $row) {
            if (is_array($row) && ($row['status'] ?? '') === 'included') {
                $lines[] = [
                    'description' => (string) ($row['name'] ?? $row['stage']),
                    'unit' => 'sq ft',
                    'qty' => isset($row['area_sqft']) ? (string) $row['area_sqft'] : '1',
                    'rate' => '0',
                    'construction_stage_id' => $stageIds[(string) ($row['stage'] ?? '')] ?? null,
                ];
            }
        }
        foreach ((array) ($estimate->addons ?? []) as $addon) {
            if (is_array($addon) && in_array($addon['status'] ?? '', ['priced', 'assessed_on_site'], true)) {
                $lines[] = ['description' => (string) ($addon['name'] ?? $addon['key']), 'unit' => 'lump sum', 'qty' => '1', 'rate' => '0', 'construction_stage_id' => null];
            }
        }

        return $lines;
    }

    private function taxPct(?Estimate $estimate): string
    {
        $tax = $estimate !== null ? (((array) ($estimate->breakdown ?? []))['money']['tax'] ?? null) : null;

        return is_array($tax) && isset($tax['pct']) ? (string) $tax['pct'] : '0';
    }

    /** @return array{0: int, 1: string} */
    private function settings(): array
    {
        try {
            $s = app(QuotationSettings::class);

            return [max(1, $s->default_validity_days), $s->default_terms];
        } catch (Throwable) {
            return [15, 'PLACEHOLDER: client to write the quotation terms.'];
        }
    }

    /**
     * Options for the estimate select (newest first).
     *
     * @return array<int, string>
     */
    public static function estimateOptions(Lead $lead): array
    {
        return $lead->estimates()->with(['package'])->latest()->get()
            ->mapWithKeys(fn (Estimate $e): array => [$e->getKey() => $e->reference.' · '.EstimatePresenter::customerSummary($e)])
            ->all();
    }
}
