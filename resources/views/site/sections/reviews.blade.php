@php
    // 6.12 / M12: the section mode decides what shows. With no publishable review, "reviews" and "both" fall back to
    // the company's commitments (HomeViewModel::resolveReviewsMode), so the default output is exactly the Phase-1 page.
    $mode = $vm->reviewsMode;
    $cards = collect();
    if ($mode !== 'commitments') {
        foreach ($vm->reviews as $review) {
            $cards->push(['quote' => $review->text(), 'cite' => $review->byline(), 'sample' => false]);
        }
    }
    if ($mode !== 'reviews') {
        foreach ($vm->commitments as $item) {
            $cards->push(['quote' => $item->t('quote'), 'cite' => $item->t('signature'), 'sample' => true]);
        }
    }
    $noun = $mode === 'commitments' ? 'commitment' : 'review';
    $items = $cards;
@endphp
<!-- ===================== CUSTOMER REVIEWS · SS-10 ===================== -->
<section id="customer-reviews" data-section="customer-reviews" class="sec g-paper rev" data-ground="light" data-navground="light" data-draw>
  <div class="container rev__grid">
    <div class="rev__intro" data-reveal="left">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.customer-reviews.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.customer-reviews.lede')>{{ $c['lede'] }}</p>
      <a class="btn btn--primary" href="{{ $c['cta']['href'] }}">{{ $c['cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
@if ($items->isNotEmpty())
    <div class="rev__stagewrap" data-stack>
      <div class="rev__wash" aria-hidden="true"></div>
@if ($mode === 'commitments')
      <!-- REVIEWS: every card carries data-sample="true". These are the company's own commitments, signed "Suleman Sons",
           not customer words. Genuine customer reviews, with the client's approval, can replace these cards later. -->
@else
      <!-- REVIEWS: verified customer reviews (approved, with consent, 6.12); company commitment cards stay marked as samples. -->
@endif
      <div class="stack" id="stack" aria-roledescription="carousel" aria-label="{{ $mode === 'commitments' ? 'Our commitments' : 'Customer reviews' }}">
@foreach ($items as $i => $item)
        <figure class="sheetq{{ $i === 0 ? ' is-active' : '' }}" data-slide data-pos="{{ $i }}" id="rv-{{ $i }}" role="tabpanel" aria-labelledby="rvt-{{ $i }}"@if ($item['sample']) data-sample="true"@endif><span class="qmark" aria-hidden="true">“</span><blockquote><p>{{ $item['quote'] }}</p></blockquote><span class="hair" aria-hidden="true"></span><figcaption><cite class="draft">{{ $item['cite'] }}</cite></figcaption></figure>
@endforeach
      </div>
      <div class="rev__ctrl">
        <button class="btn btn--outline" type="button" id="rv-prev" aria-label="Previous {{ $noun }}"><svg class="btn__arrow btn__arrow--flip" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        <div class="ticks" role="tablist" aria-label="Choose a {{ $noun }}">
@foreach ($items as $i => $item)
          <button role="tab" id="rvt-{{ $i }}" aria-controls="rv-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ ucfirst($noun) }} {{ $i + 1 }}" data-dot @if ($i > 0) tabindex="-1"@endif><i></i></button>
@endforeach
        </div>
        <button class="btn btn--outline" type="button" id="rv-next" aria-label="Next {{ $noun }}"><svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        <button class="btn btn--outline rv-pause" type="button" id="rv-pause" aria-pressed="false" aria-label="Pause {{ $noun }}s"><svg viewBox="0 0 16 16" aria-hidden="true"><path class="i-pause" d="M5 3v10M11 3v10" fill="none" stroke="currentColor" stroke-width="1.75"/><path class="i-play" d="M5 3l8 5-8 5z" fill="currentColor"/></svg></button>
      </div>
    </div>
@endif
  </div>
</section>
