<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FollowUp;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FollowUp> */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'due_at' => now()->addDay(),
            'type' => 'call',
            'note' => 'Call back about the plot',
            'status' => 'pending',
        ];
    }
}
