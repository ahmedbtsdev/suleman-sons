<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageSection;
use App\Services\Content\ContentVersion;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner request 2026-12-08: remove the photo that appears in the hero after the 3D build animation.
 * Clears the home hero section's hero_image (live content and any pending draft). The media file stays in
 * the library (it is still used by Journey chapter 04); a photo can be set again in the admin at any time.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = Page::query()->where('slug', 'home')->first();
        $section = $home === null ? null : PageSection::query()->where('page_id', $home->id)->where('key', 'hero')->first();
        if ($section === null) {
            return;
        }

        $changed = false;
        $all = (array) ($section->content ?? []); // {locale: {...}} (LocalizedContent cast)
        foreach ($all as $locale => $content) {
            if (is_array($content) && ($content['hero_image'] ?? null) !== null) {
                $all[$locale]['hero_image'] = null;
                $changed = true;
            }
        }
        if ($changed) {
            $section->content = $all;
        }

        // A pending draft would bring the photo back on its next publish: clear it there too.
        $pending = $section->pending_changes;
        if (is_array($pending) && isset($pending['attributes']['content']) && is_array($pending['attributes']['content'])) {
            foreach ($pending['attributes']['content'] as $locale => $content) {
                if (is_array($content) && array_key_exists('hero_image', $content)) {
                    $pending['attributes']['content'][$locale]['hero_image'] = null;
                }
            }
            $section->pending_changes = $pending;
            $changed = true;
        }

        if ($changed) {
            $section->save();
        }

        ContentVersion::bump();
    }

    public function down(): void
    {
        // Set the hero image again in the admin (Pages → Home → Hero) if wanted.
    }
};
