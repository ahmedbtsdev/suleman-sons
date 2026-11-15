@extends('site.layouts.app', ['preloadHero' => false])
{{-- /projects: list of published projects (10.3). Sample cards are labelled as such. --}}

@section('main')
<section id="projects" class="sec g-charcoal is-dark pf" data-ground="charcoal" data-navground="charcoal">
  <div class="container pf__top">
    <div class="pf__title">
      <h1 class="h2">{{ $vm->c('project-portfolio')['heading'] ?? 'Projects' }}</h1>
      <p class="lede">{{ $vm->c('project-portfolio')['lede'] ?? '' }}</p>
    </div>
  </div>
  <div class="container">
@foreach ($projects as $project)
@php $cover = $project->cover; @endphp
    <article class="frame">
      <div class="frame__in">
        @if ($cover)<x-site.picture class="frame__img{{ $project->cover_class ? ' '.$project->cover_class : '' }}" :asset="$cover" :alt-override="$project->t('cover_alt_override')" loading="lazy" decoding="async" sizes="(max-width: 900px) 90vw, 45vw" />@endif
        <div class="annot"><h3><a href="{{ route('site.projects.show', $project->slug) }}">{{ $project->t('title') }}</a></h3><dl class="spec"><dt class="draft">Type</dt><dd>{{ $project->t('type_label') }}</dd>@if (filled($project->t('scope')))<dt class="draft">Scope</dt><dd>{{ $project->t('scope') }}</dd>@endif</dl></div>
      </div>
    </article>
@endforeach
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
