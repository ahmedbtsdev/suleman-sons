@php $base = $vm->areas->firstWhere('area_status', 'base') ?? $vm->areas->first(); @endphp
<!-- ===================== SERVICE AREAS · SS-11 ===================== -->
<section id="service-areas" data-section="service-areas" class="sec g-white sa" data-ground="light" data-navground="white" data-draw>
  <div class="container sa__grid" data-stack>
    <!-- service-area component: data-city / data-status / data-note -->
    <div class="sa__map" data-city="{{ $base?->city ?? 'Gujranwala' }}" data-status="primary" data-note="{{ $base?->t('note') ?? 'Base' }}">
      <svg viewBox="0 0 640 460" role="img" aria-label="Line map of Gujranwala, Punjab with a pin marking our base">
        <path class="dl s-green dl--slow" pathLength="1" stroke-width="1" d="M90 120L190 70L320 60L450 90L560 150L590 260L540 370L420 410L280 400L150 360L80 260Z" data-d="0"/>
        <path class="dl s-faint" pathLength="1" stroke-width="1" d="M120 300L230 250L320 230L430 190L540 180" data-d="1100"/>
        <path class="dl s-faint" pathLength="1" stroke-width="1" d="M200 110L260 200L320 230L360 320L380 400" data-d="1190"/>
        <path class="dl s-faint" pathLength="1" stroke-width="1" d="M480 120L420 200L320 230L230 330" data-d="1280"/>
        <path class="dl s-green" pathLength="1" stroke-width="3" d="M60 400L200 320L320 230L460 140L600 70" data-d="1400"/>
        <text x="470" y="128" class="t-draft t-muted fx" data-d="1700" transform="rotate(-30 470 128)">GT ROAD</text>
        <circle class="ring s-green f-none" cx="320" cy="230" r="70" data-i="0"/>
        <circle class="ring s-green f-none" cx="320" cy="230" r="120" data-i="1"/>
        <circle class="ring s-green f-none" cx="320" cy="230" r="170" data-i="2"/>
        <circle class="pin-ring f-gold" cx="320" cy="230" r="10" fill-opacity=".35"/>
        <g class="pin"><path class="f-gold" d="M320 232C320 232 304 214 304 204A16 16 0 0 1 336 204C336 214 320 232 320 232Z"/><circle cx="320" cy="204" r="5" class="f-white"/></g>
        <text x="344" y="252" class="t-draft t-green fx" data-d="1700">GUJRANWALA</text>
        <text x="96" y="104" class="t-draft t-muted fx" data-d="1800">PUNJAB</text>
      </svg>
      <span class="sa__tb draft">{{ $c['map_label'] }}</span>
    </div>
    <div class="sa__panel" data-reveal="right">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.service-areas.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.service-areas.lede')>{{ $c['lede'] }}</p>
      <ul class="sa__rows">
@foreach ($c['rows'] ?? [] as $i => $row)
        <li class="fx" data-d="{{ 300 + 140 * $i }}"><h3>{{ $row['title'] }}</h3><p>{{ $row['text'] }}</p></li>
@endforeach
      </ul>
      <a class="btn btn--primary" href="{{ $c['cta']['href'] }}">{{ $c['cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>
