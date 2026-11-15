<!-- ===================== CONSTRUCTION PROCESS · SS-07 ===================== -->
<section id="construction-process" data-section="construction-process" class="sec g-green is-dark proc" data-ground="dark" data-navground="dark" data-draw>
  <div class="container">
    <div class="proc__head measure measure--full">
      <p class="sheet draft sheet--center">{{ $sheet }}</p>
      <h2 class="h2 rt-split">{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.construction-process.lede')>{{ $c['lede'] }}</p>
      <p class="proc__label draft">{{ $c['label'] }}</p>
    </div>
    <div class="tl">
      <svg class="tl__spine" viewBox="0 0 1000 2" preserveAspectRatio="none" aria-hidden="true"><line class="dl" pathLength="1" x1="0" y1="1" x2="1000" y2="1"/></svg>
      <span class="tl__vspine fx-up" aria-hidden="true"></span>
      <ol class="tl__ol" aria-label="{{ str_replace('{Count}', \App\Cms\HomeViewModel::numberWord($vm->steps->count(), true), $c['list_label'] ?? '{Count}-step construction process') }}">
@foreach ($vm->steps as $i => $step)
      <li class="tl__item" data-d="{{ 500 + 200 * $i }}"><span class="tl__node" aria-hidden="true"></span><div class="tl__lab"><span class="tl__num"><span>{{ $step->number_label }}</span></span><span class="tl__name">{{ $step->t('name') }}</span><span class="tl__txt">{{ $step->t('text') }}</span></div></li>
@endforeach
      </ol>
    </div>
    <div class="proc__end"><a class="btn btn--line-white" href="{{ $c['cta']['href'] }}">{{ $c['cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
  </div>
  <span class="proc__tail" aria-hidden="true"></span>
</section>
