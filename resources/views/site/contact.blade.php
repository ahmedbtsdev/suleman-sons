@extends('site.layouts.app', ['preloadHero' => false])
{{-- Contact page (template "contact"): contact details from Settings, map, and the short quotation request form.
     The form reuses site.js's enquiry handler (same element ids) and posts to /api/v1/enquiries with source=contact_page. --}}
@php
    /** @var \App\Cms\HomeViewModel $vm */
    $e = $vm->c('project-enquiry') ?? [];
    $fl = $e['form_labels'] ?? [];
    $types = $e['form_options']['project_types'] ?? \App\Http\Requests\Api\V1\StoreEnquiryRequest::PROJECT_TYPES;
    $err = '<p class="err" hidden><svg aria-hidden="true"><use href="#i-err"/></svg><span></span></p>';

    $general = $vm->general;
    $contact = $vm->contact;
    $phones = collect($contact->phones ?? [])->filter(fn ($p) => ($p['show_on_site'] ?? true) && filled($p['number_e164'] ?? null))->values();
    $emails = collect($contact->emails ?? [])->filter(fn ($m) => ($m['show_on_site'] ?? true) && filled($m['address'] ?? null))->values();
    if ($emails->isEmpty() && filled($contact->enquiry_inbox)) {
        $emails = collect([['label' => 'Enquiries', 'address' => $contact->enquiry_inbox]]);
    }
    $wa = preg_replace('/\D/', '', (string) $contact->whatsapp_number_e164);
    $waHref = $wa !== '' ? 'https://wa.me/'.$wa.'?text='.rawurlencode($contact->whatsapp_default_message ?: 'Project enquiry for Suleman Sons') : null;
    $prettyPhone = fn (string $e164): string => \App\Support\Offices::prettyPhone($e164);
    $firstPhone = $phones->first();

    // Office locations (Settings → General → offices): Master City and Royal Palm City, Gujranwala.
    $offices = \App\Support\Offices::all($general);
    if ($offices === []) {
        $fallback = trim($general->city.', '.$general->province, ', ');
        $offices = [['name' => $general->city, 'address' => $fallback, 'embed' => 'https://www.google.com/maps?q='.rawurlencode($fallback).'&output=embed', 'link' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($fallback)]];
    }
    $addressText = count($offices) > 1
        ? implode(' · ', array_column($offices, 'name')).', '.$general->city
        : $offices[0]['address'];

    $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
    $hours = collect($contact->business_hours ?? [])->filter(fn ($h) => isset($days[$h['day'] ?? '']))->values();
    $time = fn (?string $t): string => $t ? \Illuminate\Support\Carbon::parse($t)->format('g:i A') : '';
    $always = \App\Support\SupportHours::isAlwaysOpen($contact);

    // "Talk directly to our CEO" (owner request 2026-12-08): only while the CEO has a public phone.
    $ceo = \App\Support\DirectContact::ceo($vm->team);
    $ceoDc = $ceo ? \App\Support\DirectContact::forMember($ceo) : null;
    $ceoFirst = $ceo ? (\Illuminate\Support\Str::before($ceo->name, ' ') ?: $ceo->name) : '';

    $faqs = collect($vm->faqColumns)->flatten(1)->take(4);
    $intro = trim(strip_tags((string) $page->t('body'))) !== '' ? \App\Support\HtmlSanitizer::clean((string) $page->t('body')) : null;
@endphp

@push('head')
<style>
.ct-hero{padding-block:calc(var(--sec-pad) + var(--space-8)) var(--sec-pad)}
.ct-hero__grid{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:var(--space-7);align-items:center}
.ct-hero h1{font-size:var(--fs-display);line-height:1.02;letter-spacing:-.025em;font-weight:500;color:var(--ink-dark-head)}
.ct-hero h1 em{font-style:normal;color:var(--gold-light)}
.ct-hero .lede{margin-inline:0;color:var(--ink-dark-body);font-size:var(--fs-body)}
.ct-hero .lede p+p{margin-top:var(--space-3)}
.ct-actions{display:flex;flex-wrap:wrap;gap:var(--space-3);margin-top:var(--space-6)}
.ct-actions .btn{margin-top:0}
.ct-actions .cta-btn{min-height:56px}
.ct-btn-gold{background:var(--gold);color:var(--green-deep)}
.ct-live{display:inline-flex;align-items:center;gap:10px;margin-bottom:var(--space-5);padding:7px 16px 7px 13px;border-radius:999px;background:rgba(43,216,115,.1);border:1px solid rgba(43,216,115,.35);color:var(--white);font-size:14px;font-weight:500;letter-spacing:.02em;animation:ct-rise .7s .1s cubic-bezier(.2,.8,.2,1) both}
.ct-live b{font-weight:600;color:#7CF0AE}
.ct-card .ct-247{display:flex;align-items:center;gap:10px;margin-top:var(--space-2);font-size:17px;color:var(--ink-head)}
.ct-247 .ss-live{background:#1FAF5A;box-shadow:0 0 0 3px rgba(31,175,90,.15)}
.ct-247 .ss-live::after{background:#1FAF5A}
.ct-247 strong{font-weight:600;color:var(--green)}

.ct-ceo{padding-block:var(--space-8)}
.ct-ceo__card{position:relative;display:grid;grid-template-columns:200px minmax(0,1fr) auto;gap:var(--space-6);align-items:center;padding:var(--space-6);background:linear-gradient(135deg,var(--green) 0%,var(--green-deep) 100%);color:var(--white);border-radius:var(--radius-sheet);box-shadow:0 40px 80px -50px rgba(14,59,46,.95);overflow:hidden;animation:ct-rise .8s cubic-bezier(.2,.8,.2,1) both}
.ct-ceo__card::before{content:"";position:absolute;left:-80px;bottom:-120px;width:320px;height:320px;border-radius:50%;border:1px solid rgba(216,187,130,.2);box-shadow:0 0 0 40px rgba(216,187,130,.04),0 0 0 80px rgba(216,187,130,.03);pointer-events:none}
.ct-ceo__photo{position:relative;width:200px;aspect-ratio:4/5;border-radius:var(--radius-card);overflow:hidden;background:var(--green-structure);box-shadow:0 0 0 1px rgba(216,187,130,.45),0 24px 50px -24px rgba(0,0,0,.7)}
.ct-ceo__photo img{width:100%;height:100%;object-fit:cover;display:block;transition:transform var(--dur-slow) var(--ease-enter)}
.ct-ceo__card:hover .ct-ceo__photo img{transform:scale(1.04)}
.ct-ceo__ini{display:grid;place-items:center;width:100%;height:100%;font-size:56px;font-weight:500;color:var(--gold-light)}
.ct-ceo__yrs{position:absolute;left:8px;bottom:8px;padding:4px 10px;border-radius:999px;background:var(--gold);color:var(--green-deep);font-size:12.5px;font-weight:600}
.ct-ceo__eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12.5px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-light)}
.ct-ceo h2{margin-top:var(--space-2);font-size:clamp(28px,3vw,40px);line-height:1.08;letter-spacing:-.015em;font-weight:500;color:var(--white)}
.ct-ceo__role{margin-top:var(--space-2);font-size:15px;color:var(--ink-dark-muted)}
.ct-ceo__role strong{color:var(--white);font-weight:500}
.ct-ceo__text{margin-top:var(--space-3);max-width:52ch;color:var(--ink-dark-body);font-size:16px;line-height:1.6}
.ct-ceo__actions{position:relative;z-index:1;display:grid;gap:var(--space-3);min-width:250px}
.ct-ceo__actions .cta-btn{min-height:56px}
.ct-ceo__actions small{display:flex;align-items:center;justify-content:center;gap:8px;font-size:13px;color:var(--ink-dark-muted)}
.ct-hero__art svg{width:100%;height:auto;max-width:460px;margin-inline:auto;display:block}
.ct-hero__art .ln{fill:none;stroke:var(--gold-light);stroke-width:1.4;stroke-linecap:round;stroke-linejoin:round}
.ct-hero__art .ln--soft{stroke:rgba(216,187,130,.35)}
.ct-hero__art .ln--white{stroke:rgba(255,255,255,.8)}
.ct-strip{display:flex;flex-wrap:wrap;gap:var(--space-3) var(--space-6);margin-top:var(--space-7);padding-top:var(--space-5);border-top:1px solid var(--line-dark-strong);color:var(--ink-dark-muted);font-size:var(--fs-small)}
.ct-strip span{display:inline-flex;align-items:center;gap:var(--space-2)}
.ct-strip svg{width:16px;height:16px;stroke:var(--gold-light);fill:none;stroke-width:1.8}

.ct-info__grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:var(--space-6);align-items:stretch}
.ct-cards{display:grid;gap:var(--space-4);align-content:start}
.ct-card{display:grid;grid-template-columns:48px 1fr;gap:var(--space-4);align-items:start;padding:var(--space-5);background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius-card);transition:border-color var(--dur-fast) var(--ease-state),transform var(--dur-fast) var(--ease-state),box-shadow var(--dur-fast)}
.ct-card:hover{border-color:var(--gold);transform:translateY(-2px);box-shadow:0 10px 30px -18px rgba(14,59,46,.45)}
.ct-ico{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;background:var(--green);color:var(--gold-light)}
.ct-ico svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.ct-card h3{font-size:13px;font-weight:500;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-deep)}
.ct-card p,.ct-card a{display:block;margin-top:var(--space-1);font-size:17px;color:var(--ink-head);text-decoration:none;overflow-wrap:anywhere}
.ct-card a:hover{color:var(--green-hover);text-decoration:underline;text-decoration-color:var(--gold)}
.ct-card small{display:block;margin-top:var(--space-1);font-size:14px;color:var(--ink-muted)}
.ct-hours{display:grid;grid-template-columns:auto 1fr;gap:2px var(--space-4);margin-top:var(--space-2);font-size:15px;color:var(--ink-body)}
.ct-oline{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:0 var(--space-3)}
.ct-oline+.ct-oline{margin-top:var(--space-2);padding-top:var(--space-2);border-top:1px dashed var(--line-row)}
.ct-card .ct-oline a{font-size:14px;color:var(--green);white-space:nowrap}

