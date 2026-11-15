<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectCategory;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/**
 * 16.3 step 8: the six portfolio cards (A.10). All use stock photography or a drawing, so all
 * are is_sample = true. No dates, places, areas or floors are invented (all null).
 */
class ProjectSeeder extends Seeder
{
    use SeedsPublishedContent;

    /** slug => [title, category key, type label, scope, cover, class, alt, drawing, overlay] */
    public const PROJECTS = [
        'double-storey-family-home' => ['Double storey family home', 'residential', 'Residential', null,
            'house-facade.jpg', 'op-c-35', 'A finished white two-storey house with a flat roof, front porch and lawn', null, null],
        'commercial-shops-with-offices-above' => ['Commercial · shops with offices above', 'commercial', 'Commercial', 'Commercial building, structure and finishing.',
            'commercial-frontage.jpg', null, 'Ground-floor shopfronts with offices above at dusk', null, null],
        'grey-structure-family-home' => ['Grey structure · family home', 'grey_structure', 'Grey Structure', 'Red structure first, then conduits and cement plaster over the brickwork.',
            'site-structure.jpg', null, 'A reinforced concrete family home in grey structure', null, null],
        'complete-construction-finished-interiors' => ['Complete construction · finished interiors', 'complete_construction', 'Complete Construction', 'Red and grey structure, then flooring, paint and fixtures.',
            'finished-interior.jpg', null, 'Finished interior with plaster, tiles and fixtures', null, null],
        'renovation-kitchens-and-added-floors' => ['Renovation · kitchens and added floors', 'renovation', 'Renovation', 'Kitchen upgrades and additional floors on existing houses.',
            'finished-interior.jpg', 'op-0-60', 'Kitchen side of a renovated home', null, 'renovation_overlay'],
        'planned-home-drawings-first' => ['Planned home · drawings first', 'residential', 'Residential', 'Planning, drawings and estimation before construction.',
            null, null, null, 'facade_drawing', null],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::PROJECTS as $slug => [$title, $cat, $type, $scope, $cover, $class, $alt, $drawing, $overlay]) {
            $this->seedPublished(Project::class, ['slug' => $slug], [
                'title' => ['en' => $title],
                'project_category_id' => ProjectCategory::query()->where('key', $cat)->value('id'),
                'type_label' => ['en' => $type],
                'scope' => $scope === null ? null : ['en' => $scope],
                'is_sample' => true,
                'show_on_home' => true,
                'cover_media_asset_id' => $cover === null ? null : $this->media($cover),
                'cover_alt_override' => $alt === null ? null : ['en' => $alt],
                'cover_class' => $class,
                'drawing_key' => $drawing,
                'overlay_key' => $overlay,
                'sort' => ++$sort,
            ]);
        }
    }
}
