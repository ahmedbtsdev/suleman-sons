<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ConstructionStage;
use App\Models\ProcessStep;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/** 16.3 step 8: the thirteen process steps (A.9). */
class ProcessStepSeeder extends Seeder
{
    use SeedsPublishedContent;

    public const STEPS = [
        ['Consultation', 'We listen to what you want to build and why.', null],
        ['Site Understanding', 'We visit your plot and understand its size, access and surroundings.', null],
        ['Planning', 'Rooms, floors and requirements are worked out together.', null],
        ['Design & Drawings', 'Your plan becomes architectural and structural drawings.', null],
        ['Estimation', 'We prepare an estimate based on your drawings and choices.', null],
        ['Approval', 'You review everything and approve before work begins.', null],
        ['Site Preparation', 'The plot is cleared, levelled and set out from the drawings.', null],
        ['Foundation', 'Excavation, footings and the plinth beam are built.', 'foundation'],
        ['Red Structure', 'Columns, beams, slabs, brick walls and roof rise, bricks left bare.', 'red_structure'],
        ['Grey Structure', 'Conduits and pipes go in, then cement plaster covers the brickwork.', 'grey_structure'],
        ['Electrical & Plumbing', 'Wiring and pipework are laid in before finishing.', null],
        ['Finishing', 'Flooring, paint, doors, windows and fixtures.', 'finishing'],
        ['Inspection & Handover', 'We check the work with you and hand over your building.', null],
    ];

    public function run(): void
    {
        foreach (self::STEPS as $i => [$name, $text, $stage]) {
            $number = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $stageId = ($stage !== null && Schema::hasTable('construction_stages'))
                ? ConstructionStage::query()->where('key', $stage)->value('id')
                : null;

            $this->seedPublished(ProcessStep::class, ['number_label' => $number], [
                'name' => ['en' => $name],
                'text' => ['en' => $text],
                'construction_stage_id' => $stageId,
                'sort' => $i + 1,
            ]);
        }
    }
}
