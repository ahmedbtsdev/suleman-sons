@extends('site.layouts.app', ['preloadHero' => false])
{{-- /review/{token} (6.12): customer review form, site layout, noindex. Server-rendered errors (works without JS). --}}

@php
    $err = fn (string $field): string => $errors->has($field)
        ? '<p class="err" role="alert"><svg aria-hidden="true"><use href="#i-err"/></svg><span>'.e($errors->first($field)).'</span></p>'
        : '';
@endphp

@section('main')
<section id="write-a-review" class="sec g-paper enq" data-ground="light" data-navground="light">
  <div class="container">
    <p class="sheet draft">{{ $vm->general->short_name }} · Review</p>
    <h1 class="h2">Share your experience</h1>
@if ($state === 'thanks')
    <p class="lede" role="status">{{ \App\Actions\Reviews\SubmitReview::THANK_YOU }}</p>
    <p><a class="btn btn--outline" href="{{ url('/') }}">{{ $vm->general->company_name }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
@elseif ($state !== 'ok')
    <p class="lede" role="alert">{{ $stateMessage }}</p>
    <p><a class="btn btn--outline" href="{{ url('/') }}">{{ $vm->general->company_name }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
@else
    <p class="lede">If you are happy to, write a few lines about building with us. We only publish reviews with your permission, and only after our team has checked them.</p>
    <form id="review-form" method="post" action="{{ route('site.review.store', ['token' => $token]) }}" novalidate>
      @csrf
      <div class="form-grid">
        <div class="field"><label for="rf-name">Name to show with your review</label><input class="input" id="rf-name" name="display_name" type="text" maxlength="120" autocomplete="name" placeholder="For example: Ahmed K." value="{{ old('display_name') }}" required>{!! $err('display_name') !!}</div>
        <div class="field"><label for="rf-city">City or area (optional)</label><input class="input" id="rf-city" name="city" type="text" maxlength="80" value="{{ old('city') }}">{!! $err('city') !!}</div>
        <div class="field"><label for="rf-rating">Rating (optional)</label><select class="input" id="rf-rating" name="rating"><option value="">Prefer not to rate</option>@foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected((string) old('rating') === (string) $n)>{{ $n }} / 5</option>@endforeach</select>{!! $err('rating') !!}</div>
        <div class="field full"><label for="rf-body">Your review</label><textarea class="input" id="rf-body" name="body" rows="6" maxlength="2000" required>{{ old('body') }}</textarea>{!! $err('body') !!}</div>
        <div class="field full" style="position:absolute;left:-9999px" aria-hidden="true"><label for="rf-website">Company website</label><input id="rf-website" name="company_website" type="text" tabindex="-1" autocomplete="off"></div>
        <div class="field full"><label for="rf-consent"><input id="rf-consent" name="consent" type="checkbox" value="1" @checked(old('consent')) required> I agree that Suleman Sons may publish this review on its website with the name and city above.</label>{!! $err('consent') !!}</div>
        <div class="full"><button class="btn btn--primary btn--block" type="submit">Send my review <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
      </div>
    </form>
@endif
  </div>
</section>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
