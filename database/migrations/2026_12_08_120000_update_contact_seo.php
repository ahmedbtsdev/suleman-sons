<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Content\ContentVersion;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner request 2026-12-08: the contact page meta description names both offices (Master City and
 * Royal Palm City, Gujranwala) and the 24/7 support. Idempotent: the text changes only while it is still
 * the original one from 2026_11_26_100000_add_contact_page (an editor's own text is kept).
 */
return new class extends Migration
{
    private const OLD = 'Contact Suleman Sons Contractors & Builders in Master City, Gujranwala. Call, WhatsApp or request a construction quotation for your house or commercial project.';

    private const NEW = 'Suleman Sons Contractors & Builders: offices in Master City & Royal Palm City, Gujranwala. 24/7 support by call or WhatsApp. Request a quotation.';

    public function up(): void
    {
        $page = Page::query()->where('slug', 'contact')->first();
        $page?->seoMeta()->where('meta_description', self::OLD)->update(['meta_description' => self::NEW]);

        ContentVersion::bump();
    }

    public function down(): void
    {
        // Content stays: edit the description in the admin instead.
    }
};
