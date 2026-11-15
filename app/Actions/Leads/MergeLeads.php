<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Models\Estimate;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\LeadSubmission;
use App\Models\Quotation;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * 8.5 merge (merge_leads): notes, follow-ups, submissions, estimates, tags and attachments move to the
 * primary; the secondary gets merged_into_id and is soft-deleted. Empty primary fields are filled
 * from the secondary. Logged. Quotations move too (M9).
 */
final class MergeLeads
{
    public function handle(Lead $primary, Lead $secondary, ?User $by = null): Lead
    {
        if ($primary->is($secondary)) {
            throw new InvalidArgumentException('A lead cannot be merged into itself.');
        }

        return DB::transaction(function () use ($primary, $secondary, $by): Lead {
            $id = $primary->getKey();

            LeadNote::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]);
            FollowUp::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]);
            LeadSubmission::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]);
            Estimate::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]);
            Quotation::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]); // Track G (M9)
            TrackingEvent::query()->where('lead_id', $secondary->getKey())->update(['lead_id' => $id]);
            Media::query()->where('model_type', $secondary->getMorphClass())->where('model_id', $secondary->getKey())
                ->update(['model_id' => $id]);

            $primary->tags()->syncWithoutDetaching($secondary->tags()->pluck('tags.id')->all());

            $fill = [];
            foreach (['email', 'plot_size_text', 'floors_text', 'construction_type', 'budget_text', 'start_timeframe',
                'preferred_contact_time', 'details', 'latest_estimate_id', 'utm_source', 'utm_medium', 'utm_campaign'] as $field) {
                if (blank($primary->{$field}) && filled($secondary->{$field})) {
                    $fill[$field] = $secondary->{$field};
                }
            }
            $fill['submissions_count'] = $primary->submissions_count + $secondary->submissions_count;
            $fill['last_submission_at'] = collect([$primary->last_submission_at, $secondary->last_submission_at])->filter()->max();
            $primary->forceFill($fill)->save();

            $secondary->forceFill(['merged_into_id' => $id])->save();
            $secondary->delete();

            $primary->notes()->create([
                'user_id' => $by?->getKey(),
                'type' => 'note',
                'body' => "Merged lead {$secondary->reference} into this lead.",
                'occurred_at' => now(),
            ]);

            activity('leads')->performedOn($primary)->causedBy($by)->event('merged')
                ->withProperties(['secondary' => $secondary->reference])
                ->log("Merged {$secondary->reference} into {$primary->reference}");

            return $primary->refresh();
        });
    }
}
