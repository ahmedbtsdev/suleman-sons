@php
    // Fixed icon set (6.3 icon_key): the drawings are design, not content.
    $icons = [
        'workmanship' => '<path class="dl" pathLength="1" d="M8 26L26 8L32 14L14 32Z"/><path class="dl" pathLength="1" d="M29 11L36 4"/><path class="dl" pathLength="1" d="M4 37H36"/>',
        'communication' => '<path class="dl" pathLength="1" d="M18 4H22V36H18Z"/><path class="dl" pathLength="1" d="M3 12H16M24 22H37"/><path class="dl" pathLength="1" d="M3 16H12M28 26H37"/>',
        'requirements' => '<path class="dl" pathLength="1" d="M4 4H32V32H4Z"/><path class="dl" pathLength="1" d="M4 18H20M20 4V32"/><path class="dl" pathLength="1" d="M24 30L28 34L37 24"/>',
        'cost' => '<path class="dl" pathLength="1" d="M4 7H36M4 4V10M36 4V10"/><path class="dl" pathLength="1" d="M4 16H36V36H4Z"/><path class="dl" pathLength="1" d="M4 23H36M4 30H36M20 16V36"/>',
        'materials' => '<path class="dl" pathLength="1" d="M5 26H35V36H5Z"/><path class="dl" pathLength="1" d="M8 16H32V26H8Z"/><path class="dl" pathLength="1" d="M11 6H29V16H11Z"/>',
        'coordination' => '<path class="dl" pathLength="1" d="M10 10H30V30H10Z"/><path class="dl" pathLength="1" d="M2 20H9M31 20H38M20 2V9M20 31V38"/><path class="dl" pathLength="1" d="M6 17L9 20L6 23M34 17L31 20L34 23"/>',
    ];
@endphp
<!-- ===================== WHY CHOOSE · SS-02 TRUST & CONSULTATION ===================== -->
<section id="why-choose" data-section="why-choose-suleman-sons" class="sec g-sage why-sec" data-ground="light" data-navground="sage">
  <div class="container why__grid" data-stack>
    <div class="why__main" data-draw>
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2 rt-split">{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.why-choose.lede')>{{ $c['lede'] }}</p>
      <ol class="rows">
@foreach ($c['rows'] ?? [] as $i => $row)
        <li class="row{{ $i === 0 ? ' row--first' : '' }} fx" data-d="{{ 140 * $i }}">
          <span class="row__num" aria-hidden="true">{{ $row['number'] }}</span>
          <svg class="row__icon" viewBox="0 0 40 40" aria-hidden="true">{!! $icons[$row['icon_key'] ?? ''] ?? '' !!}</svg>
          <div><h3>{{ $row['title'] }}</h3><p>{{ $row['text'] }}</p></div>
        </li>
@if ($i === 0)
        <li class="why__img--m gray-in" data-draw><x-site.picture :asset="$vm->asset($c['inline_media'] ?? null)" :alt-override="$c['inline_media_alt'] ?? null" width="1200" height="800" loading="lazy" decoding="async" sizes="100vw" /></li>
@endif
@endforeach
      </ol>
      <div class="why__cta fx" data-d="900">
        <a class="tlink rt-underline" href="{{ $c['link_cta']['href'] }}">{{ $c['link_cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
        <a class="btn btn--primary" href="{{ $c['button_cta']['href'] }}">{{ $c['button_cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
    <figure class="why__media gray-in" data-draw>
      <x-site.picture :asset="$vm->asset($c['side_media'] ?? null)" :alt-override="$c['side_media_alt'] ?? null" width="1200" height="800" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 40vw" />
    </figure>
  </div>
</section>
