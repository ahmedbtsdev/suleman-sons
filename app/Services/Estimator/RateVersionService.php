<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use App\Enums\PriceMode;
use App\Enums\RateVersionStatus;
use App\Estimator\Dec;
use App\Estimator\MaterialIndex;
use App\Estimator\RateResolver;
use App\Events\Estimator\EstimatorConfigChanged;
use App\Models\AddonRate;
use App\Models\ConstructionStage;
use App\Models\Material;
use App\Models\ProjectPackage;
use App\Models\QualityTier;
use App\Models\RateVersion;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rate version lifecycle (BACKEND-PLAN 7.6): clone, activate, verify, archive.
 *
 * Only drafts are editable. Overlapping active versions are impossible: activate() runs in a
 * transaction, locks every active row (lockForUpdate), re-checks for overlap under the lock and only
 * then writes, so concurrent activations serialize and the second one fails validation.
 */
final class RateVersionService
{
    /**
     * Draft copy of a version with all its lines (the only way to change rates of an active version).
     */
    public function clone(RateVersion $source, ?User $by = null, ?string $code = null): RateVersion
    {
        return DB::transaction(function () use ($source, $by, $code): RateVersion {
            $copy = $source->replicate([
                'status', 'effective_to', 'is_verified', 'verified_by', 'verified_at', 'verification_note',
                'material_baseline', 'created_by', 'activated_by', 'activated_at',
            ]);
            $copy->fill([
                'name' => Str::limit('Copy of '.$source->name, 120, ''),
                'code' => $code ?? $this->nextCode($source->code),
                'status' => RateVersionStatus::Draft->value,
                'effective_from' => RateResolver::today()->addDay()->toDateString(),
                'effective_to' => null,
                'is_verified' => false,
                'created_by' => $by?->id,
            ]);
            $copy->save();

            foreach ($source->rateLines as $line) {
                $copy->rateLines()->create($line->only(['construction_stage_id', 'quality_tier_id', 'unit', 'rate_min', 'rate_max', 'notes']));
            }
            foreach ($source->addonRates as $rate) {
                $copy->addonRates()->create($rate->only(['addon_id', 'quality_tier_id', 'pricing_type', 'rate_min', 'rate_max', 'applies_location', 'included_in_packages', 'notes']));
            }
            foreach ($source->materialWeights as $weight) {
                $copy->materialWeights()->create($weight->only(['construction_stage_id', 'material_id', 'weight']));
            }
            foreach ($source->materialCoefficients as $coefficient) {
                $copy->materialCoefficients()->create($coefficient->only(['construction_stage_id', 'quality_tier_id', 'material_id', 'qty_per_sqft']));
            }

            activity('estimator')->performedOn($copy)->causedBy($by)
                ->withProperties(['source' => $source->code])->log('rate_version.cloned');

            return $copy;
        });
    }