.ct-offices{display:flex;flex-direction:column;gap:var(--space-4);min-width:0}
.ct-otabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:var(--space-3)}
.ct-otab{position:relative;display:grid;grid-template-columns:44px 1fr;gap:var(--space-3);align-items:center;text-align:left;padding:var(--space-4);background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius-card);cursor:pointer;font:inherit;color:inherit;overflow:hidden;transition:border-color .25s ease,box-shadow .25s ease,transform .25s ease;animation:ct-rise .7s var(--d,0ms) cubic-bezier(.2,.8,.2,1) both}
.ct-otab::after{content:"";position:absolute;left:0;bottom:0;height:3px;width:100%;background:linear-gradient(90deg,var(--gold),var(--gold-light));transform:scaleX(0);transform-origin:left;transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.ct-otab:hover{transform:translateY(-2px);box-shadow:0 12px 30px -20px rgba(14,59,46,.5)}
.ct-otab[aria-selected="true"]{border-color:var(--gold);box-shadow:0 16px 36px -22px rgba(14,59,46,.6)}
.ct-otab[aria-selected="true"]::after{transform:scaleX(1)}
.ct-otab:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
.ct-otab__pin{position:relative;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:var(--paper-warm);color:var(--green);transition:background .25s ease,color .25s ease}
.ct-otab__pin svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ct-otab__pin::before{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--gold);opacity:0}
.ct-otab[aria-selected="true"] .ct-otab__pin{background:var(--green);color:var(--gold-light)}
.ct-otab[aria-selected="true"] .ct-otab__pin svg{animation:ct-bounce 1.8s ease-in-out infinite}
.ct-otab[aria-selected="true"] .ct-otab__pin::before{animation:ct-ping 1.8s ease-out infinite}
.ct-otab__txt small{display:block;font-size:11.5px;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-deep)}
.ct-otab__txt strong{display:block;font-size:18px;font-weight:500;color:var(--ink-head);line-height:1.25}
.ct-otab__txt span{display:block;font-size:13.5px;color:var(--ink-muted)}
.ct-map{position:relative;flex:1;min-height:420px;border-radius:var(--radius-sheet);overflow:hidden;border:1px solid var(--line-row);background:var(--paper-warm)}
.ct-map__pane{position:absolute;inset:0}
.ct-map__pane.is-on{animation:ct-mapin .6s cubic-bezier(.2,.8,.2,1) both}
.ct-map iframe{position:absolute;inset:0;width:100%;height:100%;border:0;filter:grayscale(.25) contrast(1.05)}
.ct-map__radar{position:absolute;left:50%;top:50%;width:0;height:0;pointer-events:none;z-index:2}
.ct-map__radar i{position:absolute;left:-60px;top:-60px;width:120px;height:120px;border-radius:50%;border:2px solid var(--gold);opacity:0}
.ct-map.is-moving .ct-map__radar i{animation:ct-radar 1.1s ease-out both}
.ct-map.is-moving .ct-map__radar i+i{animation-delay:.25s}
@keyframes ct-rise{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:none}}
@keyframes ct-bounce{0%,100%{transform:translateY(0)}40%{transform:translateY(-4px)}60%{transform:translateY(-1px)}}
@keyframes ct-ping{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.6);opacity:0}}
@keyframes ct-mapin{from{opacity:0;transform:scale(1.04)}to{opacity:1;transform:none}}
@keyframes ct-radar{0%{transform:scale(.2);opacity:.9}100%{transform:scale(1.6);opacity:0}}
@media (prefers-reduced-motion:reduce){.ct-otab,.ct-map__pane.is-on,.ct-live,.ct-ceo__card{animation:none}.ct-ceo__photo img{transition:none}.ct-otab__pin svg,.ct-otab__pin::before,.ct-map.is-moving .ct-map__radar i{animation:none!important}}
.ct-map__tag{position:absolute;left:var(--space-4);bottom:var(--space-4);right:var(--space-4);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:var(--space-3);padding:var(--space-4) var(--space-5);background:var(--green);color:var(--white);border-radius:var(--radius-card);box-shadow:0 18px 40px -20px rgba(0,0,0,.6)}
.ct-map__tag strong{display:block;font-weight:500;font-size:16px}
.ct-map__tag span{font-size:14px;color:var(--ink-dark-muted)}
.ct-map__tag a{color:var(--gold-light);font-weight:500;text-decoration:none;white-space:nowrap}
.ct-map__tag a:hover{text-decoration:underline}

