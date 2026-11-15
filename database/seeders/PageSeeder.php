<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\SectionTypeRegistry;
use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/**
 * 16.3 step 5: home + its 15 sections with the exact copy (SectionType::defaults(), from the HTML);
 * privacy and terms as drafts with PLACEHOLDER bodies.
 */
class PageSeeder extends Seeder
{
    use SeedsPublishedContent;

    public function run(): void
    {
        /** @var Page $home */
        $home = $this->seedPublished(Page::class, ['slug' => 'home'], [
            'title' => ['en' => 'Home'],
            'template' => 'home',
            'is_system' => true,
            'sort' => 0,
        ]);

        foreach (SectionTypeRegistry::HOME as $i => [$key, $type, $sheet, $ground]) {
            $class = SectionTypeRegistry::get($type);

            $this->seedPublished(PageSection::class, ['page_id' => $home->id, 'key' => $key], [
                'type' => $type,
                'anchor_id' => $key,
                'sheet_label' => $sheet === null ? null : ['en' => $sheet],
                'content' => ['en' => $this->resolveMedia($class::defaults())],
                'is_visible' => true,
                'sort' => $i + 1,
                'nav_ground' => $ground,
            ]);
        }

        foreach (['privacy' => 'Privacy', 'terms' => 'Terms'] as $slug => $title) {
            $this->seedPublished(Page::class, ['slug' => $slug], [
                'title' => ['en' => $title],
                'template' => 'legal',
                'body' => ['en' => '<p>PLACEHOLDER: client to provide legal text</p>'],
                'is_system' => true,
                'sort' => $slug === 'privacy' ? 1 : 2,
            ], publish: false);
        }
    }
}
