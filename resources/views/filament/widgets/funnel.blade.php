<x-filament-widgets::widget>
    <x-filament::section
        :heading="'Lead funnel · ' . $periodLabel"
        description="Leads created in the period that reached each stage or a later one (spam and merged leads excluded)."
    >
        @php($max = max(1, $stages[0]['count'] ?? 0))
        <ol style="display:grid;gap:.55rem;margin:0;padding:0;list-style:none" data-funnel>
            @foreach ($stages as $stage)
                <li style="display:grid;grid-template-columns:7.5rem 1fr 6.5rem;gap:.75rem;align-items:center" data-stage="{{ $stage['status'] }}" data-count="{{ $stage['count'] }}">
                    <span style="font-weight:600;font-size:.875rem">{{ $stage['label'] }}</span>
                    <span aria-hidden="true" style="display:block;height:1.1rem;border-radius:.375rem;background:rgba(127,127,127,.15);overflow:hidden">
                        <span style="display:block;height:100%;width:{{ round($stage['count'] * 100 / $max, 1) }}%;background:var(--primary-600,#0E3B2E);border-radius:.375rem"></span>
                    </span>
                    <span style="font-variant-numeric:tabular-nums;font-size:.875rem;text-align:right">
                        {{ number_format($stage['count']) }}
                        <span style="opacity:.65">{{ $stage['pct'] === null ? '' : '(' . $stage['pct'] . '%)' }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </x-filament::section>
</x-filament-widgets::widget>
