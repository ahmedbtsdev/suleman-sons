@extends('site.layouts.app', ['preloadHero' => false])
{{-- /projects/{slug} (10.3). Sample projects are noindex and get no structured data. --}}

@section('main')
@php $cover = $project->cover; @endphp
<section id="project-{{ $project->slug }}" class="sec g-charcoal is-dark pf" data-ground="charcoal" data-navground="charcoal">
  <div class="container pd__grid">
    <div class="pd__media">@if ($cover)<x-site.picture :asset="$cover" :alt-override="$project->t('cover_alt_override')" loading="eager" decoding="async" sizes="(max-width: 900px) 100vw, 60vw" />@endif</div>
    <div class="pd__info">
      <p class="draft draft--gold">{{ $vm->c('project-portfolio')['detail_eyebrow'] ?? 'Project detail' }}</p>
      <h1 class="h2">{{ $project->t('title') }}</h1>
      <dl class="spec"><dt class="draft">Type</dt><dd>{{ $project->t('type_label') }}</dd>@if (filled($project->t('scope')))<dt class="draft">Scope</dt><dd>{{ $project->t('scope') }}</dd>@endif</dl>
      @if (filled($project->t('body')))<div>{!! \App\Support\HtmlSanitizer::clean((string) $project->t('body')) !!}</div>@endif
      <a class="btn btn--light" href="{{ url('/') }}#project-enquiry">{{ $vm->c('project-portfolio')['detail_cta_label'] ?? '' }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
  @foreach ($project->gallery as $item)
  @if ($item->asset)<div class="container"><x-site.picture :asset="$item->asset" :alt-override="$item->t('alt_override')" loading="lazy" decoding="async" sizes="100vw" /></div>@endif
  @endforeach
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
