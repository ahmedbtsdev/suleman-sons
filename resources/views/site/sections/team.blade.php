@php
    /** @var \App\Cms\HomeViewModel $vm */
    $members = $vm->team;
    $lead = $members->first();
    $others = $members->slice(1)->values();
    $suffix = $c['experience_suffix'] ?? 'years of experience';
    $initials = fn (string $name): string => collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    // Owner request 2026-12-08: direct Call / WhatsApp buttons for members with a public phone.
    $direct = fn ($m) => \App\Support\DirectContact::forMember($m);
    $always = \App\Support\SupportHours::isAlwaysOpen($vm->contact);
@endphp
@if ($lead)
@push('head')
<style>
.team__head{max-width:760px}
.team__head .lede{margin-inline:0}
.team__lead{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:var(--space-7);align-items:center;margin-top:var(--space-7)}
.team__photo{position:relative;border-radius:var(--radius-sheet);overflow:hidden;background:var(--paper-warm);aspect-ratio:4/5}
.team__photo img{width:100%;height:100%;object-fit:cover;display:block;transition:transform var(--dur-slow) var(--ease-enter)}
.team__photo:hover img{transform:scale(1.03)}
.team__photo::after{content:"";position:absolute;inset:0;border:1px solid rgba(255,255,255,.18);border-radius:inherit;pointer-events:none}
.team__ini{display:grid;place-items:center;width:100%;height:100%;font-size:64px;font-weight:500;letter-spacing:.04em;color:var(--gold-light);background:var(--green)}
.team__lead .team__photo{box-shadow:0 40px 70px -45px rgba(14,59,46,.65)}
.team__frame{position:relative}
.team__frame::before{content:"";position:absolute;inset:var(--space-5) calc(var(--space-5) * -1) calc(var(--space-5) * -1) var(--space-5);border:1px solid var(--gold);border-radius:var(--radius-sheet);z-index:0}
.team__frame .team__photo{z-index:1}
.team__badge{position:absolute;z-index:2;left:calc(var(--space-5) * -1);bottom:var(--space-6);display:grid;gap:2px;padding:var(--space-4) var(--space-5);background:var(--green);color:var(--white);border-radius:var(--radius-card);box-shadow:0 18px 40px -20px rgba(0,0,0,.55)}
.team__badge strong{font-size:40px;line-height:1;font-weight:500;color:var(--gold-light)}
.team__badge span{font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-dark-muted)}
.team__role{font-size:13px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-deep)}
.team__lead h3{font-size:var(--fs-statement);line-height:1.08;letter-spacing:-.02em;font-weight:500;color:var(--ink-head);margin-top:var(--space-3)}
.team__bio{margin-top:var(--space-5);color:var(--ink-body);font-size:var(--fs-body);line-height:1.65;max-width:60ch}
.team__bio p+p{margin-top:var(--space-4)}
.team__quote{margin-top:var(--space-6);padding-left:var(--space-5);border-left:2px solid var(--gold);font-size:19px;line-height:1.5;color:var(--ink-head);font-style:italic;max-width:52ch}
.team__lead .btn{margin-top:var(--space-6)}
.team__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--space-6);margin-top:var(--space-8)}
.team__card{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,3fr);gap:var(--space-5);align-items:center;padding:var(--space-5);background:var(--paper);border:1px solid var(--line-light);border-radius:var(--radius-sheet);transition:border-color var(--dur-fast) var(--ease-state),transform var(--dur-fast) var(--ease-state),box-shadow var(--dur-fast)}
.team__card:hover{border-color:var(--gold);transform:translateY(-3px);box-shadow:0 24px 50px -36px rgba(14,59,46,.55)}
.team__card h3{font-size:24px;line-height:1.15;font-weight:500;color:var(--ink-head);margin-top:var(--space-2)}
.team__card .team__bio{font-size:15px;margin-top:var(--space-3)}
.team__years{display:inline-flex;align-items:baseline;gap:var(--space-2);margin-top:var(--space-4);padding:6px var(--space-3);border:1px solid var(--line-row);border-radius:var(--radius-round);font-size:13px;color:var(--ink-muted)}
.team__years strong{font-size:16px;font-weight:600;color:var(--green)}
.team__direct{position:relative;margin-top:var(--space-6);padding:var(--space-5);background:linear-gradient(135deg,var(--green) 0%,var(--green-deep) 100%);color:var(--white);border-radius:var(--radius-sheet);box-shadow:0 30px 60px -40px rgba(14,59,46,.9);overflow:hidden;max-width:620px}
.team__direct::after{content:"";position:absolute;right:-60px;top:-60px;width:200px;height:200px;border-radius:50%;border:1px solid rgba(216,187,130,.25);box-shadow:0 0 0 30px rgba(216,187,130,.05);pointer-events:none}
.team__direct-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:500;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-light)}
.team__direct h4{margin-top:var(--space-2);font-size:clamp(22px,2.2vw,28px);line-height:1.15;font-weight:500;color:var(--white)}
.team__direct p{margin-top:var(--space-2);font-size:15px;color:var(--ink-dark-muted);max-width:46ch}
.team__direct-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:var(--space-3);margin-top:var(--space-5)}
.team__cta{display:flex;flex-wrap:wrap;gap:var(--space-2);margin-top:var(--space-4)}
.team__cta .cta-btn--call{background:var(--white);color:var(--green);border-color:var(--line-row);box-shadow:none}
.team__cta .cta-btn--call:hover{border-color:var(--green);background:var(--white)}
@media (max-width:1100px){.team__card{grid-template-columns:1fr}.team__card .team__photo{max-width:320px}}
@media (max-width:900px){
  .team__lead{grid-template-columns:1fr;gap:var(--space-7)}
  .team__frame{max-width:420px;margin-inline:auto var(--space-5)}
  .team__grid{grid-template-columns:1fr;margin-top:var(--space-7)}
  .team__card{grid-template-columns:minmax(0,2fr) minmax(0,3fr)}
  .team__card .team__photo{max-width:none}
}
@media (max-width:600px){
  .team__badge{left:var(--space-3);bottom:var(--space-3);padding:var(--space-3) var(--space-4)}
  .team__badge strong{font-size:32px}
  .team__card{grid-template-columns:1fr}
  .team__direct{padding:var(--space-5) var(--space-4)}
  .team__direct-actions .cta-btn{flex:1 1 100%}
}
</style>
@endpush
<!-- ===================== OUR TEAM · SS-02 ===================== -->
<section id="our-team" data-section="our-team" class="sec g-white team" data-ground="light" data-navground="white">
  <div class="container">
    <div class="team__head">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.our-team.heading')>{{ $c['heading'] }}</h2>
      @if (filled($c['lede'] ?? null))<p class="lede"@cms('sections.our-team.lede')>{{ $c['lede'] }}</p>@endif
    </div>

    <div class="team__lead" data-reveal="blur">
      <div class="team__frame">
        <div class="team__photo">
          @if ($photo = $vm->asset($lead->photo_media_asset_id))
          <x-site.picture :asset="$photo" :alt-override="$lead->name.', '.$lead->t('role_title')" sizes="(max-width: 900px) 90vw, 40vw" loading="lazy" width="800" height="1000" />
          @else
          <span class="team__ini" aria-hidden="true">{{ $initials($lead->name) }}</span>
          @endif
        </div>
        @if ($lead->experience_years)
        <div class="team__badge"><strong>{{ $lead->experience_years }}+</strong><span>{{ $suffix }}</span></div>
        @endif
      </div>
      <div>
        <p class="team__role">{{ $lead->t('role_title') }}</p>
        <h3>{{ $lead->name }}</h3>
        @php $paras = array_values(array_filter(preg_split('/\R{2,}/', trim((string) $lead->t('bio'))) ?: [])); @endphp
        @if ($paras !== [])
        <div class="team__bio">@foreach ($paras as $para)<p>{{ $para }}</p>@endforeach</div>
        @endif
        @if ($dc = $direct($lead))
        @php $firstName = \Illuminate\Support\Str::before($lead->name, ' ') ?: $lead->name; @endphp
        <div class="team__direct" data-direct-contact>
          <p class="team__direct-eyebrow">@if ($always)<i class="ss-live" aria-hidden="true"></i>Direct line · 24/7 @else Direct line @endif</p>
          <h4>{{ \App\Support\DirectContact::isCeo($lead) ? 'Talk directly to our CEO' : 'Talk directly to '.$firstName }}</h4>
          <p>Speak with {{ $lead->name }} about your plot, design or budget — no middlemen.</p>
          <div class="team__direct-actions">
            <a class="cta-btn cta-btn--light cta-ring" href="{{ $dc['tel'] }}">@include('site.partials.cta-icon', ['i' => 'phone'])Call <span class="cta-btn__num">{{ $dc['pretty'] }}</span></a>
            @if ($dc['whatsapp'])<a class="cta-btn cta-btn--wa" href="{{ $dc['whatsapp'] }}" target="_blank" rel="noopener">@include('site.partials.cta-icon', ['i' => 'wa'])WhatsApp {{ $firstName }}</a>@endif
          </div>
        </div>
        @endif
        @if (filled($c['button_cta']['label'] ?? null))
        <a class="btn btn--primary" href="{{ $c['button_cta']['href'] ?? '#project-enquiry' }}">{{ $c['button_cta']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
        @endif
      </div>
    </div>

    @if ($others->isNotEmpty())
    <div class="team__grid">
      @foreach ($others as $i => $member)
      <article class="team__card fx" data-d="{{ 150 * $i }}">
        <div class="team__photo">
          @if ($photo = $vm->asset($member->photo_media_asset_id))
          <x-site.picture :asset="$photo" :alt-override="$member->name.', '.$member->t('role_title')" sizes="(max-width: 600px) 90vw, (max-width: 1100px) 45vw, 20vw" loading="lazy" width="800" height="1000" />
          @else
          <span class="team__ini" aria-hidden="true">{{ $initials($member->name) }}</span>
          @endif
        </div>
        <div>
          <p class="team__role">{{ $member->t('role_title') }}</p>
          <h3>{{ $member->name }}</h3>
          @if (filled($member->t('bio')))<p class="team__bio">{{ $member->t('bio') }}</p>@endif
          @if ($member->experience_years)<p class="team__years"><strong>{{ $member->experience_years }}+</strong> {{ $suffix }}</p>@endif
          @if ($dc = $direct($member))
          <div class="team__cta" data-direct-contact>
            <a class="cta-btn cta-btn--sm cta-btn--call" href="{{ $dc['tel'] }}" aria-label="Call {{ $member->name }}, {{ $dc['pretty'] }}">@include('site.partials.cta-icon', ['i' => 'phone'])Call</a>
            @if ($dc['whatsapp'])<a class="cta-btn cta-btn--sm cta-btn--wa" href="{{ $dc['whatsapp'] }}" target="_blank" rel="noopener" aria-label="WhatsApp {{ $member->name }}">@include('site.partials.cta-icon', ['i' => 'wa'])WhatsApp</a>@endif
          </div>
          @endif
        </div>
      </article>
      @endforeach
    </div>
    @endif
  </div>
</section>
@endif
