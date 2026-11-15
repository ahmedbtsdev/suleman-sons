<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ConstructionStage;
use Illuminate\Database\Seeder;

/**
 * The four construction stages (BACKEND-PLAN 6.6, Appendix A.5). Idempotent on `key`.
 * Copy is assembled from existing site sentences (test 39 checks it against the source HTML).
 */
class ConstructionStageSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            [
                'key' => 'foundation',
                'name' => 'Foundation',
                'summary' => 'Everything above depends on what is below.',
                'scope_items' => ['Excavation', 'Footings', 'Plinth beam', 'Damp-proof course'],
                'excludes_items' => [],
                'color_token' => 'concrete-dark',
                'default_rate_unit' => 'sqft_footprint',
            ],
            [
                'key' => 'red_structure',
                'name' => 'Red Structure',
                'summary' => 'The frame and brick shell of your building, raised from the ground up.',
                'scope_items' => ['Columns', 'Beams', 'Slabs', 'Brickwork', 'Masonry', 'Roofing'],
                'excludes_items' => ['Bricks left bare, no plaster'],
                'color_token' => 'brick',
                'default_rate_unit' => 'sqft_covered',
            ],
            [
                'key' => 'grey_structure',
                'name' => 'Grey Structure',
                'summary' => 'Conduits and pipes go in, then cement plaster covers the brickwork.',
                'scope_items' => ['Conduits in walls and slabs', 'Pipes set into the walls', 'Cement plaster on brick walls', 'Ceiling plaster'],
                'excludes_items' => ['You arrange finishing separately'],
                'color_token' => 'concrete',
                'default_rate_unit' => 'sqft_covered',
            ],
            [
                'key' => 'finishing',
                'name' => 'Finishing',
                'summary' => 'Flooring, paint, doors, windows and fixtures.',
                'scope_items' => ['Flooring', 'Painting', 'Doors, windows and fixtures', 'Electrical and plumbing where included'],
                'excludes_items' => [],
                'color_token' => 'paper-warm',
                'default_rate_unit' => 'sqft_covered',
            ],
        ];

        foreach ($stages as $sort => $data) {
            // Create-only (like the other content seeders): a re-run never overwrites copy edited in the CMS.
            if (ConstructionStage::query()->where('key', $data['key'])->exists()) {
                continue;
            }

            $stage = new ConstructionStage;
            $stage->fill([
                'key' => $data['key'],
                'name' => ['en' => $data['name']],
                'summary' => ['en' => $data['summary']],
                'scope_items' => ['en' => $data['scope_items']],
                'excludes_items' => ['en' => $data['excludes_items']],
                'color_token' => $data['color_token'],
                'default_rate_unit' => $data['default_rate_unit'],
                'is_priced' => true,
                'applies_storey_factor' => true,
                'is_active' => true,
                'sort' => $sort + 1,
            ]);
            $stage->save();
            $stage->publish(null, 'published', 'Seeded from BACKEND-PLAN A.5');
        }
    }
}
