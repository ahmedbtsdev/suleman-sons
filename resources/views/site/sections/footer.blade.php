@php
    $finale = $vm->asset($c['finale_media'] ?? null);
    $finaleDims = \App\Support\ImageDims::for($finale);
    $ctaClasses = ['btn btn--light', 'btn btn--line-light'];
    [$copyBefore, $copyAfter] = array_pad(explode('{year}', (string) ($c['copyright_text'] ?? ''), 2), 2, '');
    $fc = 0;
@endphp
<!-- ===================== PREMIUM FOOTER · SS-14 HANDOVER ===================== -->
<footer class="ftr is-dark" data-ground="dark" data-navground="dark">
<section id="footer" data-section="premium-footer" aria-label="Get started and site links">
  <svg class="divider" id="divider" data-draw viewBox="0 0 1200 80" preserveAspectRatio="none" aria-hidden="true"><path/></svg>
  <div class="finale" id="finale" data-draw>
    <div class="finale__photo" aria-hidden="true"><x-site.picture :asset="$finale" :width="$finaleDims['width']" :height="$finaleDims['height']" loading="lazy" decoding="async" sizes="100vw" :decorative="true" /></div>
    <svg class="finale__draw" viewBox="0 0 1000 560" aria-hidden="true">
      <path class="dl" pathLength="1" d="M40 520H960" data-d="0"/>
      <path class="dl" pathLength="1" d="M80 520V130M920 520V130" data-d="250"/>
      <path class="dl" pathLength="1" d="M80 320H210M790 320H920" data-d="500"/>
      <rect class="win" x="110" y="190" width="70" height="80" data-d="1000"/><rect class="win" x="820" y="190" width="70" height="80" data-d="1120"/><rect class="win" x="110" y="380" width="70" height="80" data-d="1240"/><rect class="win" x="820" y="380" width="70" height="80" data-d="1360"/>
      <path class="dl" pathLength="1" d="M110 190H180V270H110ZM820 190H890V270H820ZM110 380H180V460H110ZM820 380H890V460H820Z" data-d="700"/>
      <path class="dl" pathLength="1" d="M60 132L500 30L940 132" data-d="1500"/>
    </svg>
    <div class="finale__text">
      <p class="sheet draft sheet--center">{{ $sheet }}</p>
      <h2>{{ $c['finale_heading'] }}</h2>
      <p>{{ $c['finale_text'] }}</p>
      <div class="finale__ctas">
@foreach ($c['finale_ctas'] ?? [] as $i => $cta)
        <a class="{{ $ctaClasses[$i] ?? 'btn btn--line-light' }}" href="{{ \App\Cms\HomeViewModel::anchorHref((string) $cta['href']) }}">{{ $cta['label'] }}@if ($i === 0) <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg>@endif</a>
@endforeach
      </div>
    </div>
  </div>
  <div class="container"><div class="ftr__rule" aria-hidden="true"></div></div>
  <div class="container ftr__main">
    <div class="ftr__brand">
      <x-site.picture :asset="$vm->asset($vm->branding->logo_light_asset_id) ?? $vm->logo" :alt-override="$vm->general->company_name" width="160" loading="lazy" />
      <p>{{ $c['brand_text'] }}</p>
    </div>
    <div class="ftr__cols">
@foreach ($vm->nav['footer'] as $heading => $links)
@php $fc++; @endphp
      <div class="fcol"><h3 class="draft">{{ $heading }}</h3><button class="fcol__btn draft" type="button" aria-expanded="false" aria-controls="fc-{{ $fc }}">{{ $heading }}</button><ul id="fc-{{ $fc }}">@foreach ($links as $link)<li><a href="{{ $vm->href($link) }}"@if ($link->link_type === 'service') data-service="{{ $vm->serviceIndex($link->service_id) }}"@endif>{{ $link->t('label') }}</a></li>@endforeach</ul></div>
@endforeach
    </div>
  </div>
    <div class="ftr__bottom">
    <span>{{ $copyBefore }}<span id="yr">{{ $vm->year }}</span>{{ $copyAfter }}</span>
    <div class="ftr__legal">@foreach ($vm->nav['legal'] as $legal)@if ($legal->page !== null && $legal->page->isLive())<a href="{{ $vm->href($legal) }}">{{ $legal->t('label') }}</a>@else<span>{{ $legal->t('label') }}</span>@endif{{-- --}}@endforeach</div>
  </div>
</section>
</footer>