.ct-q__grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:var(--space-7);align-items:start}
.ct-q .lede{margin-inline:0}
.ct-panel{background:var(--paper);border:1px solid var(--sage, var(--line-row));border-top:4px solid var(--gold);border-radius:var(--radius-card);padding:var(--space-6);box-shadow:0 30px 60px -40px rgba(14,59,46,.5)}
.ct-panel__head{display:flex;justify-content:space-between;align-items:baseline;gap:var(--space-3);margin-bottom:var(--space-5);padding-bottom:var(--space-4);border-bottom:1px dashed var(--line-row)}
.ct-panel__head h3{font-size:var(--fs-h3);font-weight:500;color:var(--ink-head)}
.ct-panel__head span{font-size:13px;color:var(--ink-muted)}
.ct-panel .fgrid > *{grid-column:auto}
.ct-panel .fgrid > .full{grid-column:1/-1}
.ct-panel .btn--block{width:100%;margin-top:var(--space-2)}
.ct-promise{display:flex;flex-wrap:wrap;gap:var(--space-2) var(--space-5);margin-top:var(--space-4);font-size:14px;color:var(--ink-muted)}
.ct-promise span{display:inline-flex;align-items:center;gap:var(--space-2)}
.ct-promise svg{width:14px;height:14px;stroke:var(--green);fill:none;stroke-width:2.2}

