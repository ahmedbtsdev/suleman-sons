{{-- Quotation PDF (BACKEND-PLAN 7.10): staff-made lines, discount, tax, validity, terms, bank details, signature. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->reference }}</title>
    @include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.frame')

<h1>Quotation</h1>
<table class="meta">
    <tr><td class="muted">Reference</td><td>{{ $quotation->reference }}</td><td class="muted">Date</td><td>{{ $date }}</td></tr>
    <tr><td class="muted">Prepared for</td><td>{{ $lead->name }}</td><td class="muted">Valid until</td><td>{{ $validUntil ?? '—' }}</td></tr>
    <tr><td class="muted">Project</td><td>{{ $lead->project_type }}</td><td class="muted">Location</td><td>{{ $lead->city_location }}</td></tr>
    @if ($estimateReference !== null)
        <tr><td class="muted">Based on estimate</td><td colspan="3">{{ $estimateReference }}</td></tr>
    @endif
</table>

@if (filled($quotation->intro_text))
    <p>{!! nl2br(e($quotation->intro_text)) !!}</p>
@endif

<h2>Items</h2>
<table>
    <tr><th style="width:4%;">#</th><th>Description</th><th class="num">Qty</th><th>Unit</th><th class="num">Rate</th><th class="num">Amount</th></tr>
    @forelse ($items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="num">{{ $number($item->qty) }}</td>
            <td>{{ $item->unit }}</td>
            <td class="num">{{ $money($item->rate) }}</td>
            <td class="num">{{ $money($item->amount_pkr) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No items.</td></tr>
    @endforelse
</table>

<table style="margin-top:8px;">
    <tr><td style="border:none;width:60%;"></td><td>Subtotal</td><td class="num">{{ $money($quotation->subtotal_pkr) }}</td></tr>
    @if ($quotation->discount_pkr > 0)
        <tr><td style="border:none;"></td><td>Discount</td><td class="num">− {{ $money($quotation->discount_pkr) }}</td></tr>
    @endif
    @if ((float) $quotation->tax_pct > 0)
        <tr><td style="border:none;"></td><td>Tax ({{ $number($quotation->tax_pct) }} %)</td><td class="num">{{ $money($quotation->tax_pkr) }}</td></tr>
    @endif
    <tr class="total"><td style="border:none;"></td><td>Total</td><td class="num">{{ $money($quotation->total_pkr) }}</td></tr>
</table>

@if (filled($quotation->terms_text))
    <h2>Terms</h2>
    <p>{!! nl2br(e($quotation->terms_text)) !!}</p>
@endif

@if (filled($bankDetails))
    <h2>Bank details</h2>
    <p>{!! nl2br(e($bankDetails)) !!}</p>
@endif

@if (filled($signatureName))
    <p style="margin-top:36px;">______________________________<br>{{ $signatureName }}<br><span class="muted">{{ $brand['company'] }}</span></p>
@endif
</body>
</html>
