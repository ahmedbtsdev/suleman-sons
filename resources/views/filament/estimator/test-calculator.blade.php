@php
    $fmt = fn ($v) => $v === null ? '–' : number_format((int) $v);
    $cell = 'padding:4px 8px;border-bottom:1px solid rgba(127,127,127,.2);text-align:left;vertical-align:top';
    $num = $cell.';text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap';
    // Numbers in the breakdown: thousands separators, decimals kept (e.g. 1,000 / 0.85).
    $n = function ($v) {
        if ($v === null || $v === '') {
            return '–';
        }
        if (! is_numeric($v)) {
            return $v;
        }
        $s = (string) $v;
        $dec = str_contains($s, '.') ? strlen(rtrim(substr($s, strpos($s, '.') + 1), '0')) : 0;

        return number_format((float) $v, $dec);
    };
    // Plain-English labels for the area symbols of BACKEND-PLAN 7.5 (the symbol stays visible for reference).
    $areaLabels = [
        'S_m' => 'Sq ft per marla',
        'M' => 'Plot size (marla)',
        'A' => 'Plot area (sq ft)',
        'M_eff' => 'Effective marla',
        'C' => 'Covered area per floor',
        'F' => 'Floors',
        'F_new' => 'New floors to build',
        'Mu' => 'Mumty (roof room)',
        'B' => 'Basement area',
        'SUP' => 'Superstructure area',
        'T' => 'Total covered area',
        'T_new' => 'New covered area',
        'G' => 'Ground footprint',
    ];
    $wrap = 'overflow-x:auto;max-width:100%;-webkit-overflow-scrolling:touch';
    $table = 'width:100%;min-width:max-content;border-collapse:collapse';