.ct-faq__grid{display:grid;grid-template-columns:minmax(0,4fr) minmax(0,8fr);gap:var(--space-7)}
.ct-faq details{border-bottom:1px solid var(--line-row);padding-block:var(--space-4)}
.ct-faq summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;gap:var(--space-4);font-size:18px;font-weight:500;color:var(--ink-head)}
.ct-faq summary::-webkit-details-marker{display:none}
.ct-faq summary::after{content:"+";color:var(--gold-deep);font-size:22px;line-height:1;transition:transform var(--dur-fast) var(--ease-state)}
.ct-faq details[open] summary::after{transform:rotate(45deg)}
.ct-faq details p{margin-top:var(--space-3);color:var(--ink-body);max-width:70ch}
.ct-cta{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:var(--space-5)}
.ct-cta h2{color:var(--ink-dark-head)}
.ct-cta p{color:var(--ink-dark-muted);margin-top:var(--space-2);max-width:56ch}
.ct-cta .btn{margin-top:0}

@media (max-width:900px){
  .ct-hero{padding-top:calc(var(--sec-pad) + var(--space-7))}
  .ct-hero__grid,.ct-info__grid,.ct-q__grid,.ct-faq__grid{grid-template-columns:1fr;gap:var(--space-6)}
  .ct-hero__art{display:none}
  .ct-map{min-height:340px}
  .ct-panel{padding:var(--space-5) var(--space-4)}
  .ct-ceo__card{grid-template-columns:140px minmax(0,1fr);gap:var(--space-5)}
  .ct-ceo__photo{width:140px}
  .ct-ceo__actions{grid-column:1/-1;grid-template-columns:1fr 1fr;min-width:0}
  .ct-ceo__actions small{grid-column:1/-1}
}
@media (max-width:600px){
  .ct-panel .fgrid{grid-template-columns:1fr}
  .ct-actions .btn,.ct-actions .cta-btn{flex:1 1 100%}
  .ct-ceo__card{grid-template-columns:96px minmax(0,1fr);gap:var(--space-4);padding:var(--space-5) var(--space-4)}
  .ct-ceo__photo{width:96px}
  .ct-ceo__ini{font-size:36px}
  .ct-ceo__yrs{display:none}
  .ct-ceo__body{display:contents}
  .ct-ceo__text{grid-column:1/-1;margin-top:0}
  .ct-ceo__actions{grid-template-columns:1fr}
  .ct-card{grid-template-columns:40px 1fr;padding:var(--space-4)}
  .ct-ico{width:40px;height:40px}
}
</style>
@endpush

