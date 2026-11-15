<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Lead;
use App\Models\Quotation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Quotation> */
class QuotationFactory extends Factory
{
    protected $model = Quotation::class;

    public function definition(): array
    {
        return [
            'reference' => 'SS-Q-'.now()->format('Y').'-'.Str::upper(Str::random(6)),
            'lead_id' => Lead::factory(),
            'status' => 'draft',
            'valid_until' => now()->addDays(15)->toDateString(),
            'terms_text' => 'PLACEHOLDER: client to write the quotation terms.',
        ];
    }
}
