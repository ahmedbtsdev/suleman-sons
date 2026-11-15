<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\LostReason;
use App\Services\Leads\PhoneNormalizer;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A lead (8). Public references are per submission (8.5); leads.reference is the first submission's.
 *
 * @property LeadStatus $status
 * @property LeadSource $source
 */
class Lead extends Model implements HasMedia
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    public const DRAWINGS = 'drawings';

    /** @var list<string> */
    protected $fillable = [
        'reference', 'name', 'phone', 'phone_e164', 'email', 'city_location', 'project_type', 'plot_size_text',
        'floors_text', 'construction_type', 'budget_text', 'start_timeframe', 'preferred_contact_time', 'details',
        'status', 'lost_reason', 'lost_reason_text', 'priority', 'source', 'assigned_to', 'assigned_at',
        'first_contacted_at', 'site_visit_at', 'quoted_at', 'closed_at', 'won_value_pkr', 'latest_estimate_id',
        'previous_lead_id', 'merged_into_id', 'submissions_count', 'last_submission_at', 'utm_source', 'utm_medium',
        'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'referrer', 'landing_page', 'locale', 'is_spam',
        'spam_score', 'captcha_unverified', 'ip_hash', 'user_agent',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'new',
        'priority' => 'normal',
        'submissions_count' => 1,
        'locale' => 'en',
        'is_spam' => false,
        'spam_score' => 0,
        'captcha_unverified' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'source' => LeadSource::class,
            'priority' => LeadPriority::class,
            'lost_reason' => LostReason::class,
            'assigned_at' => 'datetime',
            'first_contacted_at' => 'datetime',
            'site_visit_at' => 'datetime',
            'quoted_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_submission_at' => 'datetime',
            'won_value_pkr' => 'integer',
            'submissions_count' => 'integer',
            'is_spam' => 'boolean',
            'spam_score' => 'integer',
            'captcha_unverified' => 'boolean',
            'anonymized_at' => 'datetime', // 8.9, leads:anonymize-old (track J)
        ];
    }

    protected static function booted(): void
    {
        // Keep the indexed E.164 copy in sync when staff edit the phone (8.5).
        static::saving(function (Lead $lead): void {
            if ($lead->isDirty('phone') || blank($lead->phone_e164)) {
                $lead->phone_e164 = PhoneNormalizer::toE164($lead->phone) ?? (string) $lead->phone_e164;
            }
            if ($lead->email !== null) {
                $lead->email = mb_strtolower(trim($lead->email)) ?: null;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        // 15.2: status, assignment, priority (tags are logged by the actions that change them).
        return LogOptions::defaults()
            ->useLogName('leads')
            ->logOnly(['status', 'assigned_to', 'priority', 'lost_reason', 'won_value_pkr', 'merged_into_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::DRAWINGS)
            ->useDisk((string) config('ss.leads.private_disk', 'local'))
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Images get a thumb; PDFs get none (8.4).
        if ($media !== null && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->fit(Fit::Max, 400, 400)
            ->performOnCollections(self::DRAWINGS);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<LeadSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(LeadSubmission::class);
    }

    /** @return HasMany<LeadNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class);
    }

    /** @return HasMany<LeadStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(LeadStatusHistory::class);
    }

    /** @return HasMany<FollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /** @return HasOne<FollowUp, $this> */
    public function nextFollowUp(): HasOne
    {
        return $this->hasOne(FollowUp::class)->ofMany(['due_at' => 'min'], fn (Builder $q) => $q->where('status', 'pending'));
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'lead_tag');
    }

    /** @return HasMany<Estimate, $this> */
    public function estimates(): HasMany
    {
        return $this->hasMany(Estimate::class);
    }

    /**
     * Track G (M9): formal quotations (7.10).
     *
     * @return HasMany<Quotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /** @return BelongsTo<Estimate, $this> */
    public function latestEstimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class, 'latest_estimate_id');
    }

    /** @return BelongsTo<Lead, $this> */
    public function previousLead(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_lead_id');
    }

    /** @return BelongsTo<Lead, $this> */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    /** @return HasMany<TrackingEvent, $this> */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    /** @param Builder<Lead> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', LeadStatus::openValues());
    }

    /**
     * 5.2 step 4: sales users see only leads assigned to them or unassigned. Everybody else with
     * ViewAny:Lead sees all.
     *
     * @param  Builder<Lead>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if ($user === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        if (self::isRowScoped($user)) {
            $query->where(fn (Builder $q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $user->getKey()));
        }
    }

    /** Sales staff are limited to assigned + unassigned leads; admins and viewers see all (5.2). */
    public static function isRowScoped(User $user): bool
    {
        return $user->hasRole('sales') && ! $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function isReturningCustomer(): bool
    {
        return $this->previous_lead_id !== null;
    }

    public function whatsappUrl(): ?string
    {
        $digits = ltrim((string) $this->phone_e164, '+');

        return $digits === '' ? null : 'https://wa.me/'.$digits;
    }
}