@section('main')
{{-- 1. Hero --}}
<section id="contact" class="sec g-green is-dark ct-hero" data-ground="dark" data-navground="dark">
  <div class="container ct-hero__grid">
    <div>
      <p class="sheet draft">{{ $general->short_name }} · {{ $page->t('title') }}</p>
      @if ($always)<p class="ct-live"><i class="ss-live" aria-hidden="true"></i><span><b>Available 24/7</b> · Monday to Sunday</span></p>@endif
      <h1>Let’s talk about <em>your project</em>.</h1>
      <div class="lede">
        @if ($intro){!! $intro !!}@else<p>Planning a new house, a grey structure or a renovation in {{ $general->city }}? Call us, send a WhatsApp message, visit our office or request a quotation below. Our team will review your details and get back to you.</p>@endif
      </div>
      <div class="ct-actions">
        @if ($firstPhone)<a class="cta-btn cta-btn--light cta-ring" href="tel:{{ $firstPhone['number_e164'] }}">@include('site.partials.cta-icon', ['i' => 'phone'])Call <span class="cta-btn__num">{{ $prettyPhone($firstPhone['number_e164']) }}</span></a>@endif
        @if ($waHref)<a class="cta-btn cta-btn--wa" href="{{ $waHref }}" target="_blank" rel="noopener">@include('site.partials.cta-icon', ['i' => 'wa'])WhatsApp us</a>@endif
        <a @class(['btn', 'btn--line-light' => $firstPhone || $waHref, 'btn--primary ct-btn-gold' => ! $firstPhone && ! $waHref]) href="#quotation">Request a quotation <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </div>
      <div class="ct-strip">
        <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>{{ $addressText }}</span>
        <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Free consultation</span>
        <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Residential &amp; commercial</span>
      </div>
    </div>
    <div class="ct-hero__art" aria-hidden="true">
      <svg viewBox="0 0 420 360">
        <path class="ln ln--soft" d="M20 330H400M40 330V300M380 330V300"/>
        <path class="ln ln--soft" d="M60 60H360M60 60V40M360 60V40M60 50H360"/>
        <text x="210" y="36" fill="rgba(216,187,130,.6)" font-size="11" text-anchor="middle" letter-spacing="3">PLOT · FRONT ELEVATION</text>
        <path class="ln" d="M80 330V150L210 80L340 150V330"/>
        <path class="ln" d="M80 220H340"/>
        <path class="ln ln--white" d="M110 170H160V205H110ZM260 170H310V205H260ZM110 250H160V290H110ZM190 330V250H230V330"/>
        <path class="ln ln--soft" d="M260 250H310V290H260Z"/>
        <path class="ln" d="M60 150L210 70L360 150"/>
        <circle class="ln" cx="210" cy="130" r="12"/>
        <path class="ln ln--soft" d="M30 300H60M360 300H390M45 300V150M375 300V150"/>
      </svg>
    </div>
  </div>
</section>

