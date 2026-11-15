<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\EstimateSource;
use App\Enums\LeadStatus;
use App\Enums\LostReason;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Models\Lead;
use App\Models\MarlaStandard;
use App\Models\PlotPreset;
use App\Models\Tag;
use App\Models\User;
use App\Services\Estimator\EstimateRecorder;
use App\Services\Leads\LeadReference;
use Illuminate\Database\Seeder;
use Throwable;

/**
 * 16.3 step 13: 30 obviously fake leads (phone 0300 00000xx, tagged "demo") across the statuses, with
 * estimates and follow-ups, for dashboards and manual testing. Never called from DatabaseSeeder:
 * php artisan db:seed --class=DemoDataSeeder; remove with php artisan demo:purge.
 *
 * The plan says source=manual, which is not a LeadSource value; demo leads use "other".
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Opt-in only, never on production (16.3 step 13, track I): DatabaseSeeder never calls this
        // class, and even an explicit --class=DemoDataSeeder refuses when APP_ENV=production.
        if (app()->environment('production')) {
            $this->command?->error('DemoDataSeeder refuses to run in production. Demo leads are fake data for local and staging dashboards.');

            return;
        }

        $tag = Tag::query()->firstOrCreate(['slug' => 'demo'], ['name' => 'demo', 'color' => 'gray']);
        $staff = User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->whereIn('name', ['sales', 'admin']))->pluck('id')->all();
        $statuses = [
            LeadStatus::New, LeadStatus::New, LeadStatus::New, LeadStatus::New, LeadStatus::New, LeadStatus::New,
            LeadStatus::Contacted, LeadStatus::Contacted, LeadStatus::Contacted, LeadStatus::Contacted, LeadStatus::Contacted,
            LeadStatus::SiteVisit, LeadStatus::SiteVisit, LeadStatus::SiteVisit, LeadStatus::SiteVisit,
            LeadStatus::Quoted, LeadStatus::Quoted, LeadStatus::Quoted, LeadStatus::Quoted,
            LeadStatus::Won, LeadStatus::Won, LeadStatus::Won,
            LeadStatus::Lost, LeadStatus::Lost, LeadStatus::Lost,
            LeadStatus::OnHold, LeadStatus::OnHold,
            LeadStatus::Spam, LeadStatus::Spam, LeadStatus::Spam,
        ];
        $types = ['New House', 'Grey Structure', 'Red Structure', 'Complete Construction', 'Renovation & Remodeling', 'Additional Floor'];
        $path = [
            LeadStatus::Contacted->value => [LeadStatus::Contacted],
            LeadStatus::SiteVisit->value => [LeadStatus::Contacted, LeadStatus::SiteVisit],
            LeadStatus::Quoted->value => [LeadStatus::Contacted, LeadStatus::SiteVisit, LeadStatus::Quoted],
            LeadStatus::Won->value => [LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Won],
            LeadStatus::Lost->value => [LeadStatus::Contacted, LeadStatus::Lost],
            LeadStatus::OnHold->value => [LeadStatus::OnHold],
            LeadStatus::Spam->value => [LeadStatus::Spam],
        ];

        foreach ($statuses as $i => $target) {
            $n = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $phone = '0300 00000'.$n;
            if (Lead::withTrashed()->where('phone', $phone)->exists()) {
                continue; // idempotent
            }

            $createdAt = now()->subDays(45 - $i)->setTime(10 + ($i % 8), 15);
            $lead = new Lead;
            $lead->forceFill([
                'reference' => LeadReference::next(),
                'name' => 'Demo Customer '.$n,
                'phone' => $phone,
                'email' => "demo{$n}@example.com",
                'city_location' => 'Gujranwala (demo)',
                'project_type' => $types[$i % count($types)],
                'plot_size_text' => [3, 5, 7, 10][$i % 4].' Marla',
                'details' => 'DEMO DATA: not a real customer.',
                'source' => 'other',
                'assigned_to' => $staff !== [] && $i % 3 !== 0 ? $staff[$i % count($staff)] : null,
                'last_submission_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
            $lead->tags()->syncWithoutDetaching([$tag->getKey()]);

            foreach ($path[$target->value] ?? [] as $step) {
                app(ChangeLeadStatus::class)->handle($lead, $step, null, 'Demo data', [
                    'lost_reason' => LostReason::Price->value,
                    'won_value_pkr' => 6500000,
                ]);
            }

            if ($target->isOpen() && $target !== LeadStatus::Spam) {
                $lead->followUps()->create([
                    'assigned_to' => $lead->assigned_to,
                    'due_at' => now()->addDays(($i % 5) - 2)->setTime(11, 0),
                    'type' => 'call',
                    'note' => 'Demo follow-up',
                    'status' => 'pending',
                ]);
            }

            if ($i % 2 === 0) {
                $this->estimate($lead);
            }
        }
    }

    private function estimate(Lead $lead): void
    {
        try {
            $input = EstimateInput::fromArray([
                'package' => 'grey_structure',
                'plot' => ['mode' => 'preset', 'preset_id' => PlotPreset::query()->where('marla_count', '5.00')->value('id')],
                'marla_standard' => ['mode' => 'standard', 'standard_id' => MarlaStandard::query()->where('sqft_per_marla', '225.00')->value('id')],
                'floors' => 2,
                'covered_per_floor_sqft' => 1000,
                'mumty' => ['enabled' => true, 'area_sqft' => 150],
                'quality' => 'standard',
                'addons' => [['key' => 'boundary_wall_gate']],
            ]);
            $result = app(EstimatorEngine::class)->calculate($input);
            $estimate = app(EstimateRecorder::class)->save($input, $result, EstimateSource::Staff, false, null, ['lead_id' => $lead->getKey()]);
            $lead->forceFill(['latest_estimate_id' => $estimate->getKey()])->save();
        } catch (Throwable) {
            // The estimator config is not seeded: demo leads without estimates.
        }
    }
}
