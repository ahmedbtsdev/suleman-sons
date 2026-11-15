@props([
    'asset' => null,
    'altOverride' => null,
    'sizes' => null,
    'priority' => false,
    'conversion' => '',
    'decorative' => false,
])
@php
    /** @var \App\Models\MediaAsset|null $asset */
    // BACKEND-PLAN 6.4 picture component. Deviation (BUILD-NOTES-A): renders a single <img>
    // (WebP srcset + original src fallback) instead of a <picture> wrapper, because several
    // source CSS rules target the image as a direct child; the DOM must stay identical.
    $src = $asset?->url($conversion) ?? '';
    $srcset = ($asset !== null && $sizes !== null) ? $asset->webpSrcset() : '';
    $alt = $decorative ? '' : ($asset?->altText($altOverride) ?? (string) $altOverride);
    $extra = [];
    if ($srcset !== '') {
        $extra['srcset'] = $srcset;
        $extra['sizes'] = $sizes;
    }
    if ($priority) {
        $extra['fetchpriority'] = 'high';
    }
    if ($asset !== null && ($asset->focal_x !== 50 || $asset->focal_y !== 50)) {
        $extra['style'] = 'object-position: '.$asset->focal_x.'% '.$asset->focal_y.'%';
    }
@endphp
<img {{ $attributes->merge(['src' => $src]) }} alt="{{ $alt }}"@foreach ($extra as $k => $v) {{ $k }}="{{ $v }}"@endforeach>