{{-- 1b. Talk directly to our CEO (only while the CEO has a public phone) --}}
@if ($ceo && $ceoDc)
<section id="talk-to-ceo" class="sec g-white ct-ceo" data-ground="light" data-navground="white">
  <div class="container">
    <div class="ct-ceo__card">
      <div class="ct-ceo__photo">
        @if ($ceoPhoto = $vm->asset($ceo->photo_media_asset_id))
        <x-site.picture :asset="$ceoPhoto" :alt-override="$ceo->name.', '.$ceo->t('role_title')" sizes="(max-width: 600px) 96px, 200px" loading="lazy" width="400" height="500" />
        @else
        <span class="ct-ceo__ini" aria-hidden="true">{{ collect(preg_split('/\s+/', trim($ceo->name)) ?: [])->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') }}</span>
        @endif
        @if ($ceo->experience_years)<span class="ct-ceo__yrs">{{ $ceo->experience_years }}+ years</span>@endif
      </div>
      <div class="ct-ceo__body">
        <div>
          <p class="ct-ceo__eyebrow">@if ($always)<i class="ss-live" aria-hidden="true"></i>@endif{{ \App\Support\DirectContact::isCeo($ceo) ? 'Talk directly to our CEO' : 'Talk directly to '.$ceoFirst }}</p>
          <h2>{{ $ceo->name }}</h2>
          <p class="ct-ceo__role"><strong>{{ $ceo->t('role_title') }}</strong>@if ($ceo->experience_years) · {{ $ceo->experience_years }}+ years of experience @endif</p>
        </div>
        <p class="ct-ceo__text">Discuss your plot, design and budget with {{ $ceoFirst }} personally. No call centre, no middlemen: a straight answer from the person responsible for your project.</p>
      </div>
      <div class="ct-ceo__actions">
        <a class="cta-btn cta-btn--light cta-ring" href="{{ $ceoDc['tel'] }}">@include('site.partials.cta-icon', ['i' => 'phone'])Call <span class="cta-btn__num">{{ $ceoDc['pretty'] }}</span></a>
        @if ($ceoDc['whatsapp'])<a class="cta-btn cta-btn--wa" href="{{ $ceoDc['whatsapp'] }}" target="_blank" rel="noopener">@include('site.partials.cta-icon', ['i' => 'wa'])WhatsApp {{ $ceoFirst }}</a>@endif
        @if ($always)<small>Available 24/7 · Monday to Sunday</small>@endif
      </div>
    </div>
  </div>
</section>
@endif

{{-- 2. Contact details + map --}}
<section id="contact-details" class="sec g-paper ct-info" data-ground="light" data-navground="light">
  <div class="container">
    <p class="sheet draft">Get in touch</p>
    <h2 class="h2">Visit, call or message us</h2>
    <div class="ct-info__grid" style="margin-top:var(--space-6)">
      <div class="ct-cards">
        @foreach ($phones as $phone)
        <div class="ct-card"><span class="ct-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1"/></svg></span>
          <div><h3>{{ $phone['label'] ?? 'Phone' }}</h3><a href="tel:{{ $phone['number_e164'] }}">{{ $prettyPhone($phone['number_e164']) }}</a></div></div>
        @endforeach
        @if ($waHref)
        <div class="ct-card"><span class="ct-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7Z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1a4 4 0 0 1-2-2l1-1-1-2Z"/></svg></span>
          <div><h3>WhatsApp</h3><a href="{{ $waHref }}" target="_blank" rel="noopener">{{ $prettyPhone((string) $contact->whatsapp_number_e164) }}</a><small>Send photos or drawings of your plot</small></div></div>
        @endif
        @foreach ($emails as $mail)
        <div class="ct-card"><span class="ct-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5 12 13l8.5-6.5"/></svg></span>
          <div><h3>{{ $mail['label'] ?? 'Email' }}</h3><a href="mailto:{{ $mail['address'] }}">{{ $mail['address'] }}</a></div></div>
        @endforeach
        <div class="ct-card"><span class="ct-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
          <div><h3>{{ count($offices) > 1 ? 'Our offices' : 'Office' }}</h3>
            @foreach ($offices as $i => $o)<div class="ct-oline"><p>{{ $o['address'] }}</p><a href="{{ $o['link'] }}" target="_blank" rel="noopener" data-office-link="{{ $i }}">Directions →</a></div>@endforeach
          </div></div>
        @if ($hours->isNotEmpty() || filled($contact->hours_note))
        <div class="ct-card"><span class="ct-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
          <div><h3>{{ $always ? 'Support hours' : 'Office hours' }}</h3>
            @if ($always)<p class="ct-247"><i class="ss-live" aria-hidden="true"></i><span><strong>Open 24/7</strong> — Monday to Sunday</span></p>
            @elseif ($hours->isNotEmpty())<div class="ct-hours">@foreach ($hours as $h)<span>{{ $days[$h['day']] }}</span><span>{{ ! empty($h['closed']) ? 'Closed' : trim($time($h['open'] ?? null).' – '.$time($h['close'] ?? null), ' –') }}</span>@endforeach</div>@endif
            @if (filled($contact->hours_note) && ! ($always && str_contains($contact->hours_note, '24/7')))<small>{{ $contact->hours_note }}</small>@endif
          </div></div>
        @endif
      </div>
      <div class="ct-offices" data-offices>
        <div class="ct-otabs" role="tablist" aria-label="Our offices">
          @foreach ($offices as $i => $o)
          <button class="ct-otab" type="button" role="tab" id="office-tab-{{ $i }}" aria-controls="office-map-{{ $i }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-office="{{ $i }}" style="--d:{{ $i * 120 }}ms">
            <span class="ct-otab__pin" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>
            <span class="ct-otab__txt"><small>{{ $loop->first ? 'Main office' : 'Office '.($i + 1) }}</small><strong>{{ $o['name'] }}</strong><span>{{ $o['address'] }}</span></span>
          </button>
          @endforeach
        </div>
        <div class="ct-map">
          @foreach ($offices as $i => $o)
          <div class="ct-map__pane{{ $loop->first ? ' is-on' : '' }}" id="office-map-{{ $i }}" role="tabpanel" aria-labelledby="office-tab-{{ $i }}" @if (! $loop->first) hidden @endif>
            <iframe @if ($loop->first) src="{{ $o['embed'] }}" @else data-src="{{ $o['embed'] }}" @endif title="Map: {{ $general->company_name }}, {{ $o['address'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <div class="ct-map__tag"><div><strong>{{ $general->company_name }} · {{ $o['name'] }}</strong><span>{{ $o['address'] }}</span></div><a href="{{ $o['link'] }}" target="_blank" rel="noopener">Get directions ↗</a></div>
          </div>
          @endforeach
          <span class="ct-map__radar" aria-hidden="true"><i></i><i></i></span>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- 3. Quotation request form --}}
