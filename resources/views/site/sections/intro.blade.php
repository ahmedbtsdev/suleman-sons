<!-- ===================== COMPANY INTRODUCTION · SS-01 ===================== -->
<section id="company-introduction" data-section="company-introduction" class="sec g-white intro" data-ground="light" data-navground="white">
  <div class="container intro__grid" data-stack>
    <figure class="intro__media" data-draw>
      <div class="aperture"><x-site.picture class="intro__img" :asset="$vm->asset($c['media'] ?? null)" :alt-override="$c['media_alt'] ?? null" width="1200" height="900" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 50vw" /></div>
      <figcaption class="intro__cap draft fx" data-d="900">@foreach ($c['caption_steps'] ?? [] as $i => $step)@if ($i > 0) <b>→</b> @endif{{ $step }}@endforeach</figcaption>
    </figure>
    <div class="intro__panel" data-reveal="right" data-draw>
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="statement"@cms('sections.company-introduction.statement')>{{ $c['statement'] }}</h2>
      <span class="hair hair--gold fx-x" data-d="500" aria-hidden="true"></span>
      <p class="fx" data-d="700">{{ $c['body'] }}</p>
      <ul class="svc-index" aria-label="{{ str_replace('{count}', \App\Cms\HomeViewModel::numberWord($vm->services->count()), $c['services_list_label'] ?? 'Our {count} services') }}">
@foreach ($vm->services as $i => $service)
        <li class="fx" data-d="{{ 800 + 90 * $i }}"><a href="#construction-services" data-service="{{ $i }}" class="rt-underline">{{ $service->t('name') }}</a></li>
@endforeach
      </ul>
    </div>
  </div>
</section>
