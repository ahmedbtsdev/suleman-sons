@php
    $chIds = ['vision' => 'ch-vision', 'foundation' => 'ch-foundation', 'red_structure' => 'ch-structure', 'grey_structure' => 'ch-building', 'finishing' => 'ch-finishing'];
    $ch = $vm->chapters;
    $present = array_values(array_filter(array_keys($chIds), fn ($k) => isset($ch[$k])));
    $num = array_flip($present);
    $x = fn (string $key): array => isset($ch[$key]) ? $ch[$key]->extrasFor() : [];
@endphp
<!-- ===================== CONSTRUCTION JOURNEY · SS-04 (set piece) ===================== -->
<section id="construction-journey" data-section="construction-journey" class="sec journey" data-ground="light" data-navground="light">
  <div class="container journey__head rt-parallax-scene" data-draw>
    <div class="kinetic" aria-hidden="true" id="kinetic" data-parallax="0.6">{{ $c['kinetic_text'] }}</div>
    <div class="journey__headtext">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2 rt-split">{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.construction-journey.lede')>{{ $c['lede'] }}</p>
    </div>
    <nav class="strip" aria-label="Journey chapters">
      <div class="strip__links" id="strip">
@foreach ($present as $i => $key)
        <a href="#{{ $chIds[$key] }}" class="draft{{ $i === 0 ? ' is-current' : '' }} rt-underline" data-ch="{{ $i }}">{{ $ch[$key]->t('nav_label') }}</a>
@endforeach
        <span class="strip__marker" aria-hidden="true"></span>
      </div>
    </nav>
  </div>

@if (isset($ch['vision']))
@php $vision = $ch['vision']; $floors = $x('vision')['floors'] ?? []; @endphp
  <!-- CH1 THE VISION (architectural planning) -->
  <div class="ch ch--vision g-paper" id="ch-vision" data-ground="light" data-navground="light" data-draw data-chapter="{{ $num['vision'] }}">
    <div class="container ch__grid">
      <div class="v-text" data-reveal="clip">
        <p class="ch__label draft">{{ $vision->t('label') }}</p>
        <h3>{{ $vision->t('title') }}</h3>
        <p>{{ $vision->t('body') }}</p>
      </div>
      <div class="v-plan">
        <div class="floortoggle" role="tablist" aria-label="Floor">
          <span class="floortoggle__pill" aria-hidden="true"></span>
@foreach ($floors as $f => $floor)
          <button role="tab"@if ($f === 0) class="is-active"@endif id="fp-t-{{ $f }}" aria-controls="fp-{{ $f }}" aria-selected="{{ $f === 0 ? 'true' : 'false' }}"@if ($f > 0) tabindex="-1"@endif data-dot>{{ $floor['tab_label'] }}</button>
@endforeach
        </div>
        <div class="planbox">
@foreach ($floors as $f => $floor)
          <div class="plan{{ $f === 0 ? ' is-active' : '' }}" id="fp-{{ $f }}" role="tabpanel" aria-labelledby="fp-t-{{ $f }}" data-slide>
@include('site.partials.svg.floorplan-'.(($floor['key'] ?? '') === 'first' ? 'first' : 'ground'))
@foreach ($floor['rooms'] ?? [] as $room)
            <button class="room {{ $room['slot'] }}" type="button" aria-pressed="false" data-note="{{ $room['note'] }}"><span>{{ $room['label'] }}</span></button>
@endforeach
          </div>
@endforeach
        </div>
        <p class="plan__note" id="plan-note" aria-live="polite"></p>
      </div>
    </div>
    <span class="cross cross--dim" aria-hidden="true"></span>
  </div>
@endif

@if (isset($ch['foundation']))
@php $found = $ch['foundation']; @endphp
  <!-- CH2 THE FOUNDATION -->
  <div class="ch ch--found g-green is-dark" id="ch-foundation" data-ground="dark" data-navground="dark" data-draw data-chapter="{{ $num['foundation'] }}">
    <div class="container ch__grid">
      <div class="f-draw">
@include('site.partials.svg.foundation-section')
@foreach ($x('foundation')['hotspots'] ?? [] as $h => $hot)
        <div class="hot {{ $hot['slot'] }}">
          <button class="hot__btn fx-pop" data-d="{{ 1800 + 120 * $h }}" type="button" aria-expanded="false" aria-controls="hot-{{ $h + 1 }}" aria-label="{{ $hot['aria_label'] }}"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2 8 L14 8"/><path class="pv" d="M8 2 L8 14"/></svg></button>
          <p class="hot__panel" id="hot-{{ $h + 1 }}" hidden>{{ $hot['text'] }}</p>
        </div>
