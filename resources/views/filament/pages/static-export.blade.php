<x-filament-panels::page>
    @php($info = $this->info())

    <x-filament::section heading="Last export" description="A self-contained copy of the public site: open index.html from disk, or upload the folder to a static host. Forms and the estimator call the API below (CORS allow-list); when it is down they fall back to WhatsApp/email or the browser (13.5).">
        @if ($info['last'] === null)
            <p>Nothing exported yet. Use “Export static site”, or run <code>php artisan site:export</code>.</p>
        @else
            <dl style="display:grid;grid-template-columns:max-content 1fr;gap:.35rem 1rem;font-size:.875rem">
                <dt style="opacity:.7">Exported</dt><dd>{{ \Illuminate\Support\Carbon::parse($info['last']['exported_at'])->timezone(config('app.timezone'))->format('d M Y H:i') }}</dd>
                <dt style="opacity:.7">Content version</dt><dd>v{{ $info['last']['content_version'] ?? '?' }}</dd>
                <dt style="opacity:.7">Pages</dt><dd>{{ implode(', ', $info['last']['pages'] ?? []) }}</dd>
                <dt style="opacity:.7">Media files</dt><dd>{{ $info['last']['media'] ?? 0 }}</dd>
                <dt style="opacity:.7">Folder</dt><dd style="font-family:monospace">{{ $info['path'] }}</dd>
            </dl>
        @endif

        @if ($info['zip'])
            <div style="margin-top:1rem">
                <x-filament::button tag="a" :href="$info['zip']['url']" size="sm" color="gray" icon="heroicon-o-arrow-down-tray">Download ZIP ({{ $info['zip']['size'] }}, {{ $info['zip']['date'] }})</x-filament::button>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Configuration" description="Set in .env (STATIC_EXPORT_BASE_URL, STATIC_EXPORT_API_BASE, STATIC_EXPORT_HYDRATE, STATIC_EXPORT_NIGHTLY, CORS_ALLOWED_ORIGINS).">
        <dl style="display:grid;grid-template-columns:max-content 1fr;gap:.35rem 1rem;font-size:.875rem">
            <dt style="opacity:.7">Static site URL</dt><dd style="font-family:monospace">{{ $info['base_url'] }}</dd>
            <dt style="opacity:.7">API base</dt><dd style="font-family:monospace">{{ $info['api_base'] }}</dd>
            <dt style="opacity:.7">Hydrate changed copy</dt><dd>{{ $info['hydrate'] ? 'On (ss-hydrate.js)' : 'Off' }}</dd>
            <dt style="opacity:.7">Nightly copy (03:45)</dt><dd>{{ $info['nightly'] ? 'On' : 'Off' }}</dd>
        </dl>
        @foreach ($info['warnings'] as $warning)
            <p style="margin-top:.75rem;color:rgb(180 83 9)">{{ $warning }}</p>
        @endforeach
    </x-filament::section>
</x-filament-panels::page>
