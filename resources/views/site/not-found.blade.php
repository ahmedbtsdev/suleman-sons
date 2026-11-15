@extends('site.layouts.app', ['preloadHero' => false, 'jsonLd' => null, 'meta' => \App\Services\Seo\SeoResolver::for(null, app()->getLocale(), ['title' => 'Page not found', 'description' => 'The page you are looking for does not exist or has moved.', 'path' => '/', 'noindex' => true])])
{{-- 404 in the site layout (errors/404.blade.php). noindex, no structured data. --}}

@section('main')
<section id="page-not-found" class="sec g-white" data-ground="light" data-navground="white">
  <div class="container">
    <p class="sheet draft">404</p>
    <h1 class="h2">Page not found</h1>
    <p class="lede">The page you are looking for does not exist or has moved.</p>
    <p><a class="btn btn--primary" href="{{ url('/') }}">{{ $vm->general->company_name }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