    /**
     * Problems that block activation (empty list = ready). Does not check overlap with other versions;
     * activate() does that under the lock.
     *
     * @return list<string>
     */
    public function validateForActivation(RateVersion $version, bool $allowBackdate = false): array
    {
        $errors = [];

        if ($version->status !== RateVersionStatus::Draft) {
            $errors[] = 'Only a draft version can be activated (this one is '.$version->status->getLabel().').';
        }

        $today = RateResolver::today();
        if (! $allowBackdate && $version->effective_from !== null
            && CarbonImmutable::parse($version->effective_from->toDateString(), RateResolver::TIMEZONE)->lessThan($today)) {
            $errors[] = 'The effective date '.$version->effective_from->toDateString().' is in the past. Confirm the back-date to activate it.';
        }

        // Every auto package × auto tier × priced stage needs a rate line with 0 < min <= max.
        $lines = [];
        foreach ($version->rateLines()->get() as $line) {
            $lines[$line->construction_stage_id][$line->quality_tier_id] = $line;
        }
        $tiers = QualityTier::query()->where('is_active', true)->where('price_mode', PriceMode::Auto->value)->orderBy('sort')->get();
        $needed = [];
        foreach (ProjectPackage::query()->where('is_active', true)->where('price_mode', PriceMode::Auto->value)->with('stages')->orderBy('sort')->get() as $package) {
            foreach ($package->stages as $stage) {
                if (! $stage->is_active || ! $stage->is_priced || ($package->excludes_foundation && $stage->key === 'foundation')) {
                    continue;
                }
                $needed[$stage->id]['stage'] = $stage;
                $needed[$stage->id]['packages'][] = $package->getTranslation('name', 'en');
            }
        }
        foreach ($needed as $stageId => $info) {
            /** @var ConstructionStage $stage */
            $stage = $info['stage'];
            foreach ($tiers as $tier) {
                $line = $lines[$stageId][$tier->id] ?? null;
                $label = $stage->getTranslation('name', 'en').' × '.$tier->getTranslation('name', 'en');
                if ($line === null || $line->rate_min === null || $line->rate_max === null) {
                    $errors[] = "Missing rate line: {$label} (needed by ".implode(', ', array_unique($info['packages'])).').';

                    continue;
                }
                $min = Dec::of($line->getRawOriginal('rate_min'));
                $max = Dec::of($line->getRawOriginal('rate_max'));
                if (! $min->isPositive() || $min->isGreaterThan($max)) {
                    $errors[] = "Invalid rate line: {$label} must have 0 < min ≤ max (min {$min}, max {$max}).";
                }
            }
        }

        // Stage material weights: Σ per stage <= 1.
        $sums = [];
        foreach ($version->materialWeights()->get() as $weight) {
            $sums[$weight->construction_stage_id] = ($sums[$weight->construction_stage_id] ?? BigDecimal::zero())
                ->plus(Dec::of($weight->getRawOriginal('weight')));
        }
        foreach ($sums as $stageId => $sum) {
            if ($sum->isGreaterThan(1)) {
                $name = ConstructionStage::query()->find($stageId)?->getTranslation('name', 'en') ?? (string) $stageId;
                $errors[] = "Material weights for {$name} add up to {$sum}, more than 1.";
            }
        }

        // Add-on rates: unique per (addon, tier), including the NULL (all tiers) tier.
        $duplicates = AddonRate::query()
            ->where('rate_version_id', $version->id)
            ->select('addon_id', 'quality_tier_id', DB::raw('COUNT(*) as c'))
            ->groupBy('addon_id', 'quality_tier_id')
            ->having('c', '>', 1)
            ->with('addon')
            ->get();
        foreach ($duplicates as $duplicate) {
            $errors[] = 'Duplicate add-on rate for '.($duplicate->addon?->getTranslation('name', 'en') ?? '#'.$duplicate->addon_id)
                .($duplicate->quality_tier_id === null ? ' (all tiers)' : '').'.';
        }

        return $errors;
    }

