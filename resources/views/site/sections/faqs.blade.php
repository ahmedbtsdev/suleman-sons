@php
    // FAQ ids are 1-based across both columns; stagger: column 1 = 0,160,320,480; column 2 = 80,240,400,560 (13.1 step 4).
    $n = 0;
@endphp
<!-- ===================== FAQS · SS-12 ===================== -->
<section id="faqs" data-section="faqs" class="sec g-paper grain faq" data-ground="light" data-navground="light" data-draw>
  <div class="container">
    <div class="faq__head measure measure--full">
      <p class="sheet draft sheet--center">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.faqs.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.faqs.lede')>{{ $c['lede'] }}</p>
    </div>
    <div class="faq__cols">
@foreach ($vm->faqColumns as $col => $faqs)
@continue($faqs->isEmpty())
      <div class="faq__col" data-faqcol>
@foreach ($faqs as $j => $faq)
@php $n++; @endphp
        <div class="qa fx is-open" data-d="{{ ($col === 1 ? 0 : 80) + 160 * $j }}"><h3><button class="qa__q" type="button" aria-expanded="true" aria-controls="qa-{{ $n }}" id="qq-{{ $n }}"><span class="draft">{{ $faq->number_label }}</span><span{!! \App\Services\StaticExport\ExportMode::attr('faqs.'.($n - 1).'.question') !!}>{{ $faq->t('question') }}</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 10 L17 10"/><path class="pv" d="M10 3 L10 17"/></svg></button></h3><div class="qa__a" id="qa-{{ $n }}" role="region" aria-labelledby="qq-{{ $n }}"><div{!! \App\Services\StaticExport\ExportMode::attr('faqs.'.($n - 1).'.answer_html', true) !!}>{!! \App\Support\HtmlSanitizer::clean((string) $faq->t('answer')) !!}</div></div></div>
@endforeach
      </div>
@endforeach
    </div>
  </div>
</section>
