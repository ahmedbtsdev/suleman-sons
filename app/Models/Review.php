<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Services\Content\ContentVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * 6.12: a customer review. Only real, verified reviews with consent are ever published: see
 * scopePublishable() (the single publication rule, used by the site, the API and the JSON-LD).
 * customer_name, lead, evidence and IP hash are private; display_name / city / body / rating are public.
 * Status changes go through App\Actions\Reviews\ReviewWorkflow (verify / approve / reject / hide).
 *
 * @property ReviewStatus $status
 * @property ReviewSource $source
 * @property Carbon|null $consent_at
 * @property Carbon|null $verified_at
 * @property Carbon|null $approved_at
 */
class Review extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    public const EVIDENCE = 'evidence';

    public const CONSENT_METHODS = [
        'review_form' => 'Review form checkbox (review link)',
        'written' => 'Written permission (signed / letter)',
        'whatsapp' => 'WhatsApp message',
        'email' => 'Email',
        'verbal_recorded' => 'Verbal (recorded by staff)',
        'public_platform' => 'Posted publicly by the customer (Google / Facebook)',
    ];

    /** @var list<string> */
    public array $translatable = ['body'];

    /** @var list<string> */
    protected $fillable = [
        'lead_id', 'project_id', 'customer_name', 'display_name', 'city', 'rating', 'body', 'source', 'source_url',
        'consent_given', 'consent_at', 'consent_method', 'sort',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending', 'consent_given' => false, 'sort' => 0];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'source' => ReviewSource::class,
            'rating' => 'integer',
            'consent_given' => 'boolean',
            'consent_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Only changes that can affect the public site bump the content version (a new pending
        // submission does not, so spam on the review form cannot thrash the public caches).
        $bump = function (Review $review): void {
            $was = $review->getOriginal('status');
            $wasApproved = ($was instanceof ReviewStatus ? $was : ReviewStatus::tryFrom((string) $was)) === ReviewStatus::Approved;
            if ($wasApproved || $review->status === ReviewStatus::Approved) {
                ContentVersion::bump();
            }
        };
        static::saved($bump);
        static::deleted($bump);
        static::restored($bump);
    }

    /**
     * 6.12 publication rule: approved AND consent given AND verified AND at least one piece of evidence
     * (a linked lead, a public source URL or a private evidence screenshot).
     *
     * @param  Builder<self>  $query
     */
    public function scopePublishable(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved->value)
            ->where('consent_given', true)
            ->whereNotNull('verified_at')
            ->where(fn (Builder $q) => $q->whereNotNull('lead_id')->orWhereNotNull('source_url')->orWhereNotNull('evidence_media_id'));
    }

    /** @param Builder<self> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort')->orderByDesc('approved_at')->orderByDesc('id');
    }

    public function isPublishable(): bool
    {
        return $this->status === ReviewStatus::Approved
            && $this->consent_given
            && $this->verified_at !== null
            && $this->hasEvidence();
    }

    public function hasEvidence(): bool
    {
        return $this->lead_id !== null || filled($this->source_url) || $this->evidence_media_id !== null;
    }

    public function text(?string $locale = null): string
    {
        return (string) $this->getTranslation('body', $locale ?? app()->getLocale());
    }

    /** "Ahmed K., DC Colony" style public byline: display name plus the city when given. */
    public function byline(): string
    {
        return trim($this->display_name.(filled($this->city) ? ', '.$this->city : ''));
    }

    /**
     * Public shape (API / site). Never the customer's private name, the lead, the evidence or the IP hash.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(?string $locale = null): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'city' => $this->city,
            'rating' => $this->rating,
            'body' => $this->text($locale),
            'source' => $this->source->value,
            'source_url' => in_array($this->source, [ReviewSource::Google, ReviewSource::Facebook], true) ? $this->source_url : null,
            'date' => $this->approved_at?->toDateString(),
        ];
    }

    public function registerMediaCollections(): void
    {
        // Private screenshot of the original review (never public).
        $this->addMediaCollection(self::EVIDENCE)
            ->singleFile()
            ->useDisk((string) config('ss.leads.private_disk', 'local'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasOne<ReviewRequest, $this> */
    public function request(): HasOne
    {
        return $this->hasOne(ReviewRequest::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('reviews')
            ->logOnly(['display_name', 'city', 'rating', 'body', 'source', 'source_url', 'consent_given', 'consent_method', 'status', 'verified_by', 'verified_at', 'approved_by', 'approved_at', 'rejection_reason'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