<section id="quotation" class="sec g-white ct-q" data-ground="light" data-navground="white">
  <div class="container ct-q__grid">
    <div>
      <p class="sheet draft">Quotation request</p>
      <h2 class="h2">Request a quotation</h2>
      <p class="lede">Tell us a little about your project. Add a plot plan or drawing if you have one, so our estimate is closer to the real cost.</p>
      <div class="prefill" id="prefill" hidden role="status"><span>{{ $e['prefill_notice'] ?? '' }}</span><button type="button" id="prefill-clear">{{ $e['prefill_clear'] ?? 'Clear' }}</button></div>
      <ol class="next">
@foreach ($e['next_steps'] ?? [] as $step)
        <li><div><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></div></li>
@endforeach
      </ol>
    </div>
    <div class="ct-panel" id="formpanel">
      <div class="ct-panel__head"><h3>Your project details</h3><span>Fields marked * are required</span></div>
      <form id="enq-form" data-source="contact_page" novalidate>
        <div class="fgrid">
          <div class="field"><label for="f-name">{{ $fl['name'] ?? 'Name' }} *</label><input class="input" id="f-name" name="name" type="text" autocomplete="name" required>{!! $err !!}</div>
          <div class="field"><label for="f-phone">{{ $fl['phone'] ?? 'Phone / WhatsApp' }} *</label><input class="input" id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="{{ $fl['phone_placeholder'] ?? '03XX XXXXXXX' }}" required data-validate="phone">{!! $err !!}</div>
          <div class="field"><label for="f-city">{{ $fl['location'] ?? 'Location' }} *</label><input class="input" id="f-city" name="location" type="text" placeholder="e.g. Master City, Gujranwala" required>{!! $err !!}</div>
          <div class="field"><label for="f-type">{{ $fl['project_type'] ?? 'Project type' }} *</label><select class="input" id="f-type" name="projectType" required><option value="">{{ $fl['project_type_placeholder'] ?? 'Select a project type' }}</option>@foreach ($types as $o)<option>{{ $o }}</option>@endforeach</select>{!! $err !!}</div>
          <div class="field full"><label for="f-details">{{ $fl['details'] ?? 'Details' }}</label><textarea class="input" id="f-details" name="details" rows="5" placeholder="Plot size, number of floors, budget, when you want to start…"></textarea></div>
          <div class="field full"><span class="flabel">{{ $fl['file'] ?? 'Plot plan or drawing (optional)' }}</span>
            <label class="drop" id="drop"><input type="file" id="f-file" name="drawing" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" aria-label="{{ $fl['file'] ?? 'Plot plan or drawing' }}"><span id="drop-text">{{ $fl['file_drop'] ?? 'Drop a PDF, JPG or PNG here, or click to choose (max 10 MB)' }}</span><span class="drop__file" id="drop-file" hidden><span id="drop-name"></span><button type="button" id="drop-remove">{{ $fl['file_remove'] ?? 'Remove' }}</button></span></label>
          </div>
          <div class="full"><p class="err form-err" id="enq-err" role="alert" hidden><svg aria-hidden="true"><use href="#i-err"/></svg><span></span></p><button class="btn btn--primary btn--block btn--hero" type="submit">Send quotation request <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
            <div class="ct-promise"><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>No obligation</span><span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Your details stay private</span></div>
          </div>
        </div>
      </form>
      <div class="confirm" id="confirm" hidden tabindex="-1">
        <svg viewBox="0 0 220 160" aria-hidden="true"><path class="dl" pathLength="1" d="M20 140H200"/><path class="dl" pathLength="1" d="M40 140V70H180V140"/><path class="dl" pathLength="1" d="M60 90H90V115H60ZM130 90H160V115H130ZM98 140V100H122V140"/><path class="dl" pathLength="1" d="M30 72L110 20L190 72"/></svg>
        <h3>{{ $e['thank_you_title'] ?? 'Thank you' }}</h3>
        <p>{{ $e['thank_you_text'] ?? 'Your quotation request has reached Suleman Sons. Our team will contact you soon.' }}</p>
      </div>
      <div class="handoff" id="handoff" hidden tabindex="-1">
        <h3>{{ $e['handoff_title'] ?? '' }}</h3>
        <p>{{ $e['handoff_text'] ?? '' }}</p>
        <div class="actions"><a class="btn btn--primary" id="handoff-wa" href="#quotation" target="_blank" rel="noopener" hidden>{{ $e['handoff_whatsapp_label'] ?? 'Send on WhatsApp' }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a><a class="btn btn--outline" id="handoff-mail" href="#quotation" hidden>{{ $e['handoff_email_label'] ?? 'Send by email' }}</a></div>
        <p><button type="button" class="tlink tlink--btn" id="handoff-back">{{ $e['handoff_back_label'] ?? 'Back to the form' }}</button></p>
      </div>
    </div>
  </div>
</section>

{{-- 4. Short FAQ --}}
@if ($faqs->isNotEmpty())
<section id="contact-faqs" class="sec g-paper ct-faq" data-ground="light" data-navground="light">
  <div class="container ct-faq__grid">
    <div>
      <p class="sheet draft">Before you call</p>
      <h2 class="h2">Common questions</h2>
      <a class="tlink" href="{{ url('/') }}/#faqs" style="margin-top:var(--space-5)">See all FAQs →</a>
    </div>
    <div>
      @foreach ($faqs as $faq)
      <details @if ($loop->first) open @endif><summary>{{ $faq->t('question') }}</summary><p>{{ strip_tags((string) $faq->t('answer')) }}</p></details>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- 5. Estimator call to action --}}
