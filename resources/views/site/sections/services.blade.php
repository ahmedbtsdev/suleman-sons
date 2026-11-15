<!-- ===================== CONSTRUCTION SERVICES · SS-03 ===================== -->
<section id="construction-services" data-section="construction-services" class="sec g-paper grain svc" data-ground="light" data-navground="light">
  <div class="container">
    <div class="svc__head">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.construction-services.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.construction-services.lede')>{{ $c['lede'] }}</p>
    </div>
    <div class="svc__body" data-stack>
      <div class="svc__index" role="tablist" aria-label="Services" aria-orientation="vertical" data-reveal="left">
@foreach ($vm->services as $i => $service)
        <button class="svc__tab{{ $i === 0 ? ' is-active' : '' }}" role="tab" id="svc-t-{{ $i }}" aria-controls="svc-p-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"@if ($i > 0) tabindex="-1"@endif data-dot><span class="draft">{{ $service->number_label }}</span>{{ $service->t('name') }}</button>
@endforeach
      </div>
      <div class="svc__panels">
        <!-- service panel component: data-service-name drives the enquiry pre-fill -->
@foreach ($vm->services as $i => $service)
@php
    $media = $vm->asset($service->media_asset_id);
    $mediaAttrs = ['class' => $service->media_class] + \App\Support\ImageDims::for($media);
@endphp
        <div class="svc-panel{{ $i === 0 ? ' is-active' : '' }}" role="tabpanel" id="svc-p-{{ $i }}" aria-labelledby="svc-t-{{ $i }}" data-slide data-service-name="{{ $service->t('name') }}" data-enquiry-type="{{ $service->enquiry_type }}">
@if ($media !== null && $service->drawing_key === 'renovation_overlay')
          <div class="svc-panel__media">
            <x-site.picture :asset="$media" :alt-override="$service->t('media_alt_override')" :class="$mediaAttrs['class']" :width="$mediaAttrs['width']" :height="$mediaAttrs['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" />
            <svg class="svc-panel__over" viewBox="0 0 700 520" preserveAspectRatio="none" aria-hidden="true"><path d="M90 470V210H330V470M90 300H330" class="s-gold" stroke-width="1.5" stroke-dasharray="8 6" fill="none" vector-effect="non-scaling-stroke"/><path d="M60 150H640M60 150V60H640V150M380 60V150" class="s-gold" stroke-width="1.5" fill="none" vector-effect="non-scaling-stroke"/></svg>
          </div>
@elseif ($media !== null)
          <div class="svc-panel__media"><x-site.picture :asset="$media" :alt-override="$service->t('media_alt_override')" :class="$mediaAttrs['class']" :width="$mediaAttrs['width']" :height="$mediaAttrs['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" /></div>
@elseif (in_array($service->drawing_key, ['red_structure_drawing', 'grey_structure_drawing', 'planning_drawing'], true))
          <div class="svc-panel__media">
@include('site.partials.svg.'.str_replace('_', '-', $service->drawing_key))
          </div>
@else
          <div class="svc-panel__media"></div>
@endif
          <div class="scope rt-shine" data-tilt="3">
            <h3>{{ $service->t('name') }}</h3>
            <p class="scope__desc"@cms('services.'.$i.'.description')>{{ $service->t('short_description') }}</p>
            <ul class="scope__list">@foreach ((array) $service->t('scope_items') as $j => $item)<li data-i="{{ $j }}">{{ $item }}</li>@endforeach</ul>
            <button class="btn btn--outline" type="button" data-enquire>{{ $service->enquireLabel() }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
          </div>
        </div>
@endforeach
      </div>
    </div>
  </div>
</section>
