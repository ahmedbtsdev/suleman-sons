<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Quotations\QuotationTotals;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One quotation line (14.4): qty × rate = amount_pkr (whole rupees, half up). */
class QuotationItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['quotation_id', 'sort', 'construction_stage_id', 'description', 'unit', 'qty', 'rate', 'amount_pkr'];

    /** @var array<string, mixed> */
    protected $attributes = ['sort' => 0, 'qty' => 1, 'rate' => 0, 'amount_pkr' => 0];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'qty' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount_pkr' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (QuotationItem $item): void {
            $item->amount_pkr = QuotationTotals::amount($item->qty, $item->rate);
        });
    }

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /** @return BelongsTo<ConstructionStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'construction_stage_id');
    }
}
