<?php

declare(strict_types=1);

use App\Models\NavigationItem;
use App\Models\Page;
use App\Services\Content\ContentVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Contact page (/contact, template "contact") with the quotation request form.
 * Data migration so it reaches existing installs too; idempotent and create-only:
 * - the published page with its SEO meta, unless a "contact" page already exists;
 * - the office address (Master City, Gujranwala) only while the address is still empty;
 * - menu links still pointing at "#project-enquiry" with the label "Contact" now open the page.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::withTrashed()->where('slug', 'contact')->first();

        if ($page === null) {
            $page = new Page;
            $page->fill([
                'slug' => 'contact',
                'title' => ['en' => 'Contact'],
                'template' => 'contact',
                'body' => ['en' => '<p>Planning a new house, a grey structure or a renovation in Gujranwala? Call us, send a WhatsApp message, visit our office in Master City or request a quotation below. Our team will review your details and get back to you.</p>'],
                'is_system' => true,
                'sort' => 3,
            ]);
            $page->save();
            $page->seoMeta()->create([
                'locale' => 'en',
                'meta_title' => 'Contact Us & Request a Quotation',
                'meta_description' => 'Contact Suleman Sons Contractors & Builders in Master City, Gujranwala. Call, WhatsApp or request a construction quotation for your house or commercial project.',
                'schema_type' => 'ContactPage',
                'sitemap_priority' => 0.8,
            ]);
            $page->publish(null, 'published', 'Contact page added');
        }

        $this->fillIfEmpty('address_lines', '[]', ['Master City', 'Gujranwala, Punjab']);
        $query = rawurlencode('Master City, Gujranwala, Pakistan');
        $this->fillIfEmpty('map_embed_url', 'null', 'https://www.google.com/maps?q='.$query.'&output=embed');
        $this->fillIfEmpty('google_maps_url', 'null', 'https://www.google.com/maps/search/?api=1&query='.$query);

        NavigationItem::query()->where('link_type', 'anchor')->where('anchor', '#project-enquiry')->get()
            ->filter(fn (NavigationItem $item): bool => $item->getTranslation('label', 'en', false) === 'Contact')
            ->each(fn (NavigationItem $item) => NavigationItem::query()->whereKey($item->getKey())
                ->update(['link_type' => 'page', 'page_id' => $page->getKey(), 'anchor' => null]));

        ContentVersion::bump();
    }

    public function down(): void
    {
        // Content stays: removing a live page would break links. Unpublish it in the admin instead.
    }

    /** Writes a General setting only while it still holds its empty seeded value. */
    private function fillIfEmpty(string $name, string $emptyPayload, mixed $value): void
    {
        DB::table('settings')->where('group', 'general')->where('name', $name)->where('payload', $emptyPayload)
            ->update(['payload' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }
};
