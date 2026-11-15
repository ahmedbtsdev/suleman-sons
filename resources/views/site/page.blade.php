@extends('site.layouts.app', ['preloadHero' => false])
{{-- Legal / generic page template (13.7): published pages only. --}}

@section('main')
<section id="page-{{ $page->slug }}" class="sec g-white" data-ground="light" data-navground="white">
  <div class="container">
    <p class="sheet draft">{{ $vm->general->short_name }}</p>
    <h1 class="h2">{{ $page->t('title') }}</h1>
    <div class="lede">{!! \App\Support\HtmlSanitizer::clean((string) $page->t('body')) !!}</div>
    <p><a class="tlink rt-underline" href="{{ url('/') }}">{{ $vm->general->company_name }}</a></p>
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
