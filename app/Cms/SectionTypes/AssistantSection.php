<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-06 AI Project Assistant (A.7). Scripted, never an LLM; questions come from assistant_questions. */
class AssistantSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'assistant';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'lede_mobile' => 'text',
            'features' => 'list',
            'honesty_note' => 'textarea',
            'chat_title' => 'text',
            'greeting_en' => 'text',
            'greeting_ru' => 'text',
            'closing_en' => 'text',
            'closing_ru' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Not sure where to start? Just answer a few questions.',
            'lede' => 'Our project assistant asks one simple question at a time, in English or Roman Urdu, and remembers what you have told it. At the end you get a clear project summary you can edit and send to us.',
            'lede_mobile' => 'One question at a time, in English or Roman Urdu.',
            'features' => [
                'One question at a time',
                'Tap an answer or type your own',
                'Switch between English and Roman Urdu',
                'Go back and change any answer',
                'Edit your summary before you send it',
            ],
            'honesty_note' => 'The assistant helps you prepare your enquiry. It does not quote prices, promise timelines or confirm technical feasibility - our team does that after understanding your project.',
            'chat_title' => 'Suleman Sons · Project Assistant',
            'greeting_en' => "Assalam-o-Alaikum! Let's understand your construction project.",
            'greeting_ru' => 'Assalam-o-Alaikum! Aaiye aap ke construction project ko samajhte hain.',
            'closing_en' => 'Thank you. Here is your project summary. You can edit anything before sending it.',
            'closing_ru' => 'Shukriya. Yeh aap ke project ka khulasa hai. Bhejne se pehle aap kuch bhi badal sakte hain.',
        ];
    }
}
