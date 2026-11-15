{{-- Shared PDF styles (dompdf). Jost is used when its TTF files are added to resources/fonts; DejaVu Sans otherwise (7.10). --}}
<style>
    @if ($pdf['jost'] !== null)
    @font-face { font-family: 'Jost'; font-style: normal; font-weight: normal; src: url('{{ $pdf['jost']['regular'] }}') format('truetype'); }
    @font-face { font-family: 'Jost'; font-style: normal; font-weight: bold; src: url('{{ $pdf['jost']['bold'] }}') format('truetype'); }
    @endif
    @page { margin: 110px 40px 70px 40px; }
    body { font-family: {!! $pdf['jost'] !== null ? "'Jost', 'DejaVu Sans'" : "'DejaVu Sans'" !!}, sans-serif; font-size: 10.5px; color: {{ $brand['ink'] }}; line-height: 1.45; }
    header { position: fixed; top: -90px; left: 0; right: 0; height: 80px; border-bottom: 2px solid {{ $brand['gold'] }}; }
    header .logo { height: 46px; }
    header .company { position: absolute; right: 0; top: 0; text-align: right; font-size: 9px; color: #5B6A64; }
    header .company strong { color: {{ $brand['green'] }}; font-size: 11px; }
    footer { position: fixed; bottom: -50px; left: 0; right: 0; height: 30px; border-top: 1px solid #D9DED9; font-size: 8.5px; color: #64726C; }
    footer .page:after { content: "Page " counter(page) " of " counter(pages); }
    h1 { font-size: 18px; color: {{ $brand['green'] }}; margin: 0 0 4px 0; }
    h2 { font-size: 12.5px; color: {{ $brand['green'] }}; margin: 18px 0 6px 0; border-bottom: 1px solid #D9DED9; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; background: {{ $brand['green'] }}; color: #FFFFFF; font-weight: bold; padding: 5px 6px; font-size: 9.5px; }
    td { padding: 4px 6px; border-bottom: 1px solid #E4E8E5; vertical-align: top; }
    .meta td { border: none; padding: 1px 6px 1px 0; }
    .num { text-align: right; white-space: nowrap; }
    .muted { color: #5B6A64; }
    .total td { font-weight: bold; border-top: 2px solid {{ $brand['green'] }}; }
    .note { background: {{ $brand['paper'] }}; border-left: 3px solid {{ $brand['gold'] }}; padding: 8px 10px; margin-top: 12px; }
    .badge { color: #9B3D2E; font-weight: bold; }
</style>
