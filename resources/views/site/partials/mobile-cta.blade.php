@php
    /** @var \App\Cms\HomeViewModel $vm */
    // Mobile sticky call-to-action bar (owner request 2026-12-08), ≤ 700px only: Call | WhatsApp | Get quote.
    // Outside <main>/<footer> on purpose (home markup stays as approved). Each button only when its data exists.
    $mcPhone = collect($vm->contact->phones ?? [])->first(fn ($p) => ($p['show_on_site'] ?? true) && filled($p['number_e164'] ?? null));
    $mcWa = preg_replace('/\D/', '', (string) $vm->contact->whatsapp_number_e164);
    $mcWaHref = $mcWa !== '' ? 'https://wa.me/'.$mcWa.'?text='.rawurlencode($vm->contact->whatsapp_default_message ?: 'Project enquiry for Suleman Sons') : null;
    $mcOnContact = request()->is('contact');
    $mcQuote = $mcOnContact ? '#quotation'
        : (\App\Models\Page::query()->where('slug', 'contact')->exists() ? url('/contact').'#quotation' : (request()->is('/') ? '#project-enquiry' : url('/').'/#project-enquiry'));
    $mc247 = \App\Support\SupportHours::isAlwaysOpen($vm->contact);
    $mcCount = ($mcPhone ? 1 : 0) + ($mcWaHref ? 1 : 0) + 1;
@endphp
<style>
.ss-mcta{display:none}
@media (max-width:700px){
  body{padding-bottom:calc(76px + env(safe-area-inset-bottom))}
  body .ss-wa{display:none}
  .ss-mcta{position:fixed;left:0;right:0;bottom:0;z-index:59;display:grid;grid-template-columns:repeat(var(--mc-n,3),minmax(0,1fr));gap:8px;padding:8px max(10px,env(safe-area-inset-right)) calc(8px + env(safe-area-inset-bottom)) max(10px,env(safe-area-inset-left));background:rgba(8,40,31,.96);border-top:1px solid rgba(216,187,130,.3);box-shadow:0 -14px 30px -18px rgba(0,0,0,.55);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);transition:transform var(--dur-std,.5s) var(--ease-enter,ease);animation:ss-mcta-in .6s .5s var(--ease-enter,ease) backwards}
  .ss-mcta a{position:relative;overflow:hidden;isolation:isolate;display:flex;align-items:center;justify-content:center;gap:7px;min-height:52px;padding:6px 8px;border-radius:10px;font:600 15px/1.1 var(--font,inherit);text-decoration:none;white-space:nowrap;-webkit-tap-highlight-color:transparent;transition:transform .15s ease,filter .15s ease}
  .ss-mcta a:active{transform:scale(.96);filter:brightness(1.06)}
  .ss-mcta a:focus-visible{outline:2px solid var(--gold-light,#D8BB82);outline-offset:2px}
  .ss-mcta .cta-ico{width:20px;height:20px}
  .ss-mcta__call{background:var(--white,#fff);color:var(--green,#0E3B2E)}
  .ss-mcta__wa{background:#25D366;color:#06371E}
  .ss-mcta__quote{background:var(--gold,#C9A15B);color:var(--green-deep,#08281F)}
  .ss-mcta__wa::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.45) 50%,transparent 65%);transform:translateX(-120%);animation:ss-mcta-shine 6s 2s ease-in-out infinite}
  .ss-mcta__live{position:absolute;top:6px;right:7px}
  .ss-mcta__live .ss-live{width:7px;height:7px;background:#1FAF5A}
  .ss-mcta__live .ss-live::after{background:#1FAF5A}
  :root.rt-nav-open .ss-mcta,.ss-mcta.is-away{transform:translateY(115%)}
}
@media (max-width:430px){.ss-mcta{gap:6px}.ss-mcta a{flex-direction:column;gap:3px;min-height:54px;padding:6px 4px;font-size:13px}.ss-mcta .cta-ico{width:19px;height:19px}}
@keyframes ss-mcta-in{from{transform:translateY(115%)}to{transform:none}}
@keyframes ss-mcta-shine{0%,70%{transform:translateX(-120%)}85%,100%{transform:translateX(120%)}}
@media (prefers-reduced-motion:reduce){.ss-mcta{animation:none!important;transition:none!important}.ss-mcta__wa::after{animation:none!important;display:none}.ss-mcta a{transition:none}}
</style>
<nav class="ss-mcta" aria-label="Quick contact" style="--mc-n:{{ $mcCount }}">
  @if ($mcPhone)
  <a class="ss-mcta__call cta-ring" href="tel:{{ $mcPhone['number_e164'] }}" aria-label="Call {{ \App\Support\Offices::prettyPhone($mcPhone['number_e164']) }}{{ $mc247 ? ', available 24/7' : '' }}">@include('site.partials.cta-icon', ['i' => 'phone'])Call @if ($mc247)<span class="ss-mcta__live" aria-hidden="true"><i class="ss-live"></i></span>@endif</a>
  @endif
  @if ($mcWaHref)
  <a class="ss-mcta__wa" href="{{ $mcWaHref }}" target="_blank" rel="noopener">@include('site.partials.cta-icon', ['i' => 'wa'])WhatsApp</a>
  @endif
  <a class="ss-mcta__quote" href="{{ $mcQuote }}">@include('site.partials.cta-icon', ['i' => 'quote'])Get quote</a>
</nav>
<script>
(function(){
  // Step aside while the on-screen keyboard is up (a form field has focus), so it never covers the input.
  var bar=document.querySelector('.ss-mcta');if(!bar){return;}
  var typing=function(el){return el&&(/^(INPUT|TEXTAREA|SELECT)$/).test(el.tagName)&&el.type!=='checkbox'&&el.type!=='radio'&&el.type!=='file';};
  document.addEventListener('focusin',function(e){if(typing(e.target)){bar.classList.add('is-away');}});
  document.addEventListener('focusout',function(e){if(typing(e.target)){bar.classList.remove('is-away');}});
})();
</script>
