<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ProjectCategory;
use Illuminate\Database\Seeder;

/** 16.3 step 8: portfolio filter categories (6.9). "Red Structure" is added inactive (Q7). */
class ProjectCategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'residential' => ['Residential', true],
        'commercial' => ['Commercial', true],
        'grey_structure' => ['Grey Structure', true],
        'complete_construction' => ['Complete Construction', true],
        'renovation' => ['Renovation', true],
        'red_structure' => ['Red Structure', false],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::CATEGORIES as $key => [$name, $active]) {
            ProjectCategory::query()->firstOrCreate(['key' => $key], [
                'name' => ['en' => $name],
                'sort' => ++$sort,
                'is_active' => $active,
            ]);
        }
    }
}
