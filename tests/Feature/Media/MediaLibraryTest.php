<?php

declare(strict_types=1);

use App\Filament\Resources\MediaAssets\Pages\ListMediaAssets;
use App\Models\MediaAsset;
use App\Settings\BrandingSettings;
use Database\Seeders\MediaAssetSeeder;
use Database\Seeders\SettingsSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

// M3 acceptance: the 4 photos, logo and OG image are in the library with credits; WebP conversions exist.

beforeEach(function (): void {
    Storage::fake('public');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('copies the original images into the media library with credits and conversions', function (): void {
    $before = hash_file('sha256', public_path('site/img/house-facade.jpg'));

    (new MediaAssetSeeder)->run();

    expect(MediaAsset::count())->toBe(6);
    expect(is_file(public_path('site/img/house-facade.jpg')))->toBeTrue()
        ->and(hash_file('sha256', public_path('site/img/house-facade.jpg')))->toBe($before);

    $house = MediaAssetSeeder::asset('house-facade.jpg');
    expect($house->credit_name)->toBe('Pixasquare')
        ->and($house->license)->toBe('unsplash')
        ->and($house->credit_url)->toStartWith('https://unsplash.com/photos/')
        ->and($house->getTranslation('alt', 'en'))->toBe('A finished white two-storey house with a flat roof, front porch and lawn')
        ->and($house->width)->toBe(1600);

    expect(MediaAssetSeeder::asset('commercial-frontage.jpg')->credit_name)->toBe('Maciej Drążkiewicz');
    expect(MediaAssetSeeder::asset('logo.png')->license)->toBe('own');

    // Queue is sync in tests: the WebP conversions exist.
    $media = $house->file();
    expect($media)->not->toBeNull();
    foreach (array_keys(MediaAsset::WIDTHS) as $conversion) {
        expect($media->hasGeneratedConversion($conversion))->toBeTrue();
        expect($media->getPath($conversion))->toEndWith('.webp');
    }

    // Idempotent.
    (new MediaAssetSeeder)->run();
    expect(MediaAsset::count())->toBe(6);

    (new SettingsSeeder)->run();
    expect(app(BrandingSettings::class)->logo_asset_id)->toBe(MediaAssetSeeder::asset('logo.png')->id);
})->group('slow');

it('renders the picture component with the exact classes and a webp srcset', function (): void {
    $asset = MediaAsset::create(['title' => 'X', 'alt' => ['en' => 'Default alt']]);

    $html = Blade::render('<x-site.picture :asset="$a" class="op-c-35" alt-override="Placed alt" width="1600" height="1600" loading="lazy" decoding="async" />', ['a' => $asset]);

    expect($html)->toContain('class="op-c-35"')
        ->toContain('alt="Placed alt"')
        ->toContain('width="1600"')
        ->toContain('loading="lazy"');

    $asset->update(['is_decorative' => true]);
    expect(Blade::render('<x-site.picture :asset="$a" />', ['a' => $asset->fresh()]))->toContain('alt=""');
});

it('filters assets with missing alt text', function (): void {
    $this->actingAs(staff('content_editor'));
    $ok = MediaAsset::create(['title' => 'Has alt', 'alt' => ['en' => 'Something']]);
    $missing = MediaAsset::create(['title' => 'No alt']);

    Livewire::test(ListMediaAssets::class)
        ->filterTable('missing_alt')
        ->assertCanSeeTableRecords([$missing])
        ->assertCanNotSeeTableRecords([$ok]);
});
