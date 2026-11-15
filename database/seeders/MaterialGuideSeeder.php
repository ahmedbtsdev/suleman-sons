<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MaterialGuide;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: the twelve guide entries (A.11): ten materials, the stage comparison and the plot tools. */
class MaterialGuideSeeder extends Seeder
{
    use SeedsPublishedContent;

    public function run(): void
    {
        $rows = fn (array $r): array => array_map(fn (array $x): array => ['label' => $x[0], 'cells' => [$x[1], $x[2]]], $r);

        $materials = [
            ['cement-concrete', 'Cement & Concrete', 'Cement, sand, crush and water - mixed, placed and cured properly.',
                'Concrete is cement, sand, crush and water in the right proportions, placed and cured properly. Curing with water over the following days matters as much as the mix.',
                ['image', 'site-structure.jpg', 'op-20-85', 'Fresh concrete and shuttering on site'], 'cement',
                ['Compare', 'Site-mixed', 'Ready-mix'], [
                    ['Mixed', 'On site, batch by batch, in a mixer', 'At a batching plant, delivered by transit mixer'],
                    ['Suits', 'Smaller pours and plots with narrow access', 'Larger slabs poured in one go, where a truck can reach'],
                    ['Check', 'Measured proportions and clean water', 'Placing it promptly, before it starts to set'],
                ]],
            ['steel-reinforcement', 'Steel & Reinforcement', 'Bars that carry the tension in columns, beams and slabs.',
                'Steel bars carry the tension in columns, beams and slabs. Correct bar size, spacing, overlap and cover are what make a frame strong.',
                ['texture', 'tex-steel', 'Ribbed steel bar texture'], 'steel',
                ['Compare', 'Main bars', 'Stirrups and ties'], [
                    ['Role', 'Carry tension along a beam, column or slab', 'Hold the main bars in place and resist shear'],
                    ['Placed', 'Along the member, lapped where bars join', 'Wrapped around the main bars at set spacing'],
                    ['Check', 'Bar size, number and laps as per drawings', 'Spacing and hooks as per drawings'],
                ]],
            ['bricks-blocks', 'Bricks & Blocks', 'Walls raised in the red structure, before any plaster.',
                'Walls close the frame and carry their own weight. Well-burnt bricks laid in a proper bond with full mortar joints make straight, durable walls. They are raised during the red structure, before any plaster goes on.',
                ['texture', 'tex-brick', 'Brick running bond texture'], 'bricks',
                ['Compare', 'Fired clay bricks', 'Concrete blocks'], [
                    ['Made from', 'Clay, burnt in a kiln', 'Cement, sand and aggregate, moulded and cured'],
                    ['Laying', 'Smaller units in a bond with full mortar joints', 'Larger units, fewer joints in each wall'],
                    ['Check', 'Even burning, true shape and edges', 'Even size and full curing before use'],
                ]],
            ['sand-crush', 'Sand & Crush', 'Clean, well-graded material for concrete and plaster.',
                'Clean, well-graded sand and crush give concrete and plaster their strength. Dusty or mixed material weakens everything it goes into.',
                ['texture', 'tex-sand', 'Sand grain texture'], 'sand',
                ['Compare', 'Sand for plaster', 'Crush for concrete'], [
                    ['Used in', 'Plaster and masonry mortar', 'Concrete for footings, columns, beams and slabs'],
                    ['Should be', 'Clean and fine, free of clay and dust', 'Clean, hard and well graded'],
                    ['Check', 'No silt or organic matter', 'No dust coating or flaky pieces'],
                ]],
            ['foundation-slabs', 'Foundation & Slabs', 'Footings spread the load; slabs form each floor and roof.',
                "Footings spread your building's weight into the ground; slabs form each floor and the roof. Both are designed from your drawings and soil.",
                ['image', 'site-structure.jpg', 'op-70-40', 'Slab edge and footing reinforcement on site'], 'foundation',
                ['Compare', 'Footings and plinth beam', 'Floor and roof slabs'], [
                    ['Role', 'Spread the load into firm ground and tie the walls at ground level', 'Form each floor and the roof, carrying loads to beams and columns'],
                    ['Designed from', 'Your drawings and the soil on site', 'Your drawings, spans and how each floor is used'],
                    ['Check', 'Depth and width as per drawings', 'Steel layers, cover and curing after casting'],
                ]],
            ['waterproofing', 'Waterproofing', 'Keeping moisture out of walls and ceilings.',
                'Damp-proof course at plinth level and proper roof treatment help keep moisture out of walls and ceilings.',
                ['texture', 'tex-membrane', 'Layered waterproofing membrane'], 'waterproofing',
                ['Compare', 'Damp-proof course', 'Roof waterproofing'], [
                    ['Where', 'At plinth level, within the walls', 'On the roof slab, under the top finish'],
                    ['Stops', 'Ground moisture rising into walls', 'Rain water seeping into ceilings'],
                    ['When', 'Before the walls rise above plinth', 'After the slab is cured, before the roof finish'],
                ]],
            ['electrical-plumbing', 'Electrical & Plumbing', 'Laid in before plaster and flooring.',
                'Wiring, conduits and pipework are laid before plaster and flooring, so planning them early avoids breaking finished walls later.',
                ['texture', 'tex-conduit', 'Conduit and pipe runs in a wall'], 'electrical',
                ['Compare', 'Concealed wiring', 'Surface wiring'], [
                    ['Runs', 'In conduits inside walls and slabs', 'In channels fixed on the wall surface'],
                    ['Planned', 'Before plaster and flooring', 'Can be added after finishing'],
                    ['Look', 'Hidden behind the finish', 'Visible on the wall'],
                ]],
            ['flooring-tiles', 'Flooring & Tiles', 'The finish you touch every day.',
                'Flooring is the finish you touch every day. Level bases, even joints and the right tile for each room make it last.',
                ['image', 'finished-interior.jpg', 'op-55-95', 'Light porcelain tile floor with fine even joints'], 'flooring',
                ['Compare', 'Tiles', 'Stone and marble'], [
                    ['Finish', 'Even, factory-made sizes and colours', 'Natural stone, each piece slightly different'],
                    ['Suits', 'Kitchens, bathrooms and everyday rooms', 'Entrances, stairs and drawing rooms'],
                    ['Check', 'A level base and even joints', 'Polishing and sealing after laying'],
                ]],
            ['paint-finishing', 'Paint & Finishing', 'Preparation decides how the paint looks.',
                'Smooth plaster, filler and primer come before colour; the preparation decides how the paint looks.',
                ['image', 'finished-interior.jpg', 'op-85-30', 'Smooth painted plaster wall'], 'paint',
                ['Compare', 'Interior emulsion', 'Exterior weather coat'], [
                    ['Used on', 'Inside walls and ceilings', 'Outside walls exposed to sun and rain'],
                    ['Made for', 'A smooth finish in a wide range of colours', 'Standing up to weather on the facade'],
                    ['Preparation', 'Smooth plaster, filler and primer', 'Sound, clean plaster and a suitable primer'],
                ]],
            ['doors-windows', 'Doors & Windows', 'Security, light and air in every room.',
                'Doors and windows set security, light and air in every room, and they are fitted after plaster to stay true.',
                ['texture', 'tex-door', 'Door and window elevation'], 'doors',
                ['Compare', 'Timber', 'Aluminium and uPVC'], [
                    ['Look', 'Warm, traditional finish', 'Slim, modern frames'],
                    ['Upkeep', 'Polish or paint from time to time', 'Wiped clean, with little refinishing'],
                    ['Check', 'Seasoned wood and true frames', 'Sealed joints and smooth-running fittings'],
                ]],
        ];

        $sort = 0;
        foreach ($materials as $i => [$slug, $name, $summary, $body, $visual, $diagram, $columns, $cmp]) {
            $attrs = [
                'kind' => 'material',
                'number_label' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'name' => ['en' => $name],
                'summary' => ['en' => $summary],
                'body' => ['en' => $body],
                'visual_type' => $visual[0],
                'diagram_key' => $diagram,
                'comparison' => ['en' => ['columns' => $columns, 'rows' => $rows($cmp)]],
                'sort' => ++$sort,
            ];

            if ($visual[0] === 'image') {
                $attrs += ['media_asset_id' => $this->media($visual[1]), 'media_class' => $visual[2], 'media_alt_override' => ['en' => $visual[3]]];
            } else {
                $attrs += ['texture_key' => $visual[1], 'texture_aria_label' => ['en' => $visual[2]]];
            }

            $this->seedPublished(MaterialGuide::class, ['slug' => $slug], $attrs);
        }

        $this->seedPublished(MaterialGuide::class, ['slug' => 'red-grey-or-complete-construction'], [
            'kind' => 'stage_comparison',
            'number_label' => '—',
            'name' => ['en' => 'Red, grey or complete construction'],
            'summary' => ['en' => 'What each stage includes, and what you arrange yourself.'],
            'body' => ['en' => 'Red structure, grey structure or complete construction'],
            'visual_type' => 'none',
            'comparison' => ['en' => [
                'columns' => ['Red Structure', 'Grey Structure', 'Complete Construction'],
                'lists' => [
                    ['Excavation', 'Foundation', 'Columns and beams', 'Slabs', 'Brickwork and masonry', 'Roofing', 'Bricks left bare, no plaster'],
                    ['Everything in red structure', 'Conduits and pipes in the walls', 'Cement plaster on the brickwork', 'Ceiling plaster', 'You arrange finishing separately'],
                    ['Everything in grey structure', 'Electrical and plumbing where included', 'Flooring', 'Painting', 'Doors, windows and fixtures', 'Finishing and handover'],
                ],
            ]],
            'sort' => ++$sort,
        ]);

        $this->seedPublished(MaterialGuide::class, ['slug' => 'plot-tools'], [
            'kind' => 'plot_tools',
            'number_label' => '—',
            'name' => ['en' => 'Plot tools'],
            'summary' => ['en' => 'Marla converter, plot area, covered area and floor guide.'],
            'body' => ['en' => 'Plot tools'],
            'visual_type' => 'none',
            'comparison' => ['en' => [
                'tools' => [
                    'standard' => 'Marla standard',
                    'converter' => 'Marla converter',
                    'plot_area' => 'Plot area calculator',
                    'covered_area' => 'Covered area calculator',
                    'floor_guide' => 'Floor configuration guide',
                ],
                'floor_configs' => [
                    'Single storey: every room on the Ground Floor, easy to extend upward later.',
                    'Double storey: the most common family home - Ground Floor and First Floor, often with a Mumty.',
                    'Multi-storey: three or more floors, needing structural design planned for the extra load from the start.',
                ],
            ]],
            'sort' => ++$sort,
        ]);
    }
}
