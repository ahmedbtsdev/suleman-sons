<?php

declare(strict_types=1);

use App\Cms\SectionTypes\TeamSection;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\TeamMember;
use App\Services\Content\ContentVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Home "Our team" section (after How we work) with the leadership team provided by the owner on
 * 2026-11-27. Idempotent and create-only: existing members, photos or a section edited in the CMS are kept.
 * Photos: database/seeders/media/team/*.webp (cropped 4:5, 800x1000).
 */
return new class extends Migration
{
    private const TEAM = [
        [
            'file' => 'munir-suleman.webp',
            'name' => 'Munir Suleman',
            'role' => 'Chief Executive Officer',
            'years' => 18,
            'bio' => "Munir Suleman leads Suleman Sons with 18 years of experience in residential and commercial construction. His focus is simple: strong structural work, honest cost planning and clear communication with every client.\n\nUnder his leadership each project starts by understanding the family or business behind it, followed by an estimate explained stage by stage and a clear plan from foundation to finishing. He keeps a close watch on quality and timelines, so clients always know where their project stands and what comes next.",
        ],
        [
            'file' => 'mushtaq-suleman.webp',
            'name' => 'Mushtaq Suleman',
            'role' => 'Managing Director',
            'years' => 20,
            'bio' => 'With 20 years in construction, Mushtaq Suleman oversees operations and site execution: planning the work, coordinating teams and suppliers, and keeping every project on schedule and to standard.',
        ],
        [
            'file' => 'qadeer-suleman.webp',
            'name' => 'Qadeer Suleman',
            'role' => 'Chief Manager',
            'years' => 15,
            'bio' => 'Qadeer Suleman brings 15 years of experience managing sites, materials and client communication, making sure each stage is delivered as agreed and every question gets a clear answer.',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('team_members', 'experience_years')) {
            Schema::table('team_members', function (Blueprint $table): void {
                $table->unsignedTinyInteger('experience_years')->nullable()->after('bio');
            });
        }

        foreach (self::TEAM as $i => $row) {
            if (TeamMember::withTrashed()->where('name', $row['name'])->exists()) {
                continue;
            }

            $member = new TeamMember;
            $member->fill([
                'name' => $row['name'],
                'role_title' => ['en' => $row['role']],
                'bio' => ['en' => $row['bio']],
                'experience_years' => $row['years'],
                'photo_media_asset_id' => $this->photo($row['file'], $row['name'].', '.$row['role'].', Suleman Sons')?->id,
                'show_on_site' => true,
                'sort' => $i + 1,
            ]);
            $member->save();
            $member->publish(null, 'published', 'Team provided by the owner');
        }

        $this->addHomeSection();
        ContentVersion::bump();
    }

    public function down(): void
    {
        // Content stays (create-only). Hide the section or the members in the admin instead.
    }

    private function photo(string $file, string $alt): ?MediaAsset
    {
        $path = database_path('seeders/media/team/'.$file);
        if (! is_file($path)) {
            return null;
        }

        $title = 'Team: '.pathinfo($file, PATHINFO_FILENAME);
        $asset = MediaAsset::withTrashed()->firstOrNew(['title' => $title]);
        if (! $asset->exists) {
            $size = getimagesize($path) ?: [null, null];
            $asset->fill(['folder' => 'site', 'license' => 'own', 'width' => $size[0], 'height' => $size[1], 'is_decorative' => false]);
            $asset->setTranslation('alt', 'en', $alt);
            $asset->save();
        }

        if ($asset->file() === null) {
            $asset->addMedia($path)->preservingOriginal()->usingFileName($file)->toMediaCollection(MediaAsset::COLLECTION);
        }

        return $asset;
    }

    /** Inserts the section right after "why-choose" on an existing home page (fresh installs get it from PageSeeder). */
    private function addHomeSection(): void
    {
        $home = Page::query()->where('slug', 'home')->first();
        if ($home === null || PageSection::query()->where('page_id', $home->id)->where('key', 'our-team')->exists()) {
            return;
        }

        $after = (int) (PageSection::query()->where('page_id', $home->id)->where('key', 'why-choose')->value('sort') ?? 3);
        PageSection::query()->where('page_id', $home->id)->where('sort', '>', $after)->increment('sort');

        $section = new PageSection;
        $section->fill([
            'page_id' => $home->id,
            'key' => 'our-team',
            'type' => TeamSection::key(),
            'anchor_id' => 'our-team',
            'sheet_label' => ['en' => 'SS-02 · Our team'],
            'content' => ['en' => TeamSection::defaults()],
            'is_visible' => true,
            'sort' => $after + 1,
            'nav_ground' => 'white',
        ]);
        $section->save();
        $section->publish(null, 'published', 'Our team section added');
    }
};
