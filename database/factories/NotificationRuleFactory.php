<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\NotificationRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NotificationRule> */
class NotificationRuleFactory extends Factory
{
    protected $model = NotificationRule::class;

    public function definition(): array
    {
        return [
            'name' => 'Rule '.$this->faker->unique()->numberBetween(1, 99999),
            'event' => 'lead.created',
            'conditions' => null,
            'actions' => ['notify_roles' => ['admin'], 'channels' => ['database']],
            'stop_processing' => false,
            'is_active' => true,
            'sort' => 50,
        ];
    }
}
