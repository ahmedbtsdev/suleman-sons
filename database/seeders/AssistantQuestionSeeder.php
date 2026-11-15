<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AssistantQuestion;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: the ten assistant questions, exactly from the JS `Q` array (A.7). */
class AssistantQuestionSeeder extends Seeder
{
    use SeedsPublishedContent;

    /** key => [label, en, ru, chips, optional, mode] */
    public const QUESTIONS = [
        'type' => ['Project type', 'What kind of project is it?', 'Aap ka project kis qisam ka hai?',
            ['New house', 'Red structure', 'Grey structure', 'Complete construction', 'Commercial building', 'Renovation', 'Additional floor'], false, 'chips_text'],
        'plot' => ['Plot size', 'What is your plot size? You can give marla, kanal or length × width in feet.', 'Aap ka plot kitna bara hai? Marla, kanal ya length × width feet mein bata dein.',
            ['3 Marla', '5 Marla', '7 Marla', '10 Marla', '1 Kanal', "I'll type dimensions"], false, 'dimensions'],
        'floors' => ['Floors', 'How many floors are you planning?', 'Kitni manzilein banana chahte hain?',
            ['Ground only', 'Ground + First', 'Ground + First + Mumty', 'More than two'], false, 'chips_text'],
        'scope' => ['Construction type', 'Red structure, grey structure, or complete construction?', 'Sirf red structure, grey structure ya complete construction?',
            ['Red structure', 'Grey structure', 'Complete construction', 'Not sure yet'], false, 'chips_text'],
        'finish' => ['Finishing', 'What level of finishing do you have in mind?', 'Finishing kis level ki chahiye?',
            ['Economy', 'Standard', 'Premium', 'Luxury', 'Not decided'], true, 'chips_text'],
        'city' => ['City and area', 'Which city and area is the plot in?', 'Plot kis sheher aur ilaqay mein hai?',
            ['Gujranwala', 'Elsewhere in Punjab'], false, 'chips_text'],
        'start' => ['Start', 'When would you like to start?', 'Kaam kab shuru karna chahte hain?',
            ['As soon as possible', 'Within a few months', 'Later this year', 'Just planning'], false, 'chips_text'],
        'drawings' => ['Drawings', 'Do you already have architectural drawings?', 'Kya aap ke paas naqsha / drawings maujood hain?',
            ['Yes', 'In progress', 'No, need help'], false, 'chips_text'],
        'budget' => ['Budget range', 'Do you have a budget range in mind?', 'Kya aap ne koi budget range socha hai?',
            ['Prefer to discuss'], true, 'chips_text'],
        'extras' => ['Anything else', 'Anything else we should know - boundary wall, gate, basement, special rooms?', 'Kuch aur batana chahenge - boundary wall, gate, basement ya koi khaas kamra?',
            [], true, 'chips_text'],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::QUESTIONS as $key => [$label, $en, $ru, $chips, $optional, $mode]) {
            $this->seedPublished(AssistantQuestion::class, ['key' => $key], [
                'label' => $label,
                'question_en' => $en,
                'question_ru' => $ru,
                'chips' => array_map(fn (string $c): array => ['en' => $c], $chips),
                'is_optional' => $optional,
                // The JS skips "finish" when scope or type is Red/Grey structure.
                'skip_rule' => $key === 'finish' ? [
                    'skip_if_answer_in' => ['key' => 'scope', 'values' => ['Red structure', 'Grey structure']],
                    'or_skip_if_answer_in' => ['key' => 'type', 'values' => ['Red structure', 'Grey structure']],
                ] : null,
                'input_mode' => $mode,
                'is_active' => true,
                'sort' => ++$sort,
            ]);
        }
    }
}
