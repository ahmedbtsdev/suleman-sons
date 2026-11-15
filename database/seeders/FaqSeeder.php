<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Faq;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: the eight home FAQs (A.13), two columns. Answers are sanitized HTML (links kept). */
class FaqSeeder extends Seeder
{
    use SeedsPublishedContent;

    public const FAQS = [
        ['Q01', 1, 'Why does marla size vary?', '<p>Different housing societies and records use different standards for one marla, commonly 225 or 272.25 square feet. That is why our <a href="#cost-estimator">cost estimator</a> asks you to choose your society\'s standard or enter your plot\'s real length and width.</p>'],
        ['Q02', 1, 'What is red structure, and what is grey structure?', '<p>Red structure comes first: excavation, foundation, columns, beams, slabs, brick walls and the roof, with the bricks left bare and no plaster. Grey structure follows it: conduits and pipes are set into the walls and cement plaster covers the brickwork, leaving the building\'s grey shell. Flooring, paint, fixtures and other finishing come after that.</p>'],
        ['Q03', 1, 'Red structure, grey structure or complete construction - what is the difference?', '<p>With red structure we raise the frame and the brick shell. With grey structure we also plaster it, and you arrange the finishing yourself. With complete construction we take the project from planning through red structure, grey structure and finishing to handover.</p>'],
        ['Q04', 1, 'How accurate is the online estimate?', '<p>It calculates your plot and covered area from what you enter and shows the scope of work. Any cost estimate is preliminary and subject to site inspection, drawings, material specifications and final scope, so our team confirms it after understanding your project.</p>'],
        ['Q05', 2, 'Do I need architectural drawings before starting?', '<p>Drawings are needed before construction begins. If you do not have them yet, tell us in the <a href="#project-enquiry">enquiry form</a> - planning and drawings can be the first step of your project.</p>'],
        ['Q06', 2, 'Can you add a floor to my existing house?', '<p>Additional floors are part of our renovation work. The existing structure has to be checked first, so we look at your building before advising what is possible.</p>'],
        ['Q07', 2, 'Do you take commercial projects?', '<p>Yes. We build offices, shops, commercial buildings and business spaces, from planning to finishing.</p>'],
        ['Q08', 2, 'What happens after I submit an enquiry?', '<p>Our team reviews your details and contacts you to arrange a consultation about your plot, your plans and the next steps.</p>'],
    ];

    public function run(): void
    {
        foreach (self::FAQS as $i => [$number, $column, $question, $answer]) {
            $this->seedPublished(Faq::class, ['number_label' => $number], [
                'question' => ['en' => $question],
                'answer' => ['en' => $answer],
                'group' => 'home',
                'column' => $column,
                'show_on_home' => true,
                'sort' => $i + 1,
            ]);
        }
    }
}
