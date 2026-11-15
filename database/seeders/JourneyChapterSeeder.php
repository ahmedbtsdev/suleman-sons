<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ConstructionStage;
use App\Models\JourneyChapter;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/** 16.3 step 8: the five journey chapters (A.6) with their slot-keyed extras. */
class JourneyChapterSeeder extends Seeder
{
    use SeedsPublishedContent;

    public function run(): void
    {
        $chapters = [
            'vision' => [
                'nav_label' => 'SS-04.1 The Vision', 'label' => 'Chapter 01 · Planning', 'title' => 'The Vision',
                'body' => 'It starts on paper. We understand your plot, your family and your budget, then plan rooms, light and movement before any digging begins. Tap a room to explore a typical double storey plan.',
                'stage' => null, 'media' => null, 'alt' => null,
                'extras' => ['floors' => [
                    ['key' => 'ground', 'tab_label' => 'GROUND FLOOR', 'rooms' => [
                        ['slot' => 'room--12', 'label' => 'Bedroom', 'note' => 'Bedroom · a ground floor room suits family members who would rather not climb stairs'],
                        ['slot' => 'room--11', 'label' => 'TV Lounge', 'note' => 'TV lounge · the everyday family room, at the centre of the house'],
                        ['slot' => 'room--10', 'label' => 'Bedroom', 'note' => 'Bedroom · at the back of the house, away from the street'],
                        ['slot' => 'room--9', 'label' => 'Car Porch', 'note' => 'Car porch · covered parking at the front, behind the gate'],
                        ['slot' => 'room--8', 'label' => 'Drawing Room', 'note' => 'Drawing room · near the entrance, so guests are received without passing through the house'],
                        ['slot' => 'room--7', 'label' => 'Kitchen', 'note' => 'Kitchen · beside the drawing room for serving guests'],
                        ['slot' => 'room--6', 'label' => 'Stairs', 'note' => 'Stairs · up to the first floor and the mumty on the roof'],
                    ]],
                    ['key' => 'first', 'tab_label' => 'FIRST FLOOR', 'rooms' => [
                        ['slot' => 'room--5', 'label' => 'Bedroom', 'note' => 'Bedroom · upstairs rooms give each part of the family its own space'],
                        ['slot' => 'room--4', 'label' => 'Bedroom', 'note' => 'Bedroom · walls sit over the ground floor walls, so the structure carries straight down'],
                        ['slot' => 'room--3', 'label' => 'Bedroom', 'note' => 'Bedroom · at the back of the upper floor, the quietest room in the house'],
                        ['slot' => 'room--2', 'label' => 'Terrace', 'note' => 'Terrace · open space over the car porch below'],
                        ['slot' => 'room--1', 'label' => 'Lounge', 'note' => 'Lounge · a sitting area for the upper floor, at the top of the stairs'],
                    ]],
                ]],
            ],
            'foundation' => [
                'nav_label' => 'SS-04.2 The Foundation', 'label' => 'Chapter 02 · Below ground', 'title' => 'The Foundation',
                'body' => 'Everything above depends on what is below. Excavation, footings and the plinth beam are set out to your drawings so the building above has the base it needs.',
                'stage' => 'foundation', 'media' => null, 'alt' => null,
                'extras' => ['hotspots' => [
                    ['slot' => 'hot--at3', 'aria_label' => 'Footing', 'text' => 'The footing spreads the weight of your building into firm ground.'],
                    ['slot' => 'hot--at2', 'aria_label' => 'Plinth beam', 'text' => 'The plinth beam ties the walls together at ground level.'],
                    ['slot' => 'hot--up hot--at1', 'aria_label' => 'Damp-proof course', 'text' => 'The damp-proof course stops ground moisture rising into your walls.'],
                ]],
            ],
            'red_structure' => [
                'nav_label' => 'SS-04.3 Red Structure', 'label' => 'Chapter 03 · Red structure', 'title' => 'Red Structure',
                'body' => 'Columns rise, beams connect them and slabs are cast, floor by floor: Ground Floor, First Floor and the Mumty above. Brick walls are raised between the columns and the roof is completed, with the bricks left bare and no plaster yet. This is your red structure.',
                'stage' => 'red_structure', 'media' => null, 'alt' => null,
                'extras' => ['svg_labels' => ['GROUND FLOOR', 'FIRST FLOOR', 'MUMTY', 'BRICK WALLS · NO PLASTER']],
            ],
            'grey_structure' => [
                'nav_label' => 'SS-04.4 Grey Structure', 'label' => 'Chapter 04 · Grey structure', 'title' => 'Grey Structure',
                'body' => 'Conduits and pipes are set into the walls, then cement plaster covers the brickwork inside and out. The bare brick shell turns grey and your building takes its final shape. You can now stand inside the rooms you saw on paper.',
                'stage' => 'grey_structure', 'media' => 'house-facade.jpg', 'alt' => 'A finished white two-storey house with a flat roof, front porch and lawn',
                'extras' => ['callouts' => [
                    ['slot' => 'callout--3', 'text' => 'Projecting slab'],
                    ['slot' => 'callout--2', 'text' => 'Balcony'],
                    ['slot' => 'callout--1', 'text' => 'Parapet'],
                ]],
            ],
            'finishing' => [
                'nav_label' => 'SS-04.5 The Finishing', 'label' => 'Chapter 05 · Handover', 'title' => 'The Finishing',
                'body' => 'Tiles, paint, doors, windows and fixtures turn a plastered grey shell into a home. The choices you make here are the ones you will live with every day.',
                'stage' => 'finishing', 'media' => 'finished-interior.jpg', 'alt' => 'Late-afternoon light falling across a freshly plastered wall',
                'extras' => ['swatches' => [
                    ['slot' => 'sw--plaster', 'label' => 'Wall finish'],
                    ['slot' => 'sw--tile', 'label' => 'Tile'],
                    ['slot' => 'sw--paint', 'label' => 'Paint'],
                    ['slot' => 'sw--timber', 'label' => 'Timber'],
                    ['slot' => 'sw--fixture', 'label' => 'Fixture'],
                ]],
            ],
        ];

        $sort = 0;
        foreach ($chapters as $key => $c) {
            $stageId = ($c['stage'] !== null && Schema::hasTable('construction_stages'))
                ? ConstructionStage::query()->where('key', $c['stage'])->value('id')
                : null;

            $this->seedPublished(JourneyChapter::class, ['key' => $key], [
                'nav_label' => ['en' => $c['nav_label']],
                'label' => ['en' => $c['label']],
                'title' => ['en' => $c['title']],
                'body' => ['en' => $c['body']],
                'media_asset_id' => $c['media'] === null ? null : $this->media($c['media']),
                'media_alt_override' => $c['alt'] === null ? null : ['en' => $c['alt']],
                'construction_stage_id' => $stageId,
                'extras' => ['en' => $c['extras']],
                'sort' => ++$sort,
            ]);
        }
    }
}
