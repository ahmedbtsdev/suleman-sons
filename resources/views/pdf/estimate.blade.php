{{--
    Estimate PDF (BACKEND-PLAN 7.10). Money appears ONLY when $showPrices (rates client-verified AND
    "Show prices" on, see App\Services\Estimates\EstimatePresenter); otherwise the area figures, the scope
    and "Our team will prepare your cost estimate personally".
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $estimate->reference }}</title>
    @include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.frame')

<h1>Estimate summary</h1>
<table class="meta">
    <tr><td class="muted">Reference</td><td>{{ $estimate->reference }}</td><td class="muted">Date</td><td>{{ $date }}</td></tr>
    <tr><td class="muted">Rate version</td><td>{{ $rateVersion ?? '—' }}</td><td class="muted">Valid for</td><td>{{ $validityDays }} days</td></tr>
    @if ($customerName !== null)
        <tr><td class="muted">Prepared for</td><td colspan="3">{{ $customerName }}</td></tr>
    @endif
</table>

<h2>Your project</h2>
<table>
    @foreach ($inputs as $label => $value)
        <tr><td class="muted" style="width:40%;">{{ $label }}</td><td>{{ $value }}</td></tr>
    @endforeach
</table>

@if ($addons !== [])
    <h2>Additional work</h2>
    <table>
        <tr><th>Item</th><th>Status</th>@if ($showPrices)<th class="num">Range</th>@endif</tr>
        @foreach ($addons as $addon)
            <tr>
                <td>{{ $addon['name'] }}</td>
                <td>{{ $addon['status'] }}</td>
                @if ($showPrices)<td class="num">{{ $addon['range'] ?? '—' }}</td>@endif
            </tr>
        @endforeach
    </table>
@endif

<h2>Stage-wise scope</h2>
<table>
    <tr><th>Stage</th><th>Scope</th><th class="num">Area (sq ft)</th>@if ($showPrices)<th class="num">Range</th>@endif</tr>
    @foreach ($scope as $row)
        <tr>
            <td>{{ $row['name'] }}</td>
            <td>{{ $row['status'] }}</td>
            <td class="num">{{ $row['area'] ?? '—' }}</td>
            @if ($showPrices)<td class="num">{{ $row['range'] ?? '—' }}</td>@endif
        </tr>
    @endforeach
</table>

@if ($showPrices)
    <h2>Estimated cost</h2>
    <table>
        @foreach ($money as $label => $value)
            <tr class="{{ $loop->last ? 'total' : '' }}"><td>{{ $label }}</td><td class="num">{{ $value }}</td></tr>
        @endforeach
    </table>
    @if ($totalLabel !== null)
        <p class="muted">{{ $totalLabel }}</p>
    @endif
@else
    <div class="note"><strong>{{ $noPriceLine }}</strong></div>
@endif

<div class="note">{{ $disclaimer }}</div>
<p class="muted">This summary is valid for {{ $validityDays }} days from {{ $date }}.</p>
</body>
</html>
