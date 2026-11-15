@extends('site.layouts.app', ['preloadHero' => false])
{{-- /blog/{slug} (optional M12, track J): one published post (or its preview). Reuses the site CSS. --}}

@section('main')
<article id="post-{{ $post->slug }}" class="sec g-white" data-ground="light" data-navground="white">
  <div class="container">
    <p class="sheet draft"><a class="tlink rt-underline" href="{{ url('/blog') }}">Blog</a>@if ($post->category) · {{ $post->category->getTranslation('name', app()->getLocale()) }}@endif</p>
    <h1 class="h2">{{ $post->t('title') }}</h1>
    <p class="draft">@if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d M Y') }}</time> · @endif{{ filled($post->author_name) ? $post->author_name : $vm->general->company_name }}</p>
@if ($post->cover)
    <x-site.picture :asset="$post->cover" :alt-override="$post->t('cover_alt_override')" loading="eager" decoding="async" sizes="(max-width: 900px) 100vw, 60vw" />
@endif
    <div class="lede">{!! \App\Support\HtmlSanitizer::clean((string) $post->t('body')) !!}</div>
    <p><a class="btn btn--primary" href="{{ url('/') }}#project-enquiry">{{ $vm->c('project-enquiry')['submit_label'] ?? $vm->general->company_name }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
  </div>
</article>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