<section class="sec g-charcoal is-dark" data-ground="charcoal" data-navground="charcoal" style="padding-block:var(--space-8)">
  <div class="container ct-cta">
    <div><h2 class="h2">Want a rough cost first?</h2><p>Use our construction cost estimator to see the covered area and a cost breakdown for your plot in a few steps.</p></div>
    <a class="btn btn--primary ct-btn-gold" href="{{ url('/') }}/#cost-estimator">Open the cost estimator <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
  </div>
</section>
<script>
(function(){
  var box=document.querySelector('[data-offices]');if(!box){return;}
  var tabs=[].slice.call(box.querySelectorAll('[data-office]')),map=box.querySelector('.ct-map'),t;
  function show(i,focus){
    tabs.forEach(function(tab,n){
      var on=n===i,pane=document.getElementById(tab.getAttribute('aria-controls'));
      tab.setAttribute('aria-selected',on?'true':'false');tab.tabIndex=on?0:-1;
      if(!pane){return;}
      if(on){var f=pane.querySelector('iframe[data-src]');if(f){f.src=f.getAttribute('data-src');f.removeAttribute('data-src');}
        pane.hidden=false;pane.classList.remove('is-on');void pane.offsetWidth;pane.classList.add('is-on');}
      else{pane.hidden=true;pane.classList.remove('is-on');}
    });
    if(focus){tabs[i].focus();}
    map.classList.remove('is-moving');void map.offsetWidth;map.classList.add('is-moving');
    clearTimeout(t);t=setTimeout(function(){map.classList.remove('is-moving');},1500);
  }
  tabs.forEach(function(tab,i){
    tab.tabIndex=i===0?0:-1;
    tab.addEventListener('click',function(){if(tab.getAttribute('aria-selected')!=='true'){show(i);}});
    tab.addEventListener('keydown',function(e){var k=e.key,n=null;
      if(k==='ArrowRight'||k==='ArrowDown'){n=(i+1)%tabs.length;}else if(k==='ArrowLeft'||k==='ArrowUp'){n=(i-1+tabs.length)%tabs.length;}
      if(n!==null){e.preventDefault();show(n,true);}});
  });
})();
</script>
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
