{{-- Fixed header (logo + company contact block from settings) and footer with page numbers. --}}
<header>
    @if ($pdf['logo'] !== null)
        <img class="logo" src="{{ $pdf['logo'] }}" alt="{{ $brand['company'] }}">
    @else
        <strong style="font-size:16px;color:{{ $brand['green'] }};">{{ $brand['company'] }}</strong>
    @endif
    <div class="company">
        <strong>{{ $brand['company'] }}</strong>
        @foreach ($brand['address'] as $line)
            <br>{{ $line }}
        @endforeach
        @foreach ($brand['contact'] as $line)
            <br>{{ $line }}
        @endforeach
    </div>
</header>
<footer>
    <table><tr>
        <td style="border:none;padding:6px 0 0 0;">{{ $brand['company'] }} · {{ $pdf['reference'] }}</td>
        <td style="border:none;padding:6px 0 0 0;" class="num"><span class="page"></span></td>
    </tr></table>
</footer>
