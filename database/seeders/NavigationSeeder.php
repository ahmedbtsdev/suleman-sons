<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Service;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: header (6 links + button), mega menu (5 columns), footer (5 columns), legal (A.2). */
class NavigationSeeder extends Seeder
{
    use SeedsPublishedContent;

    private int $sort = 0;

    public function run(): void
    {
        if (NavigationItem::query()->exists()) {
            return; // create-only: never overwrite edited menus
        }

        foreach ([
            ['Services', '#construction-services', ['has_mega' => true]],
            ['Journey', '#construction-journey'],
            ['Estimator', '#cost-estimator'],
            ['Projects', '#project-portfolio'],
            ['Guides', '#materials-guide'],
            ['Contact', '#project-enquiry'],
            ['Get Estimate', '#cost-estimator', ['is_button' => true]],
        ] as $row) {
            $this->item('header', null, $row[0], $row[1], $row[2] ?? []);
        }

        $this->item('mega', 'Company', 'About', '#company-introduction');
        $this->services('mega', 'Services');
        $this->item('mega', 'Plan & Estimate', 'Cost Estimator', '#cost-estimator');
        $this->item('mega', 'Plan & Estimate', 'AI Project Assistant', '#project-assistant');
        $this->item('mega', 'Projects & Process', 'Our Projects', '#project-portfolio');
        $this->item('mega', 'Projects & Process', 'Construction Process', '#construction-process');
        $this->item('mega', 'Learn & Contact', 'Materials & Guides', '#materials-guide');
        $this->item('mega', 'Learn & Contact', 'FAQs', '#faqs');
        $this->item('mega', 'Learn & Contact', 'Contact', '#project-enquiry');

        $this->services('footer', 'Services');
        $this->item('footer', 'Projects', 'Our Projects', '#project-portfolio');
        $this->item('footer', 'Projects', 'Construction Process', '#construction-process');
        $this->item('footer', 'Cost Estimator', 'Cost Estimator', '#cost-estimator');
        $this->item('footer', 'Cost Estimator', 'AI Project Assistant', '#project-assistant');
        $this->item('footer', 'Construction Guides', 'Materials & Guides', '#materials-guide');
        $this->item('footer', 'Construction Guides', 'Construction Journey', '#construction-journey');
        $this->item('footer', 'Construction Guides', 'FAQs', '#faqs');
        $this->item('footer', 'Service Areas', 'Gujranwala, Punjab', '#service-areas');
        $this->item('footer', 'Service Areas', 'Contact', '#project-enquiry');

        foreach (['privacy' => 'Privacy', 'terms' => 'Terms'] as $slug => $label) {
            $this->seedPublished(NavigationItem::class, ['menu' => 'legal', 'sort' => ++$this->sort], [
                'label' => ['en' => $label],
                'link_type' => 'page',
                'page_id' => Page::query()->where('slug', $slug)->value('id'),
                'is_active' => true,
            ]);
        }
    }

    private function services(string $menu, string $heading): void
    {
        foreach (Service::query()->ordered()->get() as $service) {
            $this->seedPublished(NavigationItem::class, ['menu' => $menu, 'sort' => ++$this->sort], [
                'group_heading' => ['en' => $heading],
                'label' => ['en' => $service->t('name', 'en')],
                'link_type' => 'service',
                'anchor' => '#construction-services',
                'service_id' => $service->id,
                'is_active' => true,
            ]);
        }
    }

    /** @param array<string, mixed> $extra */
    private function item(string $menu, ?string $heading, string $label, string $anchor, array $extra = []): void
    {
        // "Contact" opens the contact page (created by the 2026_11_26 migration) when it exists.
        $contactId = $label === 'Contact' ? Page::query()->where('slug', 'contact')->value('id') : null;
        if ($contactId !== null) {
            $extra = array_merge(['link_type' => 'page', 'page_id' => $contactId, 'anchor' => null], $extra);
        }

        $this->seedPublished(NavigationItem::class, ['menu' => $menu, 'sort' => ++$this->sort], array_merge([
            'group_heading' => $heading === null ? null : ['en' => $heading],
            'label' => ['en' => $label],
            'link_type' => 'anchor',
            'anchor' => $anchor,
            'is_active' => true,
        ], $extra));
    }
}
