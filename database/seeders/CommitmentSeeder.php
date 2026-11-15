<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Commitment;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: the four company commitments (A.12). Signed "Suleman Sons", not customer words. */
class CommitmentSeeder extends Seeder
{
    use SeedsPublishedContent;

    public const ITEMS = [
        ['Clear communication', 'You always know who to speak to, what stage your building is at and what is happening next on site.'],
        ['Coordination and project updates', 'We coordinate the work and keep you updated, including when you are overseas, so you can make decisions without guessing what is happening on site.'],
        ['Honest cost planning', 'Estimates are explained, not guessed. We show you what each stage includes, so you can see where red structure ends, where grey structure ends and where complete construction begins.'],
        ['Guided material selection', 'We walk you through cement, steel, bricks, tiles and fittings so you choose with understanding, not pressure.'],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $i => [$title, $quote]) {
            $this->seedPublished(Commitment::class, ['sort' => $i + 1], [
                'title' => ['en' => $title],
                'quote' => ['en' => $quote],
                'signature' => ['en' => 'Suleman Sons · '.$title],
                'is_active' => true,
            ]);
        }
    }
}
