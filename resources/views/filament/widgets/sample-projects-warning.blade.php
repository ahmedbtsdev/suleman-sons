<x-filament-widgets::widget>
    <div role="alert" style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;padding:1rem 1.25rem;border-radius:.75rem;border:1px solid #f59e0b;background:rgba(245,158,11,.12)">
        <div>
            <strong>{{ $total }} sample project(s) remain</strong> ({{ $live }} published).
            They use stock photos, not real Suleman Sons work: they show a SAMPLE label and are kept out of search engines.
            Replace them with real projects before launch.
        </div>
        <x-filament::button tag="a" :href="$url" size="sm" color="warning">Open projects</x-filament::button>
    </div>
</x-filament-widgets::widget>
