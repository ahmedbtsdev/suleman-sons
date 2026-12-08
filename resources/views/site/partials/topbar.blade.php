@php
    /** @var \App\Cms\HomeViewModel $vm */
    // Top contact bar (owner request 2026-12-08): phones, WhatsApp and the office locations, above the menu.
    // Outside #site-nav on purpose: the source nav markup stays as approved. Slides away once the page scrolls.
    $tbPhones = collect($vm->contact->phones ?? [])->filter(fn ($p) => ($p['show_on_site'] ?? true) && filled($p['number_e164'] ?? null))->values();
    $tbWa = preg_replace('/\D/', '', (string) $vm->contact->whatsapp_number_e164);
    $tbWaHref = $tbWa !== '' ? 'https://wa.me/'.$tbWa.'?text='.rawurlencode($vm->contact->whatsapp_default_message ?: 'Project enquiry for Suleman Sons') : null;
    $tbOffices = \App\Support\Offices::all($vm->general);
    $tbContact = \App\Models\Page::query()->where('slug', 'contact')->exists() ? url('/contact').'#contact-details' : null;
    $tb247 = \App\Support\SupportHours::isAlwaysOpen($vm->contact);
@endphp
@if ($tbPhones->isNotEmpty() || $tbWaHref || $tbOffices !== [] || $tb247)
<style>
:root{--topbar-h:38px}
body{padding-top:calc(var(--header-h) + var(--topbar-h))}
.ss-topbar{position:fixed;top:0;left:0;right:0;z-index:61;height:var(--topbar-h);display:flex;align-items:center;background:var(--green-deep,#0E3B2E);color:rgba(255,255,255,.82);font-size:13.5px;letter-spacing:.01em;border-bottom:1px solid rgba(216,187,130,.18);transition:transform var(--dur-std,.4s) var(--ease-state,ease)}
.ss-topbar__in{width:100%;display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);padding-inline:max(var(--gutter),calc((100% - var(--container)) / 2))}
.ss-topbar__grp{display:flex;align-items:center;gap:var(--space-5);min-width:0}
.ss-topbar a{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:7px;white-space:nowrap;transition:color var(--dur-fast,.2s)}
.ss-topbar a:hover{color:var(--gold-light,#D8BB82)}
.ss-topbar svg{width:15px;height:15px;flex:none;fill:none;stroke:var(--gold-light,#D8BB82);stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ss-topbar__lbl{color:rgba(255,255,255,.55)}
.ss-topbar__loc{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ss-topbar__loc .pin{animation:ss-pin 2.6s ease-in-out infinite}
.ss-topbar__sep{width:4px;height:4px;border-radius:50%;background:var(--gold,#B8975A);opacity:.7}
.ss-topbar__wa{background:rgba(37,211,102,.14);border:1px solid rgba(37,211,102,.35);border-radius:999px;padding:3px 11px}
.ss-topbar__wa svg{stroke:#25D366}
.ss-topbar__wa:hover{background:rgba(37,211,102,.24);color:#fff}
.ss-topbar__live{display:inline-flex;align-items:center;gap:8px;white-space:nowrap;padding:3px 11px 3px 9px;border-radius:999px;background:rgba(216,187,130,.12);border:1px solid rgba(216,187,130,.32);color:#fff;font-weight:500;animation:ss-tb-in .7s .3s var(--ease-enter,ease) both}
.ss-topbar__live b{font-weight:600;color:var(--gold-light,#D8BB82)}
.ss-topbar__live .ss-topbar__lbl{color:rgba(255,255,255,.75)}
.ss-topbar__num{font-weight:500;color:#fff}
@keyframes ss-tb-in{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
#site-nav .rt-nav__bar{top:var(--topbar-h);transition:top var(--dur-std,.4s) var(--ease-state,ease),height var(--dur-fast) var(--ease-state),background-color var(--dur-fast) var(--ease-state),border-color var(--dur-fast) var(--ease-state)}
.mega{top:calc(var(--header-h) + var(--topbar-h) - var(--space-1))}
:root.rt-scrolled .ss-topbar,:root.rt-nav-open .ss-topbar{transform:translateY(-100%)}
:root.rt-scrolled #site-nav .rt-nav__bar,:root.rt-nav-open #site-nav .rt-nav__bar{top:0}
@keyframes ss-pin{0%,100%{transform:translateY(0)}50%{transform:translateY(-2px)}}
@media (max-width:900px){.ss-topbar__hide-md{display:none!important}}
@media (max-width:1100px){.ss-topbar__hide-lg{display:none!important}}
@media (max-width:600px){:root{--topbar-h:34px}.ss-topbar{font-size:12.5px}.ss-topbar__hide-sm{display:none!important}.ss-topbar__grp{gap:var(--space-3)}.ss-topbar__live{padding:2px 9px 2px 8px;gap:6px}.ss-topbar__wa{padding:2px 9px}}
@media (max-width:380px){.ss-topbar__in{gap:var(--space-2)}.ss-topbar__grp{gap:10px}.ss-topbar__wa span{display:none}.ss-topbar__wa{padding:3px 6px}}
@media (prefers-reduced-motion:reduce){.ss-topbar,#site-nav .rt-nav__bar{transition:none}.ss-topbar__loc .pin,.ss-topbar__live{animation:none}}
</style>
<div class="ss-topbar" role="region" aria-label="Contact details">
  <div class="ss-topbar__in">
    <div class="ss-topbar__grp">
      @if ($tb247)
      <span class="ss-topbar__live" title="Support available 24/7, Monday to Sunday"><i class="ss-live" aria-hidden="true"></i><span><b>24/7</b><span class="ss-topbar__lbl ss-topbar__hide-sm"> Support · Mon–Sun</span></span></span>
      @endif
      @foreach ($tbPhones as $p)
      <a href="tel:{{ $p['number_e164'] }}" @class(['ss-topbar__hide-sm' => ! $loop->first, 'ss-topbar__hide-lg' => $loop->index > 1])><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1"/></svg>@if (filled($p['label'] ?? null))<span class="ss-topbar__lbl ss-topbar__hide-md">{{ $p['label'] }}:</span>@endif<span class="ss-topbar__num">{{ \App\Support\Offices::prettyPhone($p['number_e164']) }}</span></a>
      @endforeach
      @if ($tbWaHref)
      <a class="ss-topbar__wa" href="{{ $tbWaHref }}" target="_blank" rel="noopener" aria-label="WhatsApp us"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7Z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1a4 4 0 0 1-2-2l1-1-1-2Z"/></svg><span>WhatsApp</span></a>
      @endif
    </div>
    @if ($tbOffices !== [])
    <div class="ss-topbar__grp ss-topbar__hide-md">
      @if ($tbContact)<a class="ss-topbar__loc" href="{{ $tbContact }}">@else<span class="ss-topbar__loc">@endif
        <svg class="pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
        @foreach ($tbOffices as $o)@if (! $loop->first)<span class="ss-topbar__sep" aria-hidden="true"></span>@endif<span>{{ $o['name'] }}</span>@endforeach
        @if (count($tbOffices) > 0 && ! str_contains(strtolower($tbOffices[0]['name']), strtolower($vm->general->city)))<span class="ss-topbar__lbl">· {{ $vm->general->city }}</span>@endif
      @if ($tbContact)</a>@else</span>@endif
    </div>
    @endif
  </div>
</div>
@endif
