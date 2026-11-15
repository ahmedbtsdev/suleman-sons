@extends('site.layouts.app', ['preloadHero' => false])
{{-- /services/{slug}: Phase-1 simple template reusing the site CSS (10.3): title, panel copy, scope, related projects, CTA. --}}

@section('main')
@php $media = $vm->asset($service->media_asset_id) ?? \App\Models\MediaAsset::query()->find($service->media_asset_id); @endphp
<section id="service-{{ $service->slug }}" class="sec g-paper grain svc" data-ground="light" data-navground="light">
  <div class="container">
    <div class="svc__head">
      <p class="sheet draft">{{ $service->number_label }} · {{ $service->t('name') }}</p>
      <h1 class="h2">{{ $service->t('name') }}</h1>
      <p class="lede">{{ $service->t('short_description') }}</p>
    </div>
    <div class="svc-panel is-active">
      @if ($media)<div class="svc-panel__media"><x-site.picture :asset="$media" :alt-override="$service->t('media_alt_override')" :class="$service->media_class" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" /></div>@endif
      <div class="scope">
        <ul class="scope__list">@foreach ((array) $service->t('scope_items') as $j => $item)<li data-i="{{ $j }}">{{ $item }}</li>@endforeach</ul>
        @if (filled($service->t('body')))<div>{!! \App\Support\HtmlSanitizer::clean((string) $service->t('body')) !!}</div>@endif
        <a class="btn btn--outline" href="{{ url('/') }}#project-enquiry">{{ $service->enquireLabel() }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