@endforeach
      </div>
      <div class="f-text" data-reveal="right">
        <p class="ch__label draft">{{ $found->t('label') }}</p>
        <h3>{{ $found->t('title') }}</h3>
        <p>{{ $found->t('body') }}</p>
      </div>
    </div>
    <span class="cross cross--col" aria-hidden="true"></span>
  </div>
@endif

@if (isset($ch['red_structure']))
@php $red = $ch['red_structure']; @endphp
  <!-- CH3 THE STRUCTURE -->
  <div class="ch ch--struct sec-dark is-dark" id="ch-structure" data-ground="dark" data-navground="dark" data-draw data-chapter="{{ $num['red_structure'] }}">
    <div class="container ch__grid">
      <div class="s-wrap">
        <p class="ch__label draft">{{ $red->t('label') }}</p>
@include('site.partials.svg.structure-frame', ['labels' => $x('red_structure')['svg_labels'] ?? []])
        <div class="s-text" data-reveal="blur">
          <h3>{{ $red->t('title') }}</h3>
          <p>{{ $red->t('body') }}</p>
        </div>
      </div>
    </div>
    <div class="bricks" aria-hidden="true"></div>
    <span class="cross cross--line" aria-hidden="true"></span>
  </div>
@endif

@if (isset($ch['grey_structure']))
@php $grey = $ch['grey_structure']; $greyMedia = $vm->asset($grey->media_asset_id); $greyDims = \App\Support\ImageDims::for($greyMedia); @endphp
  <!-- CH4 THE BUILDING -->
  <div class="ch ch--build is-dark" id="ch-building" data-ground="charcoal" data-navground="charcoal" data-draw data-chapter="{{ $num['grey_structure'] }}">
    <div class="container b-wrap" data-stack>
      <div class="b-media">
        <svg class="b-drawing" aria-hidden="true" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid meet"><use href="#facade"/></svg>
        <x-site.picture :asset="$greyMedia" :alt-override="$grey->t('media_alt_override')" :width="$greyDims['width']" :height="$greyDims['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 60vw" />
        <div class="callouts" aria-hidden="true">
@foreach ($x('grey_structure')['callouts'] ?? [] as $k => $callout)
          <span class="callout fx {{ $callout['slot'] }}" data-d="{{ 1300 + 500 * $k }}">{{ $callout['text'] }}</span>
@endforeach
        </div>
      </div>
      <div class="b-panel" data-reveal="blur">
        <p class="ch__label draft">{{ $grey->t('label') }}</p>
        <h3>{{ $grey->t('title') }}</h3>
        <p>{{ $grey->t('body') }}</p>
      </div>
    </div>
    <span class="cross cross--shaft" aria-hidden="true"></span>
  </div>
@endif

@if (isset($ch['finishing']))
@php $fin = $ch['finishing']; $finMedia = $vm->asset($fin->media_asset_id); $finDims = \App\Support\ImageDims::for($finMedia); @endphp
  <!-- CH5 THE FINISHING -->
  <div class="ch ch--finish" id="ch-finishing" data-ground="light" data-navground="light" data-draw data-chapter="{{ $num['finishing'] }}">
    <div class="container ch__grid">
      <div class="fi-media">
        <x-site.picture :asset="$finMedia" :alt-override="$fin->t('media_alt_override')" :width="$finDims['width']" :height="$finDims['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" />
        <span class="shaft" aria-hidden="true"></span>
      </div>
      <div class="fi-text" data-reveal="left">
        <p class="ch__label draft">{{ $fin->t('label') }}</p>
        <h3>{{ $fin->t('title') }}</h3>
        <p>{{ $fin->t('body') }}</p>
        <ul class="swatches" aria-label="Finishing materials">
@foreach ($x('finishing')['swatches'] ?? [] as $s => $swatch)
          <li class="sw {{ $swatch['slot'] }} fx" data-d="{{ 600 + 120 * $s }}"><i aria-hidden="true"></i><span class="draft">{{ $swatch['label'] }}</span></li>
@endforeach
        </ul>
      </div>
    </div>
  </div>
@endif
  <div class="journey__close" data-ground="light" data-navground="light">
    <p>{{ $c['close_text'] }}</p>
    <a class="btn btn--primary" href="{{ $c['close_cta']['href'] }}">{{ $c['close_cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
  </div>
</section>
