<?php

declare(strict_types=1);

use App\Models\Lead;
use App\Models\Page;
use App\Services\Seo\SitemapBuilder;
use Database\Seeders\LeadsEstimatorPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Contact page (/contact, template "contact") with the short quotation request form.

beforeEach(function (): void {
    Notification::fake();
    seedSite();
});

function contactQuote(array $overrides = []): array
{
    return array_merge([
        'name' => 'Bilal Ahmed',
        'phone' => '0301 7654321',
        'location' => 'Master City, Gujranwala',
        'projectType' => 'New House',
        'details' => '10 marla, double storey.',
        'source' => 'contact_page',
        'form_elapsed_ms' => '30000',
        'company_website' => '',
    ], $overrides);
}

it('serves the published contact page with the address, map and the short quotation form', function (): void {
    $page = Page::query()->where('slug', 'contact')->firstOrFail();
    expect($page->template)->toBe('contact')->and($page->isLive())->toBeTrue();

    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)
        ->toContain('Contact Us &amp; Request a Quotation')
        ->toContain('"@type":"ContactPage"')
        ->toContain('Master City')
        ->toContain('https://www.google.com/maps?q=Master%20City%2C%20Gujranwala%2C%20Punjab%2C%20Pakistan&amp;output=embed')
        // Second office (owner request 2026-12-08): tab + lazily loaded map.
        ->toContain('Royal Palm City')
        ->toContain('data-src="https://www.google.com/maps?q=Royal%20Palm%20City%2C%20Gujranwala%2C%20Punjab%2C%20Pakistan&amp;output=embed"')
        ->toContain('id="enq-form" data-source="contact_page"')
        ->toContain('name="projectType"')
        ->toContain('name="drawing"')
        ->not->toContain('name="plotSize"')
        ->not->toContain('name="budget"');
});

it('links Contact in the menus to the page and points home anchors back to the home page', function (): void {
    $home = $this->get('/')->assertOk()->getContent();
    expect($home)->toContain('href="'.url('/contact').'"')
        ->and($home)->toContain('href="#cost-estimator"');

    $contact = $this->get('/contact')->getContent();
    expect($contact)->toContain('href="'.url('/').'/#cost-estimator"')
        ->and($contact)->not->toContain('href="#construction-services"');
});

it('lists the contact page in the sitemap', function (): void {
    expect(app(SitemapBuilder::class)->build()->render())->toContain(url('/contact'));
});

it('creates a contact-page lead without a plot size, with the drawing attached', function (): void {
    seedRoles();
    (new LeadsEstimatorPermissionsSeeder)->run();
    staff('sales', ['accepts_leads' => true]);
    Storage::fake(config('ss.leads.private_disk'));

    $this->post('/api/v1/enquiries', contactQuote(['drawing' => UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF")]))
        ->assertStatus(201)->assertJsonPath('ok', true);

    $lead = Lead::query()->latest('id')->firstOrFail();
    expect($lead->source->value)->toBe('contact_page')
        ->and($lead->plot_size_text)->toBeNull()
        ->and($lead->getMedia(Lead::DRAWINGS))->toHaveCount(1);
});

it('validates the short form with the site messages', function (): void {
    $this->postJson('/api/v1/enquiries', contactQuote(['name' => '', 'phone' => '123', 'projectType' => '']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'phone', 'projectType'])
        ->assertJsonMissingValidationErrors(['plotSize']);
});

it('still requires the plot size on the home enquiry form', function (): void {
    $this->postJson('/api/v1/enquiries', contactQuote(['source' => 'enquiry_form']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['plotSize']);
});
