<?php

declare(strict_types=1);

use App\Filament\Resources\ProcessSteps\Pages\EditProcessStep;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models;
use Livewire\Livewire;

// M4 smoke test: every content resource's edit page renders with the seeded records.

beforeEach(function (): void {
    seedSite();
});

it('renders the edit page of every content resource', function (): void {
    $this->actingAs(staff('super_admin'));

    $records = [
        'pages' => Models\Page::query()->where('slug', 'home')->first(),
        'page-sections' => Models\PageSection::query()->where('key', 'project-enquiry')->first(),
        'services' => Models\Service::query()->where('slug', 'red-structure')->first(),
        'journey-chapters' => Models\JourneyChapter::query()->where('key', 'vision')->first(),
        'process-steps' => Models\ProcessStep::query()->first(),
        'project-categories' => Models\ProjectCategory::query()->first(),
        'projects' => Models\Project::query()->first(),
        'material-guides' => Models\MaterialGuide::query()->where('slug', 'cement-concrete')->first(),
        'faqs' => Models\Faq::query()->first(),
        'commitments' => Models\Commitment::query()->first(),
        'service-areas' => Models\ServiceArea::query()->first(),
        'assistant-questions' => Models\AssistantQuestion::query()->where('key', 'finish')->first(),
        'navigation-items' => Models\NavigationItem::query()->first(),
        'media-assets' => Models\MediaAsset::query()->first(),
    ];

    if (class_exists(Models\ConstructionStage::class) && Models\ConstructionStage::query()->exists()) {
        $records['construction-stages'] = Models\ConstructionStage::query()->first();
    }

    foreach ($records as $slug => $record) {
        expect($record)->not->toBeNull();
        $this->get("/admin/{$slug}/{$record->getKey()}/edit")->assertOk();
    }

    // Translatable attributes are filled as the current-locale value, never the {locale: value} map.
    Livewire::test(EditService::class, ['record' => $records['services']->getRouteKey()])
        ->assertFormSet(['name' => 'Red Structure'])
        ->assertFormSet(function (array $state): array {
            expect(array_column(array_values($state['scope_items']), 'item'))->toBe(['Excavation', 'Foundation', 'Columns', 'Beams', 'Slabs', 'Brickwork', 'Masonry', 'Roofing']);

            return [];
        });
    Livewire::test(EditProcessStep::class, ['record' => $records['process-steps']->getRouteKey()])
        ->assertFormSet(['name' => 'Consultation']);

    foreach (['page-sections' => 'hero', 'material-guides' => 'red-grey-or-complete-construction', 'journey-chapters' => 'foundation'] as $slug => $key) {
        $record = $slug === 'material-guides'
            ? Models\MaterialGuide::query()->where('slug', $key)->first()
            : ($slug === 'page-sections' ? Models\PageSection::query()->where('key', $key)->first() : Models\JourneyChapter::query()->where('key', $key)->first());
        $this->get("/admin/{$slug}/{$record->getKey()}/edit")->assertOk();
    }
});
