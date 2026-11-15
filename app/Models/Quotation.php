<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuotationStatus;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A formal quotation (7.10, 14.4): line items, discount and tax, validity, terms and a PDF on the
 * private disk. Amounts are whole rupees.
 *
 * @property QuotationStatus $status
 * @property Carbon|null $valid_until
 * @property Carbon|null $sent_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $rejected_at
 */
class Quotation extends Model
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'reference', 'lead_id', 'estimate_id', 'status', 'currency', 'subtotal_pkr', 'discount_pkr', 'tax_pct',
        'tax_pkr', 'total_pkr', 'valid_until', 'intro_text', 'terms_text', 'internal_notes', 'pdf_path', 'sent_at',
        'accepted_at', 'rejected_at', 'created_by',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'draft',
        'currency' => 'PKR',
        'subtotal_pkr' => 0,
        'discount_pkr' => 0,
        'tax_pct' => 0,
        'tax_pkr' => 0,
        'total_pkr' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'subtotal_pkr' => 'integer',
            'discount_pkr' => 'integer',
            'tax_pct' => 'decimal:2',
            'tax_pkr' => 'integer',
            'total_pkr' => 'integer',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('quotations')
            ->logOnly(['status', 'total_pkr', 'discount_pkr', 'tax_pct', 'valid_until', 'sent_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Estimate, $this> */
    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<QuotationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * 5.2 step 4 applied through the lead: sales see quotations of assigned + unassigned leads only.
     *
     * @param  Builder<Quotation>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if ($user === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        if (Lead::isRowScoped($user)) {
            $query->whereHas('lead', fn (Builder $lead) => $lead
                ->where(fn (Builder $q) => $q->whereNull('assigned_to')->orWhere('assigned_to', $user->getKey())));
        }
    }

    /** True once the validity date has passed (valid until the end of that day, Asia/Karachi). */
    public function isPastValidity(): bool
    {
        return $this->valid_until !== null && $this->valid_until->copy()->endOfDay()->isPast();
    }
}