@endphp
<x-filament-panels::page>
    <form wire:submit="calculate" style="display:flex;flex-direction:column;gap:1rem">
        {{ $this->form }}

        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <x-filament::button type="submit" icon="heroicon-o-calculator">Calculate</x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="saveAsTestEstimate" icon="heroicon-o-bookmark">
                Save as test estimate
            </x-filament::button>
        </div>
    </form>

    @if ($output)
        @php($b = $output['breakdown'])

        @if (! $output['verified'] || $output['placeholder'])
            <x-filament::section>
                <p style="color:rgb(220 38 38);font-weight:600">
                    PLACEHOLDER rates: not verified by client ({{ $output['rate_version'] ?? 'no version' }}). Internal: not shown to customer.
                </p>
            </x-filament::section>
        @endif

        <x-filament::section heading="Result">
            <div style="{{ $wrap }}"><table style="{{ $table }}">
                <tr><th style="{{ $cell }}">Rate version</th><td style="{{ $cell }}">{{ $output['rate_version'] ?? '–' }} {{ $output['verified'] ? '(verified)' : '(unverified)' }}</td></tr>
                <tr><th style="{{ $cell }}">Priced</th><td style="{{ $cell }}">{{ $output['priced'] ? 'yes' : 'no: '.$output['unpriced_reason'] }}{{ $output['partial'] ? ' · partial' : '' }}</td></tr>
                <tr><th style="{{ $cell }}">Prices visible to the public</th><td style="{{ $cell }}">{{ $output['prices_visible_real'] ? 'yes' : 'no' }}</td></tr>
                @if ($output['total'])
                    <tr><th style="{{ $cell }}">Estimated total</th><td style="{{ $cell }};font-weight:700">{{ $output['money']['total']['formatted'] }} &nbsp; <span style="opacity:.7">{{ $output['money']['total']['formatted_short'] }}</span>
                        @if ($output['money']['total']['label']) <br><span style="opacity:.8">{{ $output['money']['total']['label'] }}</span>@endif</td></tr>
                    <tr><th style="{{ $cell }}">Cost per covered sq ft</th><td style="{{ $cell }}">{{ $fmt($output['per_sqft']['min']) }} – {{ $fmt($output['per_sqft']['max']) }}</td></tr>
                @endif
                <tr><th style="{{ $cell }}">Warnings</th><td style="{{ $cell }}">{{ $output['warnings'] ? implode(', ', $output['warnings']) : 'none' }}</td></tr>
            </table></div>
        </x-filament::section>

        <x-filament::section heading="Breakdown (BACKEND-PLAN 7.5)" collapsible>
            <h4 style="font-weight:600;margin:.25rem 0">Steps 1–2 · Areas</h4>
            <div style="{{ $wrap }}"><table style="width:100%;max-width:36rem;border-collapse:collapse">
                @foreach ($b['areas'] as $k => $v)
                    <tr>
                        <th style="{{ $cell }};font-weight:500">{{ $areaLabels[$k] ?? $k }} <span style="opacity:.55;font-size:.85em">({{ $k }})</span></th>
                        <td style="{{ $num }}">{{ $n($v) }}</td>
                    </tr>
                @endforeach
            </table></div>

            @if (isset($b['stages']))
                <h4 style="font-weight:600;margin:1rem 0 .25rem">Steps 5–8 · Stages (storey factor f_F = {{ $b['storey_factor']['f_F'] }} for F = {{ $b['storey_factor']['F'] }})</h4>
                <div style="{{ $wrap }}"><table style="{{ $table }}">
                    <tr>@foreach (['Stage','Unit','Q','Rate min','Rate max','f_s','k_s','×pkg','Min','Max'] as $h)<th style="{{ $cell }}">{{ $h }}</th>@endforeach</tr>
                    @foreach ($b['stages'] as $s)
                        <tr>
                            <td style="{{ $cell }}">{{ $s['stage'] }}</td><td style="{{ $cell }}">{{ $s['unit'] }}</td>
                            <td style="{{ $num }}">{{ $n($s['Q']) }}</td><td style="{{ $num }}">{{ $n($s['rate_min']) }}</td><td style="{{ $num }}">{{ $n($s['rate_max']) }}</td>
                            <td style="{{ $num }}">{{ $s['f_s'] }}</td><td style="{{ $num }}">{{ $s['k_s'] }}{{ $s['k_clamped'] ? ' (clamped)' : '' }}</td>
                            <td style="{{ $num }}">{{ $s['package_multiplier'] }}</td>
                            <td style="{{ $num }}">{{ $n($s['min']) }}</td><td style="{{ $num }}">{{ $n($s['max']) }}</td>
                        </tr>
                    @endforeach
                    <tr><th style="{{ $cell }}" colspan="8">Σ stages</th><td style="{{ $num }}">{{ $n($b['stages_sum']['min']) }}</td><td style="{{ $num }}">{{ $n($b['stages_sum']['max']) }}</td></tr>
                </table></div>

                <h4 style="font-weight:600;margin:1rem 0 .25rem">Step 9 · Add-ons</h4>
                <div style="{{ $wrap }}"><table style="{{ $table }}">
                    <tr>@foreach (['Add-on','Status','Pricing','Value min','Value max','Location ×','Min','Max'] as $h)<th style="{{ $cell }}">{{ $h }}</th>@endforeach</tr>
                    @forelse ($b['addons'] as $a)
                        <tr>
                            <td style="{{ $cell }}">{{ $a['key'] }}</td><td style="{{ $cell }}">{{ $a['status'] }}</td><td style="{{ $cell }}">{{ $a['pricing_type'] ?? '' }}</td>
                            <td style="{{ $num }}">{{ $n($a['value_min'] ?? '') }}</td><td style="{{ $num }}">{{ $n($a['value_max'] ?? '') }}</td>
                            <td style="{{ $num }}">{{ $a['location_factor'] ?? '' }}</td>
                            <td style="{{ $num }}">{{ $n($a['min'] ?? '') }}</td><td style="{{ $num }}">{{ $n($a['max'] ?? '') }}</td>
                        </tr>
                    @empty
                        <tr><td style="{{ $cell }}" colspan="8">None selected</td></tr>
                    @endforelse
                </table></div>

                <h4 style="font-weight:600;margin:1rem 0 .25rem">Steps 10–12 · Location, contingency, tax, rounding</h4>
                <div style="{{ $wrap }}"><table style="{{ $table }}">
                    <tr><th style="{{ $cell }}"></th><th style="{{ $num }}">Min</th><th style="{{ $num }}">Max</th></tr>
                    <tr><td style="{{ $cell }}">Stages × location {{ $b['location']['multiplier'] }}</td><td style="{{ $num }}">{{ $n($b['stages_loc']['min']) }}</td><td style="{{ $num }}">{{ $n($b['stages_loc']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Add-ons</td><td style="{{ $num }}">{{ $n($b['addons_sum']['min']) }}</td><td style="{{ $num }}">{{ $n($b['addons_sum']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Travel</td><td style="{{ $num }}">{{ $n($b['location']['travel_min']) }}</td><td style="{{ $num }}">{{ $n($b['location']['travel_max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Subtotal</td><td style="{{ $num }}">{{ $n($b['subtotal']['min']) }}</td><td style="{{ $num }}">{{ $n($b['subtotal']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Contingency {{ $b['contingency']['pct'] }} %</td><td style="{{ $num }}">{{ $n($b['contingency']['min']) }}</td><td style="{{ $num }}">{{ $n($b['contingency']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Tax {{ $b['tax']['enabled'] ? $b['tax']['pct'].' %' : '(off)' }}</td><td style="{{ $num }}">{{ $n($b['tax']['min']) }}</td><td style="{{ $num }}">{{ $n($b['tax']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Total (unrounded)</td><td style="{{ $num }}">{{ $n($b['total_unrounded']['min']) }}</td><td style="{{ $num }}">{{ $n($b['total_unrounded']['max']) }}</td></tr>
                    <tr><th style="{{ $cell }}">Rounded (step {{ number_format($b['rounding']['step']) }}{{ $b['rounding']['widened'] ? ', widened to the minimum spread' : '' }})</th><th style="{{ $num }}">{{ $fmt($b['rounding']['min']) }}</th><th style="{{ $num }}">{{ $fmt($b['rounding']['max']) }}</th></tr>
                    <tr><td style="{{ $cell }}">Per sq ft (÷ T_new {{ $b['per_sqft']['area'] }}, nearest {{ $b['per_sqft']['step'] }})</td><td style="{{ $num }}">{{ $fmt($b['per_sqft']['min']) }}</td><td style="{{ $num }}">{{ $fmt($b['per_sqft']['max']) }}</td></tr>
                </table></div>
                <p style="opacity:.7;margin-top:.5rem">Lines are indicative; the total is rounded and includes contingency.</p>
            @endif
        </x-filament::section>

        @if ($comparison)
            <x-filament::section heading="Compare two versions" collapsible>
                <div style="{{ $wrap }}"><table style="{{ $table }}">
                    <tr><th style="{{ $cell }}"></th><th style="{{ $num }}">{{ $comparison['a']['code'] }}</th><th style="{{ $num }}">{{ $comparison['b']['code'] }}</th><th style="{{ $num }}">Δ</th></tr>
                    <tr><td style="{{ $cell }}">Total min</td><td style="{{ $num }}">{{ $fmt($comparison['a']['min']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['b']['min']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['delta']['min']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Total max</td><td style="{{ $num }}">{{ $fmt($comparison['a']['max']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['b']['max']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['delta']['max']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Per sq ft min</td><td style="{{ $num }}">{{ $fmt($comparison['a']['psf_min']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['b']['psf_min']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['delta']['psf_min']) }}</td></tr>
                    <tr><td style="{{ $cell }}">Per sq ft max</td><td style="{{ $num }}">{{ $fmt($comparison['a']['psf_max']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['b']['psf_max']) }}</td><td style="{{ $num }}">{{ $fmt($comparison['delta']['psf_max']) }}</td></tr>
                    @foreach ($comparison['stages'] as $s)
                        <tr><td style="{{ $cell }}">{{ $s['stage'] }} (min / max)</td>
                            <td style="{{ $num }}">{{ $fmt($s['a']['min'] ?? null) }} / {{ $fmt($s['a']['max'] ?? null) }}</td>
                            <td style="{{ $num }}">{{ $fmt($s['b']['min'] ?? null) }} / {{ $fmt($s['b']['max'] ?? null) }}</td>
                            <td style="{{ $num }}">{{ $fmt($s['delta_min']) }} / {{ $fmt($s['delta_max']) }}</td></tr>
                    @endforeach
                </table></div>
                @if (! $comparison['a']['priced'] || ! $comparison['b']['priced'])
                    <p style="opacity:.8">Unpriced: {{ $comparison['a']['reason'] ?? '' }} {{ $comparison['b']['reason'] ?? '' }}</p>
                @endif
            </x-filament::section>
        @endif

        <x-filament::section heading="Public API response preview (POST /api/v1/estimator/calculate)" collapsible collapsed>
            <pre style="white-space:pre-wrap;font-size:12px;line-height:1.4">{{ $output['json'] }}</pre>
        </x-filament::section>
    @endif
</x-filament-panels::page>
