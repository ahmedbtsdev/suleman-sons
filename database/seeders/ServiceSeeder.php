<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ConstructionStage;
use App\Models\Service;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/** 16.3 step 7: the seven services (A.4, re-verified against the HTML). */
class ServiceSeeder extends Seeder
{
    use SeedsPublishedContent;

    /** slug => [number, name, description, scope, media file, class, alt, drawing, stage keys] */
    public const SERVICES = [
        'residential-construction' => ['01', 'Residential Construction', 'New homes built around the way your family lives.',
            ['Houses', 'Custom homes', 'Single-storey', 'Double-storey', 'Multi-storey buildings'],
            'house-facade.jpg', 'op-c-35', 'A finished white two-storey house with a flat roof, front porch and lawn', null, []],
        'commercial-construction' => ['02', 'Commercial Construction', 'Practical, durable buildings for trade and work.',
            ['Offices', 'Shops', 'Commercial buildings', 'Business spaces'],
            'commercial-frontage.jpg', 'op-c-70', 'A contemporary commercial building with lit ground floor shopfronts and offices above', null, []],
        'red-structure' => ['03', 'Red Structure', 'The frame and brick shell of your building, raised from the ground up. The bricks are left exposed, with no plaster yet.',
            ['Excavation', 'Foundation', 'Columns', 'Beams', 'Slabs', 'Brickwork', 'Masonry', 'Roofing'],
            null, null, null, 'red_structure_drawing', ['foundation', 'red_structure']],
        'grey-structure' => ['04', 'Grey Structure', 'The red structure is plastered. Conduits and pipes are set into the walls first, then cement plaster covers the brickwork and ceilings, leaving a grey shell ready for finishing.',
            ['Everything in red structure', 'Conduits in walls and slabs', 'Pipes set into the walls', 'Cement plaster on brick walls', 'Ceiling plaster', 'Grey shell ready for finishing'],
            null, null, null, 'grey_structure_drawing', ['foundation', 'red_structure', 'grey_structure']],
        'complete-construction' => ['05', 'Complete Construction', 'One team from the first drawing to the last fitting. Electrical and plumbing work is included where agreed in your scope.',
            ['Planning', 'Red structure', 'Grey structure', 'Electrical and plumbing where included', 'Flooring', 'Painting', 'Fixtures', 'Finishing'],
            'finished-interior.jpg', 'op-60-70', 'Smooth plastered wall and polished tile floor in a finished home', null, ['foundation', 'red_structure', 'grey_structure', 'finishing']],
        'renovation-remodeling' => ['06', 'Renovation & Remodeling', 'New life for an existing building, from repairs to an additional floor.',
            ['Complete renovation', 'Extensions', 'Additional floors', 'Kitchen and bathroom upgrades', 'Repairs', 'Interior improvements'],
            'finished-interior.jpg', 'op-5-60', 'Kitchen side of a home interior with a traced outline of new walls and an additional floor', 'renovation_overlay', []],
        'planning-estimation' => ['07', 'Planning & Estimation', 'Clarity before construction begins.',
            ['Project consultation', 'Plot requirements', 'Material planning', 'Area calculations', 'Cost estimates'],
            null, null, null, 'planning_drawing', []],
    ];

    public function run(): void
    {
        $sort = 0;

        foreach (self::SERVICES as $slug => [$number, $name, $desc, $scope, $file, $class, $alt, $drawing, $stages]) {
            $stageIds = Schema::hasTable('construction_stages')
                ? ConstructionStage::query()->whereIn('key', $stages)->pluck('id')->all()
                : [];

            $this->seedPublished(Service::class, ['slug' => $slug], [
                'number_label' => $number,
                'name' => ['en' => $name],
                'short_description' => ['en' => $desc],
                'scope_items' => ['en' => $scope],
                'enquiry_type' => $name,
                'media_asset_id' => $file === null ? null : $this->media($file),
                'media_alt_override' => $alt === null ? null : ['en' => $alt],
                'media_class' => $class,
                'drawing_key' => $drawing,
                'sort' => ++$sort,
            ], ['stages' => $stageIds]);
        }
    }
}