    /**
     * @throws RateVersionException
     */
    public function activate(RateVersion $version, ?User $by = null, bool $allowBackdate = false): RateVersion
    {
        $errors = $this->validateForActivation($version, $allowBackdate);
        if ($errors !== []) {
            throw new RateVersionException($errors);
        }

        $activated = DB::transaction(function () use ($version, $by, $allowBackdate): RateVersion {
            // Lock every active version, then the candidate itself, and re-check under the lock.
            $active = RateVersion::query()
                ->where('status', RateVersionStatus::Active->value)
                ->orderBy('effective_from')
                ->lockForUpdate()
                ->get();
            /** @var RateVersion $fresh */
            $fresh = RateVersion::query()->whereKey($version->getKey())->lockForUpdate()->firstOrFail();

            $errors = $fresh->status === RateVersionStatus::Draft ? [] : ['This version is no longer a draft (it was activated or archived meanwhile).'];
            $from = CarbonImmutable::parse($fresh->effective_from->toDateString());

            $previous = [];
            foreach ($active as $other) {
                if ($other->is($fresh)) {
                    continue;
                }
                $otherFrom = CarbonImmutable::parse($other->effective_from->toDateString());
                if ($otherFrom->greaterThanOrEqualTo($from)) {
                    $errors[] = "Overlaps the active version {$other->code} (effective from {$otherFrom->toDateString()}). Choose a later effective date or archive {$other->code} first.";

                    continue;
                }
                if ($other->effective_to === null || CarbonImmutable::parse($other->effective_to->toDateString())->greaterThanOrEqualTo($from)) {
                    $previous[] = $other;
                }
            }
            if ($errors !== []) {
                throw new RateVersionException($errors);
            }

            $newTo = $from->subDay()->toDateString();
            foreach ($previous as $other) {
                $other->forceFill(['effective_to' => $newTo])->save();
                activity('estimator')->performedOn($other)->causedBy($by)
                    ->withProperties(['effective_to' => $newTo, 'superseded_by' => $fresh->code])->log('rate_version.end_dated');
            }

            $fresh->forceFill([
                'status' => RateVersionStatus::Active->value,
                'material_baseline' => $this->baselineSnapshot(),
                'activated_by' => $by?->id,
                'activated_at' => now(),
            ])->save();

            activity('estimator')->performedOn($fresh)->causedBy($by)
                ->withProperties(['effective_from' => $from->toDateString(), 'back_dated' => $allowBackdate])->log('rate_version.activated');

            return $fresh;
        });

        EstimatorConfigChanged::dispatch('rate_version.activated', $activated->id);

        return $activated;
    }

    /**
     * Record the client's confirmation of the rates (verify_rate_version). A note is required.
     *
     * @throws RateVersionException
     */
    public function verify(RateVersion $version, string $note, ?User $by = null): RateVersion
    {
        $note = trim($note);
        $errors = [];
        if ($note === '') {
            $errors[] = 'A verification note is required (e.g. "Confirmed by Mr. X on call 2026-11-20").';
        }
        if ($version->status === RateVersionStatus::Archived) {
            $errors[] = 'An archived version cannot be verified.';
        }
        if ($errors !== []) {
            throw new RateVersionException($errors);
        }

        $version->forceFill([
            'is_verified' => true,
            'is_placeholder' => false, // the client confirmed these figures
            'verified_by' => $by?->id,
            'verified_at' => now(),
            'verification_note' => Str::limit($note, 500, ''),
        ])->save();

        activity('estimator')->performedOn($version)->causedBy($by)->withProperties(['note' => $note])->log('rate_version.verified');
        EstimatorConfigChanged::dispatch('rate_version.verified', $version->id);

        return $version;
    }

    public function archive(RateVersion $version, ?User $by = null): RateVersion
    {
        $version->forceFill(['status' => RateVersionStatus::Archived->value])->save();

        activity('estimator')->performedOn($version)->causedBy($by)->log('rate_version.archived');
        EstimatorConfigChanged::dispatch('rate_version.archived', $version->id);

        return $version;
    }

    /**
     * Current price of every material (all locations), as {material_id: "price"}.
     *
     * @return array<string, string>
     */
    public function baselineSnapshot(): array
    {
        $today = RateResolver::today();
        $baseline = [];
        foreach (Material::query()->orderBy('id')->pluck('id') as $id) {
            $price = MaterialIndex::currentPrice((int) $id, $today, null);
            if ($price !== null) {
                $baseline[(string) $id] = (string) Dec::str($price);
            }
        }

        return $baseline;
    }

    private function nextCode(string $code): string
    {
        $base = Str::limit(preg_replace('/-COPY\d*$/', '', $code) ?? $code, 22, '');
        $candidate = $base.'-COPY';
        $n = 1;
        while (RateVersion::query()->where('code', $candidate)->exists()) {
            $n++;
            $candidate = $base.'-COPY'.$n;
        }

        return $candidate;
    }
}
