@php
    $ba = $c['before_after'] ?? [];
    $after = $vm->asset($ba['after_media'] ?? null);
    $afterDims = \App\Support\ImageDims::for($after);
@endphp
<!-- ===================== PROJECT PORTFOLIO · SS-08 COMPLETED PROJECTS ===================== -->
<section id="project-portfolio" data-section="project-portfolio" class="sec g-charcoal is-dark pf" data-ground="charcoal" data-navground="charcoal" data-draw>
  <div class="container pf__top">
    <div class="pf__title">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.project-portfolio.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.project-portfolio.lede')>{{ $c['lede'] }}</p>
    </div>
    <div class="pf__tools">
      <div class="filters" role="tablist" aria-label="Project categories">
        <button role="tab" aria-selected="true" aria-controls="rail" data-filter="all">All</button>
@foreach ($vm->categories as $category)
        <button role="tab" aria-selected="false" aria-controls="rail" data-filter="{{ $category->getTranslation('name', app()->getLocale()) }}" tabindex="-1">{{ $category->getTranslation('name', app()->getLocale()) }}</button>
@endforeach
      </div>
      <div class="arrows"><button class="btn" type="button" id="rail-prev" aria-label="Previous project"><svg class="btn__arrow btn__arrow--flip" aria-hidden="true"><use href="#i-arrow"/></svg></button><div class="pf__dots" role="group" aria-label="Choose a project">@foreach ($vm->projects as $i => $project)<button type="button" data-dot data-slide-to="{{ $i }}" aria-label="Show project {{ $i + 1 }}: {{ $project->t('title') }}"@if ($i === 0) class="is-active"@endif aria-current="{{ $i === 0 ? 'true' : 'false' }}"><i></i></button>@endforeach</div><button class="btn" type="button" id="rail-next" aria-label="Next project"><svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
    </div>
  </div>
  <!-- project card component: data-* fields map onto a future project page -->
  <div class="rail2" id="rail" tabindex="0" aria-label="Project gallery">
@foreach ($vm->projects as $i => $project)
@php
    $cover = $vm->asset($project->cover_media_asset_id);
    $dims = \App\Support\ImageDims::for($cover);
    $title = $project->t('title');
    $type = $project->t('type_label');
    $scope = (string) $project->t('scope');
@endphp
    <article class="frame{{ $i === 0 ? ' is-active' : '' }}" data-slide data-tilt="4" data-cat="{{ $project->category?->getTranslation('name', app()->getLocale()) }}" data-title="{{ $title }}" data-type="{{ $type }}" data-scope="{{ $scope }}" data-img="{{ $cover?->url() ?? '' }}">
@if ($cover !== null)
      <div class="frame__in"><x-site.picture class="frame__img{{ $project->cover_class ? ' '.$project->cover_class : '' }}" :asset="$cover" :alt-override="$project->t('cover_alt_override')" :width="$dims['width']" :height="$dims['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 90vw, 45vw" />
@if ($project->overlay_key === 'renovation_overlay')
        <svg class="svc-panel__over" viewBox="0 0 700 520" preserveAspectRatio="none" aria-hidden="true"><path d="M60 140H640M60 140V50H640V140" class="s-gold" stroke-width="1.5" stroke-dasharray="8 6" fill="none" vector-effect="non-scaling-stroke"/></svg>
@endif
@else
      <div class="frame__in"><svg class="frame__svg frame__svg--green" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid meet" aria-label="Elevation drawing of a planned double storey home" role="img"><use href="#facade"/></svg>
@endif
        <div class="annot"><h3>{{ $title }}</h3><dl class="spec"><dt class="draft">Type</dt><dd>{{ $type }}</dd>@if ($scope !== '')<dt class="draft">Scope</dt><dd>{{ $scope }}</dd>@endif</dl></div></div>
      <button class="frame__open" type="button" aria-label="Open project: {{ $title }}"></button>
    </article>
@endforeach
  </div>
  <div class="container"><div class="railbar" aria-hidden="true"><i id="railbar"></i></div></div>
  <div class="container pf__ba">
    <div class="pf__batext">
      <p class="draft draft--gold">{{ $ba['eyebrow'] ?? '' }}</p>
      <p>{{ $ba['text'] ?? '' }}</p>
      <a class="btn btn--light" href="{{ $ba['cta']['href'] ?? '#project-enquiry' }}">{{ $ba['cta']['label'] ?? '' }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
    <div class="ba" id="ba-main">
      <svg class="ba__before" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid meet" aria-hidden="true"><use href="#facade"/></svg>
      <x-site.picture class="ba__after" :asset="$after" :alt-override="$ba['after_media_alt'] ?? null" :width="$afterDims['width']" :height="$afterDims['height']" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 60vw" />
      <span class="ba__lab ba__lab--l draft">{{ $ba['drawing_label'] ?? '' }}</span><span class="ba__lab ba__lab--r draft">{{ $ba['built_label'] ?? '' }}</span>
      <input class="ba__range" type="range" min="0" max="100" value="50" aria-label="Compare drawing and built">
      <span class="ba__handle" aria-hidden="true"><i></i></span>
    </div>
  </div>
  <dialog class="pd" id="pd" aria-labelledby="pd-title">
    <button class="pd__close" type="button" id="pd-close" aria-label="Close project details">✕</button>
    <div class="pd__grid">
      <div class="pd__media" id="pd-media"></div>
      <div class="pd__info">
        <p class="draft draft--gold">{{ $c['detail_eyebrow'] ?? 'Project detail' }}</p>
        <h3 id="pd-title">Project</h3>
        <dl class="spec" id="pd-spec"></dl>
        <p id="pd-scope"></p>
        <div class="pd__toggle" id="pd-toggle" role="group" aria-label="View"><button type="button" aria-pressed="true" data-view="built">Built</button><button type="button" aria-pressed="false" data-view="drawing">Drawing / Built</button></div>
        <a class="btn btn--light" href="#project-enquiry" id="pd-cta">{{ $c['detail_cta_label'] ?? '' }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </dialog>
</section>
