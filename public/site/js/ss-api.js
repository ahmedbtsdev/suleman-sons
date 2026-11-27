/* Suleman Sons public API layer (BACKEND-PLAN 13.3). Loaded before site.js; no framework, no build step. */
(function(W,D){'use strict';
var J=JSON.stringify,CK='data-cms-key',CI='data-cms-id',C=W.SS_CONFIG||{},B=String(C.apiBase||'').replace(/\/$/,''),K=C.captcha||{},L=C.locale||'en',F={},P=W.performance||Date,t0=0,cT,cA,cL;
function warn(m,e){if(C.debug){console.warn('[ss-api] '+m,e||'');}}
function gs(k){try{return sessionStorage.getItem(k);}catch(_){return null;}}
function ps(k,v){try{sessionStorage.setItem(k,v);}catch(_){}}
function q(r,s){return [].slice.call(r.querySelectorAll(s));}
function at(e,a){return e.getAttribute(a);}
function ce(t){return D.createElement(t);}
/* first touch of the session: UTM, landing page, referrer, session id */
var u={};new URLSearchParams(location.search).forEach(function(v,k){if(/^(utm_|gclid|fbclid)/.test(k)){u[k]=v;}});
if(!gs('ss-land')){ps('ss-land',location.pathname+location.search);ps('ss-ref',D.referrer);}
if(Object.keys(u).length&&!gs('ss-utm')){ps('ss-utm',J(u));}
var sid=gs('ss-sid')||'s_'+Math.random().toString(36).slice(2)+Date.now().toString(36);ps('ss-sid',sid);
function um(){try{return JSON.parse(gs('ss-utm')||'{}');}catch(_){return {};}}
/* tracking beacon (best effort, 13.5) */
function track(e,t){try{var b=J({event:e,target:t,page:location.pathname,session_id:sid,utm:um(),referrer:gs('ss-ref')||''}),U=B+'/track';
if(!(navigator.sendBeacon&&navigator.sendBeacon(U,new Blob([b],{type:'text/plain'})))&&W.fetch){fetch(U,{method:'POST',body:b,keepalive:true}).catch(warn);}}catch(x){warn('track',x);}}
/* POST with a timeout; JSON body when json is set, FormData otherwise */
function post(U,b,ms,j){var ac=W.AbortController&&new AbortController(),t=setTimeout(function(){if(ac){ac.abort();}},ms),h={Accept:'application/json'};
if(j){h['Content-Type']='application/json';b=J(b);}
return {ac:ac,p:fetch(U,{method:'POST',body:b,headers:h,signal:ac?ac.signal:undefined}).finally(function(){clearTimeout(t);})};}
/* UI state E -> EstimateInput (7.4); keys and ids come from the server-rendered tiles (data-cms-*) */
function op(r,g,v,a){var x=null;q(r,'[data-group="'+g+'"] .tile').forEach(function(t){if(at(t,'data-v')===v){x=at(t,a);}});return x;}
function n(v){v=parseFloat(v);return isFinite(v)&&v>0?v:0;}
function buildInput(E,std,r){var pkg=op(r,'type',E.type,CK),ft=E.dims||E.plot==='custom'&&E.cunit==='feet',ad=[],i;
q(r,'[data-switch][data-cms-key]').forEach(function(b){var k=at(b,CK);if(E[at(b,'data-switch')]&&k!=='mumty'&&k!=='basement'){ad.push({key:k});}});
E.extras.forEach(function(x){var k=op(r,'extras',x,CK);if(k){ad.push({key:k});}});
i={package:pkg,floors:E.floors,covered_per_floor_sqft:n(E.cov),mumty:{enabled:E.mumty,area_sqft:n(E.mumtyArea)||null},basement:{enabled:E.basement,area_sqft:n(E.baseArea)||null},
rooms:{bedrooms:E.bedrooms,bathrooms:E.bathrooms,kitchens:E.kitchens,living:E.living},roof_type:E.roof,quality:op(r,'quality',E.quality,CK),quality_note:E.qnote||null,addons:ad,
other_requirement:E.extras.indexOf('Other')>=0&&E.other||null,locale:L,estimate_token:gs('ss-estimate-token'),utm:um(),
plot:ft?{mode:'dimensions',length_ft:n(E.len),width_ft:n(E.wid)}:E.plot==='custom'?{mode:'custom_'+(E.cunit==='kanal'?'kanal':'marla'),value:n(E.cval)}:{mode:'preset',preset_id:+op(r,'plot',E.plot,CI)||null},
marla_standard:ft||!std?null:std.mode==='own'?{mode:'own',sqft_per_marla:n(std.own)}:{mode:'standard',standard_id:+op(r,'std',std.mode,CI)||null}};
if(pkg==='additional_floor'){i.existing_floors=E.floors-1;}return i;}
/* server calculation: 600 ms debounce, 6 s timeout; a failure keeps the no-rates panel silently (13.5) */
function calculate(i,cb){clearTimeout(cT);if(cA){cA.abort();}if(!B||!W.fetch||!i.package||!i.quality){return;}
cT=setTimeout(function(){var x=post(B+'/estimator/calculate',i,6000,1);cA=x.ac;
x.p.then(function(r){if(!r.ok){throw new Error('HTTP '+r.status);}return r.json();}).then(function(d){if(d.estimate_token){ps('ss-estimate-token',d.estimate_token);}cb(d);}).catch(function(e){warn('calculate',e);});},600);}
function rg(r,c){return r?c+' '+r.min.toLocaleString('en-IN')+(r.max!==r.min?' – '+r.max.toLocaleString('en-IN'):''):null;}
/* #est-money ranges, only when prices_visible; true when shown */
function fillMoney(r,d){var m=d&&d.prices_visible&&d.money,c,R;if(!m||!m.total){return false;}c=m.currency||'PKR';R=function(k,t){var e=r.querySelector('[data-res="'+k+'"]');if(e){e.textContent=t||'—';}};
R('m-grey',rg(m.structure_total,c));R('m-finish',rg(m.finishing_total,c)||'Arranged separately');R('m-extra',rg(m.addons_total,c));
R('m-total',(m.total.formatted||rg(m.total,c))+(m.total.label?' · '+m.total.label:''));R('m-rate',rg(m.per_sqft,c));return true;}
/* enquiry form: hidden fields appended on load (no visual change) */
function el(f,k,t){var i=ce('input');i.type=t||'hidden';i.name=k;f.appendChild(i);return i;}
function st(){if(!t0){t0=P.now();}}
function hidden(f){if(!f||F.source){return;}F.f=f;
'source estimate_token assistant_answers utm landing_page referrer form_elapsed_ms locale'.split(' ').forEach(function(k){F[k]=el(f,k);});
var h=el(f,C.honeypot||'company_website','text');h.className='rt-vh';h.tabIndex=-1;h.autocomplete='off';h.setAttribute('aria-hidden','true');
F.def=f.getAttribute('data-source')||'enquiry_form';F.source.value=F.def;F.locale.value=L;
var c=D.getElementById('prefill-clear');if(c){c.addEventListener('click',function(){source('');});}
f.addEventListener('focusin',function(){st();lc();});f.addEventListener('input',st);}
function source(s,a){if(!F.source){return;}if(s){st();}F.source.value=s||F.def||'enquiry_form';F.estimate_token.value=s==='estimator'&&gs('ss-estimate-token')||'';F.assistant_answers.value=s==='assistant'&&a?J(a):'';}
function stamp(){if(F.source){F.utm.value=J(um());F.landing_page.value=gs('ss-land')||'';F.referrer.value=gs('ss-ref')||'';F.form_elapsed_ms.value=t0?Math.round(P.now()-t0):'';}}
/* captcha (8.8): provider script lazy-loaded on the form's first focus, token added on submit */
function lc(){if(cL||!K.siteKey||K.provider==='none'){return;}cL=1;var s=ce('script'),d=ce('div');s.async=true;
if(K.provider==='turnstile'){d.className='cf-turnstile';d.dataset.sitekey=K.siteKey;d.dataset.appearance='interaction-only';F.f.appendChild(d);s.src='https://challenges.cloudflare.com/turnstile/v0/api.js';}
else{s.src='https://www.google.com/recaptcha/api.js?render='+encodeURIComponent(K.siteKey);}D.head.appendChild(s);}
/* Turnstile puts cf-turnstile-response into the form itself; reCAPTCHA v3 needs a token per submit */
function captcha(fd,cb){var g=W.grecaptcha;if(K.provider==='recaptcha_v3'&&g&&g.execute){try{return g.ready(function(){g.execute(K.siteKey,{action:'enquiry'}).then(function(t){fd.set('g-recaptcha-response',t);cb();},cb);});}catch(e){warn('captcha',e);}}cb();}
/* WhatsApp / phone / email clicks and the offline handoff links (event delegation) */
D.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]'),h,t,v;if(!a){return;}h=at(a,'href');t=a.id||null;
v={'handoff-wa':'handoff_whatsapp','handoff-mail':'handoff_email'}[t]||(/^https:\/\/wa\.me/.test(h)?'whatsapp':/^tel:/.test(h)?'phone':/^mailto:/.test(h)?'email':'')+'_click';if(v!=='_click'){track(v,t);}},true);
W.SSApi={warn:warn,track:track,post:post,buildInput:buildInput,calculate:calculate,fillMoney:fillMoney,hidden:hidden,source:source,stamp:stamp,captcha:captcha};
})(window,document);
