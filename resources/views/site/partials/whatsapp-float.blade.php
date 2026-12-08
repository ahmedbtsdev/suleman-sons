@php
    /** @var \App\Cms\HomeViewModel $vm */
    // Floating WhatsApp chat button (Settings → Contact → show_floating_whatsapp; owner approved 2026-12-08).
    // Only while a public WhatsApp number exists.
    $wfNumber = preg_replace('/\D/', '', (string) $vm->contact->whatsapp_number_e164);
@endphp
@if ($vm->contact->show_floating_whatsapp && $wfNumber !== '')
<style>
.ss-wa{position:fixed;right:max(16px,env(safe-area-inset-right));bottom:max(18px,env(safe-area-inset-bottom));z-index:58;display:flex;align-items:center;gap:10px;text-decoration:none;animation:ss-wa-in .6s 1.2s cubic-bezier(.2,.9,.3,1.3) both}
.ss-wa__btn{position:relative;width:58px;height:58px;border-radius:50%;display:grid;place-items:center;background:#25D366;color:#fff;box-shadow:0 12px 28px -8px rgba(18,140,70,.65);transition:transform .2s ease,box-shadow .2s ease}
.ss-wa__btn::before,.ss-wa__btn::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid #25D366;animation:ss-wa-ring 2.8s ease-out infinite;pointer-events:none}
.ss-wa__btn::after{animation-delay:1.4s}
.ss-wa__btn svg{width:30px;height:30px;fill:currentColor}
.ss-wa__tip{order:-1;background:var(--white,#fff);color:var(--ink-head,#14201B);font:500 14px/1.2 var(--font,inherit);padding:10px 14px;border-radius:12px;box-shadow:0 10px 30px -12px rgba(14,59,46,.45);white-space:nowrap;opacity:0;transform:translateX(8px);transition:opacity .25s ease,transform .25s ease;pointer-events:none}
.ss-wa__tip small{display:block;margin-top:2px;font-size:12px;font-weight:400;color:var(--ink-muted,#5c6a64)}
.ss-wa:hover .ss-wa__btn,.ss-wa:focus-visible .ss-wa__btn{transform:scale(1.07);box-shadow:0 16px 34px -8px rgba(18,140,70,.75)}
.ss-wa:hover .ss-wa__tip,.ss-wa:focus-visible .ss-wa__tip{opacity:1;transform:none}
:root.rt-nav-open .ss-wa{display:none}
@keyframes ss-wa-in{from{opacity:0;transform:translateY(24px) scale(.6)}to{opacity:1;transform:none}}
@keyframes ss-wa-ring{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.7);opacity:0}}
@media (max-width:600px){.ss-wa__btn{width:52px;height:52px}.ss-wa__btn svg{width:27px;height:27px}.ss-wa__tip{display:none}}
@media (prefers-reduced-motion:reduce){.ss-wa{animation:none}.ss-wa__btn::before,.ss-wa__btn::after{animation:none;display:none}}
</style>
<a class="ss-wa" href="https://wa.me/{{ $wfNumber }}?text={{ rawurlencode($vm->contact->whatsapp_default_message ?: 'Project enquiry for Suleman Sons') }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
  <span class="ss-wa__tip">Chat on WhatsApp<small>We usually reply quickly</small></span>
  <span class="ss-wa__btn"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16.04 3C8.86 3 3.02 8.82 3.02 16c0 2.3.6 4.53 1.74 6.5L3 29l6.68-1.75A13 13 0 0 0 16.04 29C23.2 29 29 23.18 29 16S23.2 3 16.04 3Zm0 23.7c-2 0-3.96-.54-5.67-1.56l-.4-.24-3.97 1.04 1.06-3.86-.26-.4A10.66 10.66 0 0 1 5.33 16c0-5.9 4.8-10.7 10.71-10.7 5.9 0 10.66 4.8 10.66 10.7 0 5.9-4.77 10.7-10.66 10.7Zm5.87-8c-.32-.16-1.9-.94-2.2-1.04-.3-.11-.51-.16-.73.16-.21.32-.83 1.04-1.02 1.26-.19.21-.38.24-.7.08-.32-.16-1.36-.5-2.58-1.6a9.7 9.7 0 0 1-1.79-2.22c-.19-.32-.02-.5.14-.66.15-.14.32-.37.48-.56.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.62-.52-.54-.72-.55h-.62c-.21 0-.56.08-.85.4-.3.32-1.12 1.1-1.12 2.66 0 1.57 1.15 3.09 1.3 3.3.17.21 2.25 3.44 5.45 4.82.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.9-.78 2.16-1.53.27-.75.27-1.4.19-1.53-.08-.13-.29-.21-.61-.37Z"/></svg></span>
</a>
@endif
