<x-filament-panels::page>
    @php($rows = $this->rows())
    @php($missingAlt = $this->missingAltCount())

    <x-filament::section heading="Images missing alt: {{ $missingAlt }}" description="Every photo needs alt text unless it is marked decorative (10.8).">
        @if ($missingAlt > 0)
            <x-filament::button tag="a" :href="\App\Filament\Resources\MediaAssets\MediaAssetResource::getUrl('index', ['filters' => ['missing_alt' => ['isActive' => true]]])" size="sm" color="warning" icon="heroicon-o-photo">Open the media library (missing alt)</x-filament::button>
        @else
            <p>Every image has alt text or is marked decorative.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Public URLs" description="Lowest score first. Scores are stored by the last audit; use “Re-audit all” after content changes.">
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                <thead>
                    <tr style="text-align:left;border-bottom:1px solid rgba(127,127,127,.3)">
                        <th style="padding:.5rem">Score</th>
                        <th style="padding:.5rem">Page</th>
                        <th style="padding:.5rem">Indexable</th>
                        <th style="padding:.5rem">Issues</th>
                        <th style="padding:.5rem">Last audited</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php($color = $row['score'] === null ? '#6b7280' : ($row['score'] >= 80 ? '#15803d' : ($row['score'] >= 50 ? '#b45309' : '#b91c1c')))
                        <tr style="border-bottom:1px solid rgba(127,127,127,.15);vertical-align:top">
                            <td style="padding:.5rem">
                                <span style="display:inline-flex;align-items:center;justify-content:center;width:2.6rem;height:2.6rem;border-radius:9999px;border:3px solid {{ $color }};font-weight:600;color:{{ $color }}">{{ $row['score'] ?? '–' }}</span>
                            </td>
                            <td style="padding:.5rem">
                                <strong>{{ $row['title'] }}</strong><br>
                                <span style="opacity:.7">{{ $row['type'] }} · <a href="{{ $row['url'] }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $row['url'] }}</a></span>
                            </td>
                            <td style="padding:.5rem">{{ $row['indexable'] ? 'Yes' : 'No (noindex)' }}</td>
                            <td style="padding:.5rem">
                                {{ count($row['issues']) }}
                                @if ($row['issues'] !== [])
                                    <ul style="margin:.25rem 0 0;padding-left:1rem;list-style:disc">
                                        @foreach ($row['issues'] as $issue)
                                            <li><span style="text-transform:uppercase;font-size:.7rem;opacity:.7">{{ $issue['severity'] ?? '' }}</span> {{ $issue['message'] ?? '' }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td style="padding:.5rem">{{ $row['audited_at'] ? \Illuminate\Support\Carbon::parse($row['audited_at'])->diffForHumans() : 'Never' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
