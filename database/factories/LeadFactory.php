<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Lead;
use App\Services\Leads\LeadReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        $digits = str_pad((string) fake()->unique()->numberBetween(0, 9999999), 7, '0', STR_PAD_LEFT);

        return [
            'reference' => LeadReference::next(),
            'name' => fake()->name(),
            'phone' => '0300 '.$digits,
            'phone_e164' => '+92300'.$digits,
            'email' => fake()->unique()->safeEmail(),
            'city_location' => 'Gujranwala',
            'project_type' => 'New House',
            'plot_size_text' => '5 Marla',
            'status' => 'new',
            'source' => 'enquiry_form',
            'priority' => 'normal',
            'submissions_count' => 1,
            'last_submission_at' => now(),
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn (): array => ['status' => $status, 'is_spam' => $status === 'spam']);
    }

    public function assignedTo(?int $userId): static
    {
        return $this->state(fn (): array => ['assigned_to' => $userId, 'assigned_at' => $userId ? now() : null]);
    }
}
