@php
    /** @var array{baseline_source: string, enabled: bool, cap: string, materials: list<array<string, string|null>>, stages: list<array<string, mixed>>} $preview */
    $cell = 'padding:.35rem .6rem;border-bottom:1px solid rgba(127,127,127,.2);text-align:left';
    $num = $cell . ';text-align:right;font-variant-numeric:tabular-nums';
@endphp
<div data-material-index-preview style="display:grid;gap:1rem;font-size:.875rem">
    <p style="margin:0">
        @if ($preview['baseline_source'] === 'snapshot')
            Baseline: the snapshot taken when this version was activated.
        @else
            No snapshot yet: the baseline below is today's prices, which activation would store (so k starts at 1.0000).
        @endif
        Indexing is <strong data-indexing-state>{{ $preview['enabled'] ? 'ON' : 'OFF' }}</strong> for this version; cap ±{{ $preview['cap'] }}.
    </p>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th style="{{ $cell }}">Material</th>
                    <th style="{{ $num }}">Baseline (PKR)</th>
                    <th style="{{ $num }}">Today (PKR)</th>
                    <th style="{{ $num }}">Change</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($preview['materials'] as $m)
                    <tr data-material="{{ $m['key'] }}">
                        <td style="{{ $cell }}">{{ $m['name'] }}</td>
                        <td style="{{ $num }}">{{ $m['baseline'] ?? '–' }}</td>
                        <td style="{{ $num }}">{{ $m['current'] ?? '–' }}</td>
                        <td style="{{ $num }}">{{ $m['change'] ?? '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th style="{{ $cell }}">Stage</th>
                    <th style="{{ $num }}">Σ weights</th>
                    <th style="{{ $num }}">k today</th>
                    <th style="{{ $cell }}">Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($preview['stages'] as $s)
                    <tr data-stage="{{ $s['key'] }}" data-k="{{ $s['k'] ?? '1' }}">
                        <td style="{{ $cell }}">{{ $s['name'] }}</td>
                        <td style="{{ $num }}{{ $s['over'] ? ';color:#dc2626;font-weight:600' : '' }}">{{ $s['sum'] }}</td>
                        <td style="{{ $num }}">{{ $s['k'] ?? '1 (no weights)' }}</td>
                        <td style="{{ $cell }}">
                            @if ($s['over']) <span style="color:#dc2626">Weights add up to more than 1.</span> @endif
                            @if ($s['clamped']) Clamped to the cap. @endif
                            @foreach ($s['warnings'] as $w) {{ $w }} @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
