@extends('site.layouts.app', ['preloadHero' => false])
{{-- /blog (optional M12, track J): published posts only, newest first. Reuses the site CSS (no new styles). --}}

@section('main')
<section id="blog" class="sec g-white" data-ground="light" data-navground="white">
  <div class="container">
    <p class="sheet draft">{{ $vm->general->short_name }}</p>
    <h1 class="h2">{{ $category !== null ? $category->getTranslation('name', app()->getLocale()) : 'Blog' }}</h1>
@if ($category !== null && filled($category->getTranslation('description', app()->getLocale())))
    <p class="lede">{{ $category->getTranslation('description', app()->getLocale()) }}</p>
@endif
@if ($categories->count() > 1)
    <p>@if ($category !== null)<a class="tlink rt-underline" href="{{ url('/blog') }}">All posts</a> · @endif @foreach ($categories as $cat)@if ($category === null || $cat->id !== $category->id)<a class="tlink rt-underline" href="{{ url('/blog') }}?category={{ $cat->slug }}">{{ $cat->getTranslation('name', app()->getLocale()) }}</a>@if (! $loop->last) · @endif @endif @endforeach</p>
@endif
@foreach ($posts as $post)
    <article>
@if ($post->cover)
      <a href="{{ url((string) $post->publicPath()) }}"><x-site.picture :asset="$post->cover" :alt-override="$post->t('cover_alt_override')" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" /></a>
@endif
      <p class="draft">@if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d M Y') }}</time>@endif @if ($post->category) · {{ $post->category->getTranslation('name', app()->getLocale()) }}@endif</p>
      <h2><a class="tlink rt-underline" href="{{ url((string) $post->publicPath()) }}">{{ $post->t('title') }}</a></h2>
@if (filled($post->t('summary')))
      <p class="lede">{{ $post->t('summary') }}</p>
@endif
    </article>
@endforeach
    <p><a class="tlink rt-underline" href="{{ url('/') }}">{{ $vm->general->company_name }}</a></p>
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
