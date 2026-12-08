{{-- Shared call-to-action styles (owner request 2026-12-08: stronger Call / WhatsApp / 24/7 CTAs).
     Used by the top bar, the team section, the contact page and the mobile CTA bar. --}}
<style>
.cta-ico{width:18px;height:18px;flex:none}
.ss-live{position:relative;display:inline-block;width:8px;height:8px;flex:none;border-radius:50%;background:#2BD873;box-shadow:0 0 0 3px rgba(43,216,115,.18)}
.ss-live::after{content:"";position:absolute;inset:0;border-radius:50%;background:#2BD873;animation:ss-live 2.2s ease-out infinite}
.cta-btn{position:relative;isolation:isolate;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:52px;padding:12px 22px;border:1px solid transparent;border-radius:var(--radius-btn,8px);font:500 16px/1.2 var(--font,inherit);text-decoration:none;white-space:nowrap;cursor:pointer;transition:transform var(--dur-micro,.16s) var(--ease-state,ease),box-shadow var(--dur-fast,.26s) var(--ease-state,ease),background-color var(--dur-micro,.16s) var(--ease-state,ease)}
.cta-btn::before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.38) 50%,transparent 70%);transform:translateX(-120%);transition:transform .8s var(--ease-enter,ease)}
.cta-btn:hover{transform:translateY(-2px)}
.cta-btn:hover::before{transform:translateX(120%)}
.cta-btn:active{transform:translateY(0) scale(.98)}
.cta-btn:focus-visible{outline:2px solid var(--gold,#C9A15B);outline-offset:3px}
.cta-btn--call{background:var(--green,#0E3B2E);color:var(--white,#fff);box-shadow:0 14px 30px -16px rgba(14,59,46,.85)}
.cta-btn--call:hover{background:var(--green-hover,#145040)}
.cta-btn--light{background:var(--white,#fff);color:var(--green,#0E3B2E);box-shadow:0 14px 30px -14px rgba(0,0,0,.5)}
.cta-btn--wa{background:#25D366;color:#06371E;box-shadow:0 14px 30px -16px rgba(18,140,70,.85)}
.cta-btn--wa:hover{background:#34E07A}
.cta-btn--gold{background:var(--gold,#C9A15B);color:var(--green-deep,#08281F);box-shadow:0 14px 30px -16px rgba(122,94,43,.8)}
.cta-btn--gold:hover{background:var(--gold-light,#D8BB82)}
.cta-btn--sm{min-height:40px;padding:8px 14px;gap:8px;font-size:14px}
.cta-btn--sm .cta-ico{width:16px;height:16px}
.cta-btn__num{font-weight:600;letter-spacing:.01em}
.cta-ring .cta-ico--phone{transform-origin:50% 50%;animation:cta-ring 5s ease-in-out 1.5s infinite}
@keyframes ss-live{0%{transform:scale(1);opacity:.7}80%,100%{transform:scale(2.8);opacity:0}}
@keyframes cta-ring{0%,80%,100%{transform:rotate(0)}82%,86%,90%{transform:rotate(-14deg)}84%,88%,92%{transform:rotate(14deg)}}
@media (prefers-reduced-motion:reduce){
  .ss-live::after,.cta-ring .cta-ico--phone{animation:none}
  .cta-btn,.cta-btn::before{transition:none}
  .cta-btn:hover,.cta-btn:active{transform:none}
  .cta-btn::before{display:none}
}
</style>
