/* Extracted verbatim from resources/site-source/index.html (BACKEND-PLAN 13.1): the main page script. */
/* =====================================================================
   RATE_CONFIG — filled in by Suleman Sons.
   Money lines in the estimator render ONLY when `verified` is true AND the
   rates needed for the chosen construction type + quality are numbers
   (PKR per covered sq ft). `greyPerSqFt` is the structure rate for the
   chosen type: the red-structure shell for 'Red Structure', shell + plaster
   for 'Grey Structure'. Until then the results step offers
   "Request my detailed estimate" instead of any amount.
   ===================================================================== */
var RATE_CONFIG = {
  currency: 'PKR',
  verified: false,
  rates: {
    'New House':               { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Red Structure':           { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Grey Structure':          { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Complete Construction':   { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Commercial Construction': { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Renovation':              { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} },
    'Additional Floor':        { Economy:{greyPerSqFt:null,finishingPerSqFt:null}, Standard:{greyPerSqFt:null,finishingPerSqFt:null}, Premium:{greyPerSqFt:null,finishingPerSqFt:null}, Luxury:{greyPerSqFt:null,finishingPerSqFt:null}, Custom:{greyPerSqFt:null,finishingPerSqFt:null} }
  },
  additional: {} /* e.g. { 'Boundary wall': <PKR lump sum> } once verified */
};
/* Where enquiries are delivered. Fill in at least one before launch:
   ENQUIRY_ENDPOINT - a URL that accepts the form as a POST (FormData);
   ENQUIRY_WHATSAPP - the business WhatsApp number, country code first, digits only;
   ENQUIRY_EMAIL    - the inbox that receives enquiries.
   The thank-you screen is shown ONLY after the endpoint confirms receipt. Without an endpoint the
   visitor is handed a pre-filled WhatsApp / email message to send.
   LAUNCH-BLOCKING: the site must not be published until at least one of the three is set
   (the client was asked which WhatsApp number or email receives enquiries). */
/* M7 (BACKEND-PLAN 13.3): the three values are injected by Blade in window.SS_CONFIG; money comes from the API only. */
var SS_CFG = window.SS_CONFIG || {};
var ENQUIRY_ENDPOINT = SS_CFG.enquiryEndpoint || '';
var ENQUIRY_WHATSAPP = SS_CFG.whatsapp || '';
var ENQUIRY_EMAIL = SS_CFG.email || '';
var ENQUIRY_LAUNCH_BLOCKED = !ENQUIRY_ENDPOINT && !ENQUIRY_WHATSAPP && !ENQUIRY_EMAIL;
if (ENQUIRY_LAUNCH_BLOCKED) {
  document.documentElement.setAttribute('data-launch-blocked', 'enquiry-delivery');
  if (window.console && console.warn) { console.warn('Launch blocker: set ENQUIRY_ENDPOINT, ENQUIRY_WHATSAPP or ENQUIRY_EMAIL before publishing.'); }
}

(function(){
'use strict';
var D=document, H=D.documentElement;
H.classList.add('dr');
var reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var fine=window.matchMedia('(hover: hover) and (pointer: fine)').matches;
var mqMobile=window.matchMedia('(max-width: 900px)');
function $(s,r){return (r||D).querySelector(s);}
function $$(s,r){return Array.prototype.slice.call((r||D).querySelectorAll(s));}
function safe(name,fn){try{fn();}catch(e){if(window.console){console.warn('[suleman] '+name,e);}}}
function fmt(n){return Math.round(n).toLocaleString('en-US');}
function r2(n){return (Math.round(n*100)/100).toLocaleString('en-US');}
function num(v){var n=parseFloat(v);return isFinite(n)&&n>0?n:0;}
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function onMq(fn){if(mqMobile.addEventListener){mqMobile.addEventListener('change',fn);}else if(mqMobile.addListener){mqMobile.addListener(fn);}}
function countTo(el,from,to,dur,f){f=f||fmt;if(!el){return;}if(reduce||!dur){el.textContent=f(to);return;}var t0=performance.now();(function step(t){var k=Math.min(1,(t-t0)/dur),e=1-Math.pow(1-k,3);el.textContent=f(from+(to-from)*e);if(k<1){requestAnimationFrame(step);}})(t0);}

/* shared state: the marla standard is chosen by the visitor, never assumed */
var SS={std:null,listeners:[]};
function stdValue(){if(!SS.std){return 0;}if(SS.std.mode==='own'){return SS.std.own>0?SS.std.own:0;}return parseFloat(SS.std.mode);}
function setStd(mode,own,from){SS.std=mode?{mode:mode,own:own||0}:null;SS.listeners.forEach(function(l){if(l.src!==from){l.fn();}});}

/* hand any collected answers to the Project Enquiry form */
function prefillEnquiry(d,src,focusName){
  var map={type:'#f-type',plot:'#f-plot',floors:'#f-floors',ctype:'#f-ctype',budget:'#f-budget',start:'#f-start',city:'#f-city',details:'#f-details'};
  Object.keys(map).forEach(function(k){
    if(d[k]==null||d[k]===''){return;}
    var el=$(map[k]);if(!el){return;}
    if(el.tagName==='SELECT'){var hit=false;$$('option',el).forEach(function(o){if(o.value&&o.value===d[k]){el.value=o.value;hit=true;}});if(!hit){return;}}
    else if(k==='details'&&el.value&&el.value.indexOf(d[k])<0){el.value=d[k]+'\n\n'+el.value;}
    else{el.value=d[k];}
    var f=el.closest('.field');if(f&&!reduce){f.classList.remove('is-flash');void f.offsetWidth;f.classList.add('is-flash');}
  });
  if(window.SSApi){SSApi.source(src,d.answers);}
  var n=$('#prefill');if(n){n.hidden=false;}
  var sec=$('#project-enquiry');
  if(sec){var top=sec.getBoundingClientRect().top+window.pageYOffset-64;window.scrollTo({top:top,behavior:reduce?'auto':'smooth'});}
  if(focusName){setTimeout(function(){var x=$('#f-name');if(x){x.focus({preventScroll:true});}},reduce?0:800);}
}

/* ---------- stagger indices: data-i / data-d resolve to the --i / --d custom properties ---------- */
$$('[data-i]').forEach(function(e){e.style.setProperty('--i',e.getAttribute('data-i'));});
$$('[data-d]').forEach(function(e){e.style.setProperty('--d',e.getAttribute('data-d')+'ms');});

/* ---------- drawings: lines draw / blocks settle once, when met ---------- */
safe('draw',function(){
  var els=$$('[data-draw]');
  if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('is-in');});return;}
  var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-in');io.unobserve(e.target);}});},{rootMargin:'0px 0px -20% 0px',threshold:0});
  els.forEach(function(e){io.observe(e);});
});


/* ---------- header: logo + bar follow the ground beneath it ---------- */
safe('navground',function(){
  var t=false;
  function read(){t=false;var y=(H.classList.contains('rt-scrolled')||mqMobile.matches?64:84)+2;var el=D.elementFromPoint(Math.round(window.innerWidth/2),y);var g=el&&el.closest?el.closest('[data-navground]'):null;var v=g?g.getAttribute('data-navground'):'light';if(H.getAttribute('data-navground')!==v){H.setAttribute('data-navground',v);}}
  window.addEventListener('scroll',function(){if(!t){t=true;requestAnimationFrame(read);}},{passive:true});
  window.addEventListener('resize',read);read();
});

/* ---------- mega menu (desktop) ---------- */
safe('mega',function(){
  var link=$('[data-mega]'),btn=$('.rt-nav__links .mega-btn'),mega=$('#mega');if(!link||!mega){return;}
  var t;
  function mine(el){return mega.contains(el)||el===link||(btn&&btn.contains(el));}
  function open(){clearTimeout(t);if(mqMobile.matches){return;}if(mega.hidden){mega.hidden=false;}if(btn){btn.setAttribute('aria-expanded','true');}}
  function close(){clearTimeout(t);mega.hidden=true;if(btn){btn.setAttribute('aria-expanded','false');}}
  function later(){clearTimeout(t);t=setTimeout(close,240);}
  /* hover opens it only for a real mouse; touch and keyboard use the disclosure button */
  if(fine){[link,mega,btn].forEach(function(el){if(!el){return;}el.addEventListener('mouseenter',open);el.addEventListener('mouseleave',later);});}
  if(btn){btn.addEventListener('click',function(){if(mega.hidden){open();var a=mega.querySelector('a');if(a){a.focus();}}else{close();}});}
  link.addEventListener('keydown',function(e){if(e.key==='ArrowDown'){e.preventDefault();open();var a=mega.querySelector('a');if(a){a.focus();}}if(e.key==='Escape'){close();}});
  mega.addEventListener('keydown',function(e){if(e.key==='Escape'){close();(btn||link).focus();}});
  D.addEventListener('focusin',function(e){if(!mine(e.target)){close();}});
  D.addEventListener('pointerdown',function(e){if(!mine(e.target)){close();}});
  mega.addEventListener('click',function(e){if(e.target.closest('a')){close();}});
  link.addEventListener('click',close);
  window.addEventListener('hashchange',close);
});

/* ---------- mobile overlay: add the grouped client links under the mirrored ones ---------- */
safe('overlay',function(){
  var panel=$('#rt-nav-panel'),mega=$('#mega'),toggle=$('[data-nav-toggle]');if(!panel||!mega){return;}
  var wrap=D.createElement('div');wrap.className='mm-mobile';
  $$('#mega > div').forEach(function(col,i){var g=col.cloneNode(true);g.className='mm-group';g.style.setProperty('--i',String(i+6));wrap.appendChild(g);});
  var cta=D.createElement('a');cta.className='btn btn--light mm-group';cta.href='#cost-estimator';cta.textContent='Get Estimate';cta.style.setProperty('--i','12');wrap.appendChild(cta);
  panel.appendChild(wrap);
  wrap.addEventListener('click',function(e){if(e.target.closest('a')){setTimeout(function(){if(!panel.hidden&&toggle){toggle.click();}},0);}});
});

/* ---------- buttons: pointer halo, focus parking, click ripple ---------- */
safe('buttons',function(){
  D.addEventListener('pointermove',function(e){if(!fine){return;}var b=e.target.closest&&e.target.closest('.btn');if(!b){return;}var r=b.getBoundingClientRect();b.style.setProperty('--hx',(e.clientX-r.left)+'px');b.style.setProperty('--hy',(e.clientY-r.top)+'px');},{passive:true});
  D.addEventListener('focusin',function(e){var b=e.target.closest&&e.target.closest('.btn');if(b){b.style.setProperty('--hx','50%');b.style.setProperty('--hy','50%');}});
  D.addEventListener('pointerdown',function(e){if(reduce){return;}var b=e.target.closest&&e.target.closest('.btn');if(!b){return;}var r=b.getBoundingClientRect(),s=D.createElement('span'),d=Math.sqrt(r.width*r.width+r.height*r.height)*2;s.className='ripple';s.style.width=d+'px';s.style.height=d+'px';s.style.left=(e.clientX-r.left)+'px';s.style.top=(e.clientY-r.top)+'px';b.appendChild(s);setTimeout(function(){if(s.parentNode){s.parentNode.removeChild(s);}},600);});
});

/* ---------- generic tablist ---------- */
function tabs(list,onSelect,opts){
  var ts=$$('[role="tab"]',list);
  function select(i,focus){ts.forEach(function(t,n){var on=n===i;t.classList.toggle('is-active',on);t.setAttribute('aria-selected',on?'true':'false');t.tabIndex=on?0:-1;});if(focus){ts[i].focus();}if(onSelect){onSelect(i,ts[i]);}}
  ts.forEach(function(t,i){
    t.addEventListener('click',function(){select(i);});
    t.addEventListener('keydown',function(e){var k=e.key,n=null;if(k==='ArrowRight'||k==='ArrowDown'){n=(i+1)%ts.length;}else if(k==='ArrowLeft'||k==='ArrowUp'){n=(i-1+ts.length)%ts.length;}else if(k==='Home'){n=0;}else if(k==='End'){n=ts.length-1;}
      if(n!==null){e.preventDefault();ts.forEach(function(x){x.tabIndex=-1;});ts[n].tabIndex=0;ts[n].focus();if(!opts||!opts.manual){select(n);}}});
  });
  return {select:select,tabs:ts};
}
function showPanel(tab){var p=D.getElementById(tab.getAttribute('aria-controls'));if(!p){return null;}$$(':scope > [role="tabpanel"]',p.parentNode).forEach(function(x){x.classList.toggle('is-active',x===p);});return p;}

/* ---------- hero: dimension count, mobile fit, exit hand-off (pointer tilt = runtime hover.tilt on #hero-model) ---------- */
safe('hero',function(){
  var hero=$('#hero'),wrap=$('#hero-stage'),stage=wrap&&wrap.querySelector('.stage');if(!hero||!wrap){return;}
  if(!reduce){$$('[data-hcount]').forEach(function(t){var to=+t.getAttribute('data-hcount');t.textContent='0';setTimeout(function(){countTo(t,0,to,800,function(v){return String(Math.round(v));});},600);});}
  function fit(){if(mqMobile.matches){var w=wrap.clientWidth,h=wrap.clientHeight||340;stage.style.setProperty('--ms',Math.min(w/640,h/431).toFixed(3));}else{stage.style.removeProperty('--ms');}}
  fit();window.addEventListener('resize',fit);
  if('IntersectionObserver' in window){
    new IntersectionObserver(function(en){hero.classList.toggle('is-off',!en[0].isIntersecting);}).observe(hero);
    /* exit hand-off: a class flip at 60% visibility; the CSS transition does the motion */
    if(!reduce){new IntersectionObserver(function(en){var e=en[0];hero.classList.toggle('is-exiting',e.intersectionRatio<0.6&&e.boundingClientRect.top<0);},{threshold:[0,0.3,0.6,1]}).observe(hero);}
  }
});

/* ---------- construction services: tab switcher with morphing panel ---------- */
safe('services',function(){
  var list=$('.svc__index');if(!list){return;}
  $$('.scope').forEach(function(s){var sh=D.createElement('span');sh.className='scope__shine';sh.setAttribute('aria-hidden','true');s.appendChild(sh);});
  var t=tabs(list,function(i,tab){var p=showPanel(tab);var sc=p&&p.querySelector('.scope');if(sc&&!reduce){sc.classList.remove('is-shine');void sc.offsetWidth;sc.classList.add('is-shine');}if(mqMobile.matches&&list.scrollTo){list.scrollTo({left:tab.offsetLeft-16,behavior:reduce?'auto':'smooth'});}},{manual:true});
  $$('.scope').forEach(function(s){s.addEventListener('pointerenter',function(){if(reduce){return;}s.classList.remove('is-shine');void s.offsetWidth;s.classList.add('is-shine');});});
  D.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('[data-service]');if(!a){return;}var i=parseInt(a.getAttribute('data-service'),10);if(!isNaN(i)){t.select(i);}});
  $$('[data-enquire]').forEach(function(b){b.addEventListener('click',function(){var p=b.closest('.svc-panel');prefillEnquiry({type:p.getAttribute('data-enquiry-type')},'service');});});
});

/* ---------- construction journey ---------- */
safe('journey',function(){
  var chs=$$('[data-chapter]'),links=$$('#strip a'),marker=$('.strip__marker'),cur=0;
  function mark(i){cur=i;links.forEach(function(a,n){a.classList.toggle('is-current',n===i);});var a=links[i];if(a&&marker){marker.style.setProperty('--mx',a.offsetLeft+'px');marker.style.setProperty('--mw',a.offsetWidth+'px');}}
  mark(0);window.addEventListener('resize',function(){mark(cur);});
  if('IntersectionObserver' in window){var io=new IntersectionObserver(function(en){en.forEach(function(e){if(e.isIntersecting){mark(+e.target.getAttribute('data-chapter'));}});},{rootMargin:'-40% 0px -55% 0px'});chs.forEach(function(c){io.observe(c);});}

  var ft=$('.floortoggle');
  if(ft){
    var pill=$('.floortoggle__pill',ft);
    var place=function(tab){pill.style.setProperty('--pl',tab.offsetLeft+'px');pill.style.setProperty('--pw',tab.offsetWidth+'px');};
    tabs(ft,function(i,tab){var p=showPanel(tab);place(tab);var pn=$('#plan-note');if(pn){pn.textContent='';}$$('.room.is-on').forEach(function(x){x.classList.remove('is-on');x.setAttribute('aria-pressed','false');});if(p&&!reduce){var dl=$$('.dl',p);dl.forEach(function(x){x.style.transition='none';x.style.strokeDashoffset='1';});void p.offsetWidth;dl.forEach(function(x){x.style.transition='';x.style.strokeDashoffset='';});}});
    place(ft.querySelector('[aria-selected="true"]'));window.addEventListener('resize',function(){place(ft.querySelector('[aria-selected="true"]'));});
  }
  var note=$('#plan-note');
  $$('.room').forEach(function(r){r.addEventListener('click',function(){var on=!r.classList.contains('is-on');$$('.room',r.parentNode).forEach(function(x){x.classList.remove('is-on');x.setAttribute('aria-pressed','false');});r.classList.toggle('is-on',on);r.setAttribute('aria-pressed',on?'true':'false');if(note){note.textContent=on?r.getAttribute('data-note'):'';}});});
  $$('.hot__btn').forEach(function(b){var p=D.getElementById(b.getAttribute('aria-controls'));
    b.addEventListener('click',function(){var open=b.getAttribute('aria-expanded')==='true';b.setAttribute('aria-expanded',open?'false':'true');p.hidden=open;});
    b.addEventListener('keydown',function(e){if(e.key==='Escape'){b.setAttribute('aria-expanded','false');p.hidden=true;}});});
});

/* ---------- cost estimator (the hands-on set piece) ---------- */
safe('estimator',function(){
  var root=$('#estimator');if(!root){return;}
  var FLOORN=['Ground','First','Second','Third'];
  var INIT=function(){return {step:1,max:1,type:null,plot:null,cunit:'marla',cval:'',dims:false,len:'',wid:'',floors:1,cov:'',covTouched:false,bedrooms:0,bathrooms:0,kitchens:0,living:0,porch:false,mumty:false,basement:false,wall:false,mumtyArea:'',baseArea:'',baseTouched:false,roof:'Flat slab',quality:null,qnote:'',extras:[],other:''};};
  var E=INIT(),prevE={floors:0,porch:false,wall:false,mumty:false,basement:false},tracked={};
  var rail=$$('.rail__step',root),steps=$$('.estep',root),back=$('[data-est-back]',root),next=$('[data-est-next]',root),zc=$('.zoneC',root),zcToggle=$('.zoneC__toggle',root),needEl=$('#est-need',root);

  function marla(){if(E.plot==='kanal'){return 20;}if(E.plot==='custom'){if(E.cunit==='marla'){return num(E.cval);}if(E.cunit==='kanal'){return num(E.cval)*20;}return 0;}return E.plot?parseFloat(E.plot):0;}
  function feet(){return E.dims||(E.plot==='custom'&&E.cunit==='feet');}
  function area(){if(feet()){var l=num(E.len),w=num(E.wid);return l&&w?l*w:0;}var m=marla(),s=stdValue();return m&&s?m*s:0;}
  function total(){return num(E.cov)*E.floors+(E.mumty?num(E.mumtyArea):0)+(E.basement?num(E.baseArea):0);}
  function finishIncluded(){return ['New House','Complete Construction','Commercial Construction','Additional Floor'].indexOf(E.type)>=0;}
  function extras(){return E.extras.map(function(x){return x==='Other'&&E.other?'Other: '+E.other:x;}).join(', ');}
  function canNext(){switch(E.step){case 1:return !!E.type;case 2:return !!E.plot&&area()>0;case 3:return num(E.cov)>0;case 4:return !!E.quality;default:return true;}}
  /* what is still open, listed on the Results step so the visitor can go back and add it */
  function missing(){var m=[];if(!E.type){m.push('project type');}if(!(area()>0)){m.push('plot size');}if(!(num(E.cov)>0)){m.push('covered area');}if(!E.quality){m.push('construction quality');}return m;}
  function nav(){back.disabled=E.step===1;next.hidden=E.step===6;if(needEl&&canNext()){needEl.textContent='';}}
  function go(n,focus){
    E.step=n;if(n>E.max){E.max=n;}
    steps.forEach(function(s,i){s.classList.toggle('is-active',i===n-1);s.classList.toggle('is-left',i<n-1);});
    rail.forEach(function(t,i){var on=i===n-1;t.classList.toggle('is-active',on);t.setAttribute('aria-selected',on?'true':'false');t.tabIndex=on?0:-1;t.classList.toggle('is-done',!on&&i<E.max-1);t.setAttribute('aria-disabled','false');});
    var sp=$('.rail__spine i',root);if(sp){sp.style.height=((n-1)/5*100)+'%';}
    if(needEl){needEl.textContent='';}
    var mc=$('#est-mcount');if(mc){mc.textContent='Step '+n+' of 6';}$$('.mdots i',root).forEach(function(d,i){d.classList.toggle('is-on',i===n-1);});
    if(mqMobile.matches&&zc&&!zc.dataset.user){zc.classList.toggle('is-collapsed',n===1);zcToggle.setAttribute('aria-expanded',n===1?'false':'true');}
    if(n===6){results();if(window.SSApi&&!tracked.c){tracked.c=1;SSApi.track('estimator_completed','results');}}
    nav();
    if(n===6&&needEl){var ms=missing();needEl.textContent=ms.length?'Still open: '+ms.join(', ')+'. Choose Edit details to add them, or send us what you have.':'';}
    if(focus){var h=$('h3',steps[n-1]);if(h){h.tabIndex=-1;h.focus({preventScroll:!mqMobile.matches});}}
  }
  rail.forEach(function(t,i){
    t.addEventListener('click',function(){if(t.getAttribute('aria-disabled')==='true'){return;}go(i+1);});
    t.addEventListener('keydown',function(e){var d=(e.key==='ArrowDown'||e.key==='ArrowRight')?1:(e.key==='ArrowUp'||e.key==='ArrowLeft')?-1:0;if(!d){return;}e.preventDefault();var j=i+d;while(j>=0&&j<rail.length&&rail[j].getAttribute('aria-disabled')==='true'){j+=d;}if(j>=0&&j<rail.length){rail[j].focus();}});
  });
  back.addEventListener('click',function(){if(E.step>1){go(E.step-1,true);}});
  next.addEventListener('click',function(){
    if(E.step<6){go(E.step+1,true);}
  });
  if(zcToggle){zcToggle.addEventListener('click',function(){zc.dataset.user='1';var c=zc.classList.toggle('is-collapsed');zcToggle.setAttribute('aria-expanded',c?'false':'true');});}

  /* tiles */
  function setVal(key,v){
    if(key==='type'){E.type=v;if(window.SSApi&&!tracked.s){tracked.s=1;SSApi.track('estimator_started','type');}}
    else if(key==='plot'){E.plot=v;$('#est-custom').hidden=v!=='custom';}
    else if(key==='cunit'){E.cunit=v;$('#est-cunit').textContent=v==='kanal'?'Kanal':'Marla';}
    else if(key==='std'){$('#est-own-wrap').hidden=v!=='own';setStd(v,num($('#est-own').value),'est');}
    else if(key==='roof'){E.roof=v;}
    else if(key==='quality'){E.quality=v;$('#est-qnote-wrap').hidden=v!=='Custom';}
    layoutPlot();
  }
  function layoutPlot(){var f=feet();$('#est-dims').hidden=!f;$('#est-cval-wrap').hidden=E.plot==='custom'&&E.cunit==='feet';$('#est-stdq').hidden=E.plot==='custom'&&E.cunit==='feet';var lk=$('#est-dims-link');if(lk){lk.textContent=E.dims?'Use my society’s marla standard instead':'I’ll enter length × width instead';}var tiles=$('[data-group="std"]',root);if(tiles){tiles.style.display=E.dims?'none':'';}}
  $$('[data-group]',root).forEach(function(g){
    var key=g.getAttribute('data-group');
    $$('.tile',g).forEach(function(t){t.addEventListener('click',function(){
      var v=t.getAttribute('data-v');
      if(key==='extras'){var on=t.getAttribute('aria-pressed')!=='true';t.setAttribute('aria-pressed',on?'true':'false');var i=E.extras.indexOf(v);if(on&&i<0){E.extras.push(v);}if(!on&&i>=0){E.extras.splice(i,1);}$('#est-other-wrap').hidden=E.extras.indexOf('Other')<0;}
      else{$$('.tile',g).forEach(function(x){x.setAttribute('aria-checked',x===t?'true':'false');});setVal(key,v);}
      update();
    });});
    if(g.getAttribute('role')==='radiogroup'){g.addEventListener('keydown',function(e){var ts=$$('.tile',g),i=ts.indexOf(D.activeElement),n=null;if(i<0){return;}if(e.key==='ArrowRight'||e.key==='ArrowDown'){n=(i+1)%ts.length;}if(e.key==='ArrowLeft'||e.key==='ArrowUp'){n=(i-1+ts.length)%ts.length;}if(n!==null){e.preventDefault();ts[n].focus();ts[n].click();}});}
  });
  $('#est-dims-link').addEventListener('click',function(){E.dims=!E.dims;layoutPlot();update();if(E.dims){$('#est-len').focus();}});
  var inputs={'#est-cval':'cval','#est-own':null,'#est-len':'len','#est-wid':'wid','#est-cov':'cov','#est-mumty':'mumtyArea','#est-base':'baseArea','#est-qnote':'qnote','#est-other':'other'};
  Object.keys(inputs).forEach(function(sel){var el=$(sel);if(!el){return;}el.addEventListener('input',function(){
    var k=inputs[sel];
    if(sel==='#est-own'){if(SS.std&&SS.std.mode==='own'){setStd('own',num(el.value),'est');}}
    else{E[k]=el.value;}
    if(k==='cov'){E.covTouched=true;}if(k==='baseArea'){E.baseTouched=true;}
    update();
  });});
  /* steppers with odometer roll */
  $$('[data-stepper]',root).forEach(function(s){
    var key=s.getAttribute('data-stepper'),min=+s.getAttribute('data-min'),max=+s.getAttribute('data-max'),bs=$$('button',s),odo=$('.odo',s);
    function set(v,dir){v=Math.max(min,Math.min(max,v));if(v===E[key]){return;}E[key]=v;odo.textContent=v;odo.classList.remove('roll-up','roll-down');void odo.offsetWidth;odo.classList.add(dir>0?'roll-up':'roll-down');if(key==='floors'){$('#est-floornames').textContent=FLOORN.slice(0,v).join(', ');}update();}
    bs[0].addEventListener('click',function(){set(E[key]-1,-1);});bs[1].addEventListener('click',function(){set(E[key]+1,1);});
  });
  $$('[data-switch]',root).forEach(function(b){b.addEventListener('click',function(){var k=b.getAttribute('data-switch');E[k]=!E[k];b.setAttribute('aria-checked',E[k]?'true':'false');if(k==='mumty'){$('#est-mumty-wrap').hidden=!E.mumty;}if(k==='basement'){$('#est-base-wrap').hidden=!E.basement;}update();});});

  /* live drawing */
  var NS='http://www.w3.org/2000/svg',plotEl=$('#zc-plot'),cover=$('#zc-cover'),elev=$('#zc-elev'),cur={w:200,h:120},tw=0,lastDims='';
  function att(el,o){Object.keys(o).forEach(function(k){el.setAttribute(k,o[k]);});}
  function node(tag,o,cls){var e=D.createElementNS(NS,tag);att(e,o);if(cls){e.setAttribute('class',cls);}return e;}
  function geom(){var a=area();if(!a){return null;}var exact=feet()&&num(E.len)&&num(E.wid),w,d;if(exact){d=num(E.len);w=num(E.wid);}else{w=Math.sqrt(a/1.8);d=w*1.8;}return {a:a,d:d,w:w,exact:!!exact};}
  function paint(w,h,g){
    var cx=180,cy=150,x=cx-w/2,y=cy-h/2;
    att(plotEl,{x:x.toFixed(1),y:y.toFixed(1),width:w.toFixed(1),height:h.toFixed(1)});
    var fr=g?Math.min(1,num(E.cov)/g.a):0,k=Math.sqrt(fr);
    att(cover,{x:(cx-w*k/2).toFixed(1),y:(cy-h*k/2).toFixed(1),width:(w*k).toFixed(1),height:(h*k).toFixed(1)});
    att($('#zc-dx'),{x1:x,y1:y-16,x2:x+w,y2:y-16});att($('#zc-dxa'),{x1:x,y1:y-22,x2:x,y2:y-10});att($('#zc-dxb'),{x1:x+w,y1:y-22,x2:x+w,y2:y-10});att($('#zc-dxt'),{x:cx,y:y-24});
    att($('#zc-dy'),{x1:x-16,y1:y,x2:x-16,y2:y+h});att($('#zc-dya'),{x1:x-22,y1:y,x2:x-10,y2:y});att($('#zc-dyb'),{x1:x-22,y1:y+h,x2:x-10,y2:y+h});var ty=$('#zc-dyt');att(ty,{x:x-26,y:cy,transform:'rotate(-90 '+(x-26)+' '+cy+')'});
    att($('#zc-area'),{y:cy+4});
  }
  function draw(){
    var g=geom(),target={w:200,h:120};
    if(g){var sc=Math.min(2.6,280/g.d,170/g.w);target={w:g.d*sc,h:g.w*sc};}
    var from={w:cur.w,h:cur.h},t0=performance.now(),dur=reduce?0:700;
    cancelAnimationFrame(tw);
    (function step(t){var k=dur?Math.min(1,(t-t0)/dur):1,e=1-Math.pow(1-k,3);cur.w=from.w+(target.w-from.w)*e;cur.h=from.h+(target.h-from.h)*e;paint(cur.w,cur.h,g);if(k<1){tw=requestAnimationFrame(step);}})(t0);
    var key=g?(Math.round(g.d)+'x'+Math.round(g.w)+(g.exact?'e':'')):'';
    if(key!==lastDims){lastDims=key;
      var dx=$('#zc-dxt'),dy=$('#zc-dyt'),ar=$('#zc-area'),pre=g&&!g.exact?'≈ ':'';
      if(g){countTo(dx,0,g.d,700,function(v){return pre+Math.round(v)+' FT';});countTo(dy,0,g.w,700,function(v){return pre+Math.round(v)+' FT';});countTo(ar,0,g.a,700,function(v){return fmt(v)+' SQ FT';});}
      else{dx.textContent='— FT';dy.textContent='— FT';ar.textContent='— SQ FT';}
      $('#zc-note').textContent=g&&!g.exact?'INDICATIVE PROPORTION':'';
    }
    var ro=g?fmt(g.a)+' SQ FT':'— SQ FT';$('#zc-readout').textContent=ro;$('#zc-mread').textContent=ro;
    /* elevation */
    while(elev.firstChild){elev.removeChild(elev.firstChild);}
    var G=420,FH=24,bx=120,bw=150;
    for(var i=0;i<E.floors;i++){var r=node('rect',{x:bx,y:G-(i+1)*FH,width:bw,height:FH-2},'zc-floor'+(i>=prevE.floors?' is-new':''));if(i>=prevE.floors){r.style.animationDelay=((i-prevE.floors)*120)+'ms';}elev.appendChild(r);var tx=node('text',{x:bx+bw+8,y:G-i*FH-8},'t-draft t-muted');tx.setAttribute('font-size','9');tx.textContent=FLOORN[i].toUpperCase();elev.appendChild(tx);}
    if(E.mumty){elev.appendChild(node('rect',{x:bx+bw-52,y:G-E.floors*FH-18,width:46,height:16},'zc-floor'+(!prevE.mumty?' is-new':'')));var mt=node('text',{x:bx+bw+8,y:G-E.floors*FH-6},'t-draft t-muted');mt.setAttribute('font-size','9');mt.textContent='MUMTY';elev.appendChild(mt);}
    if(E.basement){elev.appendChild(node('rect',{x:bx,y:G+3,width:bw,height:22},'zc-base'));var bt=node('text',{x:bx+bw+8,y:G+18},'t-draft t-muted');bt.setAttribute('font-size','9');bt.textContent='BASEMENT';elev.appendChild(bt);}
    if(E.porch){var p=node('path',{d:'M'+(bx-62)+' '+(G-FH)+'H'+bx+'M'+(bx-60)+' '+(G-FH)+'V'+G,pathLength:'1'},'zc-extra'+(!prevE.porch?' is-new':''));elev.appendChild(p);var pt=node('text',{x:bx-60,y:G+16},'t-draft t-muted');pt.setAttribute('font-size','9');pt.textContent='CAR PORCH';elev.appendChild(pt);}
    if(E.wall){elev.appendChild(node('path',{d:'M24 '+G+'V'+(G-12)+'H44M84 '+(G-12)+'H336V'+G+'M44 '+(G-12)+'V'+G+'M84 '+(G-12)+'V'+G,pathLength:'1'},'zc-extra'+(!prevE.wall?' is-new':'')));elev.appendChild(node('path',{d:'M46 '+(G-10)+'H82M46 '+(G-5)+'H82',pathLength:'1'},'zc-extra'+(!prevE.wall?' is-new':'')));}
    prevE={floors:E.floors,porch:E.porch,wall:E.wall,mumty:E.mumty,basement:E.basement};
    swatches();
  }
  var SW={
    Economy:[['var(--paper)','Plain plaster'],['var(--concrete)','Cement floor'],['var(--sage)','Basic paint']],
    Standard:[['var(--paper-warm)','Fine plaster'],['linear-gradient(90deg,var(--white) 48%,var(--concrete-shade) 48% 52%,var(--white) 52%)','Porcelain'],['var(--sage)','Emulsion']],
    Premium:[['var(--paper-warm)','Fine plaster'],['linear-gradient(135deg,var(--white),var(--concrete-shade))','Porcelain / marble'],['repeating-linear-gradient(95deg,var(--gold-brass) 0 3px,var(--gold) 3px 7px)','Timber']],
    Luxury:[['linear-gradient(135deg,var(--concrete),var(--concrete-dark))','Stone'],['repeating-linear-gradient(95deg,var(--gold-brass) 0 3px,var(--gold) 3px 7px)','Timber'],['radial-gradient(circle at 35% 35%,var(--gold-light),var(--gold-deep))','Brass fittings']],
    Custom:[['var(--paper)','Your choice'],['var(--white)','Your choice'],['var(--sage)','Your choice']]
  };
  var lastQ=null;
  function swatches(){if(E.quality===lastQ){return;}lastQ=E.quality;var qt=null;$$('[data-group="quality"] .tile',root).forEach(function(t){if(t.getAttribute('data-v')===E.quality){qt=t;}});var set=qt&&qt.getAttribute('data-cms-swatches')?JSON.parse(qt.getAttribute('data-cms-swatches')):SW[E.quality];$$('#zc-sw .zc-sw').forEach(function(s,i){var it=$('i',s),lb=$('.draft',s);if(set){it.style.background=set[i][0];lb.textContent=set[i][1];}else{it.style.background='';lb.textContent=i===0?'Choose quality':'—';}});}
  function update(){
    var a=area();
    if(!E.covTouched&&a>0){E.cov=String(Math.round(a));$('#est-cov').value=E.cov;}
    if(E.basement&&!E.baseTouched){E.baseArea=E.cov;$('#est-base').value=E.cov;}
    draw();nav();
  }
  function results(){
    var a=area(),c=total(),fi=finishIncluded();
    var R=function(k){return root.querySelector('[data-res="'+k+'"]');};
    countTo(R('plot'),0,a,1100);countTo(R('covered'),0,c,1100);
    R('type').textContent=E.type||'—';R('quality').textContent=(E.quality||'—')+(E.quality==='Custom'&&E.qnote?' - '+E.qnote:'');
    countTo(R('red'),0,c,1100,function(v){return fmt(v)+' sq ft';});
    /* a red-structure job stops at the bare brick shell: plastering (grey) is arranged separately */
    if(E.type==='Red Structure'){R('grey').textContent='Arranged separately';}else{countTo(R('grey'),0,c,1100,function(v){return fmt(v)+' sq ft';});}
    if(fi){countTo(R('finish'),0,c,1100,function(v){return fmt(v)+' sq ft';});}else{R('finish').textContent=(E.type==='Grey Structure'||E.type==='Red Structure')?'Arranged separately':'Assessed on site';}
    R('extra').textContent=extras()||'None selected';
    if(E.mumty&&!num(E.mumtyArea)){R('extra').textContent+=' · Add your mumty area in step 3 to include it';}
    var ring=$('#est-ring');ring.classList.remove('is-on');void ring.offsetWidth;ring.classList.add('is-on');
    /* M7: money figures only ever come from the API (0.1 rule 6); until it answers with prices_visible, the no-rates panel stays */
    $('#est-money').hidden=true;$('#est-norates').hidden=false;
    if(window.SSApi&&c>0){SSApi.calculate(SSApi.buildInput(E,SS.std,root),function(d){var ok=E.step===6&&SSApi.fillMoney(root,d);$('#est-money').hidden=!ok;$('#est-norates').hidden=ok;});}
  }
  function quote(){
    var a=area(),plotStr;
    if(feet()){plotStr=num(E.len)+' × '+num(E.wid)+' ft';}else if(E.plot==='kanal'){plotStr='1 Kanal';}else if(E.plot==='custom'){plotStr=E.cval+' '+(E.cunit==='kanal'?'Kanal':'Marla');}else{plotStr=E.plot+' Marla';}
    if(a){plotStr+=' ('+fmt(a)+' sq ft'+(!feet()&&stdValue()?' at '+stdValue()+' sq ft per marla':'')+')';}
    var typeMap={'New House':'New House','Red Structure':'Red Structure','Grey Structure':'Grey Structure','Complete Construction':'Complete Construction','Commercial Construction':'Commercial Construction','Renovation':'Renovation & Remodeling','Additional Floor':'Additional Floor'};
    var floorsSel=E.floors===1?'Ground only':E.floors===2?(E.mumty?'Ground + First + Mumty':'Ground + First'):'Three or more';
    var ctype=E.type==='Red Structure'?'Red structure':E.type==='Grey Structure'?'Grey structure':(E.type==='Complete Construction'||E.type==='New House')?'Complete construction':'';
    var details=['From the cost estimator:','Project type: '+(E.type||'Not chosen yet'),'Plot: '+plotStr,'Floors: '+E.floors+' ('+FLOORN.slice(0,E.floors).join(', ')+')','Covered area per floor: '+fmt(num(E.cov))+' sq ft','Total covered area: '+fmt(total())+' sq ft','Rooms: '+E.bedrooms+' bedrooms, '+E.bathrooms+' bathrooms, '+E.kitchens+' kitchen, '+E.living+' living / TV lounge','Car porch: '+(E.porch?'Yes':'No')+' · Mumty: '+(E.mumty?'Yes':'No')+' · Basement: '+(E.basement?'Yes':'No')+' · Boundary wall & gate: '+(E.wall?'Yes':'No'),'Roof: '+E.roof,'Quality: '+(E.quality||'')+(E.qnote?' - '+E.qnote:''),'Additional: '+(extras()||'None')].join('\n');
    prefillEnquiry({type:typeMap[E.type]||'',plot:plotStr,floors:floorsSel,ctype:ctype,details:details},'estimator');
  }
  $$('[data-est-quote]',root).forEach(function(b){b.addEventListener('click',quote);});
  $('[data-est-edit]',root).addEventListener('click',function(){go(1,true);});
  $('[data-est-restart]',root).addEventListener('click',function(){
    E=INIT();lastQ='x';
    $$('.tile',root).forEach(function(t){if(t.hasAttribute('aria-pressed')){t.setAttribute('aria-pressed','false');}else{t.setAttribute('aria-checked','false');}});
    $$('[data-group="cunit"] .tile',root).forEach(function(t,i){t.setAttribute('aria-checked',i===0?'true':'false');});
    $$('[data-group="roof"] .tile',root).forEach(function(t,i){t.setAttribute('aria-checked',i===0?'true':'false');});
    $$('input,textarea',root).forEach(function(i){i.value='';});
    $$('[data-stepper]',root).forEach(function(s){$('.odo',s).textContent=s.getAttribute('data-min');});
    $$('[data-switch]',root).forEach(function(b){b.setAttribute('aria-checked','false');});
    ['#est-custom','#est-own-wrap','#est-dims','#est-mumty-wrap','#est-base-wrap','#est-qnote-wrap','#est-other-wrap'].forEach(function(s){$(s).hidden=true;});
    $('#est-floornames').textContent='Ground';setStd(null,0,'est');layoutPlot();
    E.max=1;go(1);update();
  });
  SS.listeners.push({src:'est',fn:function(){var m=SS.std?SS.std.mode:'';$$('[data-group="std"] .tile',root).forEach(function(t){t.setAttribute('aria-checked',t.getAttribute('data-v')===m?'true':'false');});$('#est-own-wrap').hidden=m!=='own';if(m==='own'&&SS.std.own){$('#est-own').value=SS.std.own;}update();}});
  go(1);update();
});

/* ---------- AI project assistant (guided, scripted; never prices) ---------- */
safe('assistant',function(){
  var log=$('#as-log'),chips=$('#as-chips'),text=$('#as-text'),send=$('#as-send'),skip=$('#as-skip'),dims=$('#as-dims'),chat=$('#chat');if(!log){return;}
  var lang='en',A={},cur=-1,pendingCity=false,started=false;
  /* M7: questions server-rendered from the CMS (assistant_questions) as inline JSON; the list below is the fallback */
  var QS=$('script[data-cms-assistant]'),QD=null;try{QD=QS?JSON.parse(QS.textContent):null;}catch(_){}
  var Q=QD&&QD.length?QD:[
    {k:'type',label:'Project type',en:'What kind of project is it?',ru:'Aap ka project kis qisam ka hai?',chips:['New house','Red structure','Grey structure','Complete construction','Commercial building','Renovation','Additional floor']},
    {k:'plot',label:'Plot size',en:'What is your plot size? You can give marla, kanal or length × width in feet.',ru:'Aap ka plot kitna bara hai? Marla, kanal ya length × width feet mein bata dein.',chips:['3 Marla','5 Marla','7 Marla','10 Marla','1 Kanal','I\'ll type dimensions']},
    {k:'floors',label:'Floors',en:'How many floors are you planning?',ru:'Kitni manzilein banana chahte hain?',chips:['Ground only','Ground + First','Ground + First + Mumty','More than two']},
    {k:'scope',label:'Construction type',en:'Red structure, grey structure, or complete construction?',ru:'Sirf red structure, grey structure ya complete construction?',chips:['Red structure','Grey structure','Complete construction','Not sure yet']},
    {k:'finish',label:'Finishing',opt:true,en:'What level of finishing do you have in mind?',ru:'Finishing kis level ki chahiye?',chips:['Economy','Standard','Premium','Luxury','Not decided']},
    {k:'city',label:'City and area',en:'Which city and area is the plot in?',ru:'Plot kis sheher aur ilaqay mein hai?',chips:['Gujranwala','Elsewhere in Punjab']},
    {k:'start',label:'Start',en:'When would you like to start?',ru:'Kaam kab shuru karna chahte hain?',chips:['As soon as possible','Within a few months','Later this year','Just planning']},
    {k:'drawings',label:'Drawings',en:'Do you already have architectural drawings?',ru:'Kya aap ke paas naqsha / drawings maujood hain?',chips:['Yes','In progress','No, need help']},
    {k:'budget',label:'Budget range',opt:true,en:'Do you have a budget range in mind?',ru:'Kya aap ne koi budget range socha hai?',chips:['Prefer to discuss']},
    {k:'extras',label:'Anything else',opt:true,en:'Anything else we should know - boundary wall, gate, basement, special rooms?',ru:'Kuch aur batana chahenge - boundary wall, gate, basement ya koi khaas kamra?',chips:[]}
  ];
  var CLOSE={en:'Thank you. Here is your project summary. You can edit anything before sending it.',ru:'Shukriya. Yeh aap ke project ka khulasa hai. Bhejne se pehle aap kuch bhi badal sakte hain.'};
  var LOGO=$('.chat__head img').getAttribute('src');
  function skipQ(i){var sh=['Red structure','Grey structure'];return Q[i].k==='finish'&&(sh.indexOf(A.scope)>=0||sh.indexOf(A.type)>=0);}
  function nextIdx(from){var i;for(i=from+1;i<Q.length;i++){if(!skipQ(i)&&!(Q[i].k in A)){return i;}}for(i=0;i<Q.length;i++){if(!skipQ(i)&&!(Q[i].k in A)){return i;}}return -1;}
  function scroll(){log.scrollTop=log.scrollHeight;}
  function progress(){var n=0;Q.forEach(function(q,i){if(q.k in A||skipQ(i)){n++;}});$$('#as-prog i').forEach(function(s,i){s.classList.toggle('is-on',i<n);});}
  function bot(en,ru,done){var t=D.createElement('div');t.className='typing';t.setAttribute('aria-hidden','true');t.innerHTML='<i></i><i></i><i></i>';log.appendChild(t);scroll();setTimeout(function(){if(t.parentNode){t.parentNode.removeChild(t);}var b=D.createElement('div');b.className='bub bub--bot is-new';b.setAttribute('data-en',en);b.setAttribute('data-ru',ru);b.textContent=lang==='ru'?ru:en;log.appendChild(b);scroll();if(done){done();}},reduce?0:600);}
  function me(i,val){var b=D.createElement('div');b.className='bub bub--me is-new';var s=D.createElement('span');s.textContent=val;var c=D.createElement('button');c.type='button';c.setAttribute('data-en','change');c.setAttribute('data-ru','badlein');c.textContent=lang==='ru'?'badlein':'change';c.setAttribute('aria-label','Change answer: '+Q[i].label);c.addEventListener('click',function(){ask(i);});b.appendChild(s);b.appendChild(c);log.appendChild(b);scroll();}
  function renderChips(q){chips.innerHTML='';q.chips.forEach(function(c){var b=D.createElement('button');b.type='button';b.className='chip';b.textContent=c;b.addEventListener('click',function(){choose(c);});chips.appendChild(b);});}
  function ask(i){cur=i;pendingCity=false;var q=Q[i];renderChips(q);skip.hidden=!q.opt;dims.hidden=true;text.value='';bot(q.en,q.ru);}
  function choose(v){var q=Q[cur];if(!q){return;}
    if(q.k==='plot'&&v==='I\'ll type dimensions'){dims.hidden=false;$('#as-len').focus();return;}
    if(q.k==='city'&&v==='Elsewhere in Punjab'){pendingCity=true;me(cur,v);chips.innerHTML='';bot('Which city and area in Punjab?','Punjab ke kis sheher aur ilaqay mein?');text.focus();return;}
    answer(v);}
  function answer(v){var q=Q[cur];if(!q){return;}if(window.SSApi&&!Object.keys(A).length){SSApi.track('assistant_started',q.k);}if(pendingCity){v='Elsewhere in Punjab - '+v;pendingCity=false;}A[q.k]=v;me(cur,v||'Skipped');progress();dims.hidden=true;var n=nextIdx(cur);if(n<0){summary();}else{ask(n);}}
  function sendText(){var v=text.value.trim();if(!v||cur<0){return;}text.value='';answer(v);}
  send.addEventListener('click',sendText);
  text.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();sendText();}});
  skip.addEventListener('click',function(){if(cur<0){return;}answer('');});
  $('#as-dimsend').addEventListener('click',function(){var l=num($('#as-len').value),w=num($('#as-wid').value);if(!l||!w){$('#as-len').focus();return;}answer(l+' × '+w+' ft');});
  function summary(){
    cur=-1;chips.innerHTML='';skip.hidden=true;
    bot(CLOSE.en,CLOSE.ru,function(){
      var old=$('.summary',log);if(old){old.parentNode.removeChild(old);}
      var card=D.createElement('div');card.className='summary is-new';
      var h='<div class="tb__head"><span class="draft">Project summary</span><img src="'+esc(LOGO)+'" alt="Suleman Sons" height="28"></div><div>';
      Q.forEach(function(q,i){if(skipQ(i)){return;}h+='<div class="tb__row"><label class="draft" for="sm-'+q.k+'">'+esc(q.label)+'</label><input id="sm-'+q.k+'" data-k="'+q.k+'" value="'+esc(A[q.k]||'')+'"></div>';});
      h+='</div><div class="summary__foot"><p class="summary__next">Next: your name and number, then send.</p><button type="button" class="btn btn--primary btn--block" id="as-submit">Submit to Suleman Sons <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>';
      card.innerHTML=h;log.appendChild(card);scroll();
      $$('input',card).forEach(function(inp){inp.addEventListener('input',function(){A[inp.getAttribute('data-k')]=inp.value;});});
      $('#as-submit',card).addEventListener('click',submit);
    });
  }
  function submit(){
    var tm={'New house':'New House','Red structure':'Red Structure','Grey structure':'Grey Structure','Complete construction':'Complete Construction','Commercial building':'Commercial Construction','Renovation':'Renovation & Remodeling','Additional floor':'Additional Floor'};
    var fm={'Ground only':'Ground only','Ground + First':'Ground + First','Ground + First + Mumty':'Ground + First + Mumty','More than two':'Three or more'};
    var det=['From the project assistant:'];Q.forEach(function(q,i){if(!skipQ(i)&&A[q.k]){det.push(q.label+': '+A[q.k]);}});
    prefillEnquiry({type:tm[A.type]||'',plot:A.plot||'',floors:fm[A.floors]||'',ctype:A.scope||'',budget:A.budget&&A.budget!=='Prefer to discuss'?A.budget:'',start:A.start||'',city:A.city||'',details:det.join('\n'),answers:A},'assistant',true);
    if(window.SSApi){SSApi.track('assistant_completed','summary');}
  }
  /* language toggle */
  var seg=$('.seg',chat),thumb=$('.seg__thumb',seg),lb=$$('[data-lang]',seg);
  function placeThumb(){var on=seg.querySelector('[aria-checked="true"]');thumb.style.setProperty('--tl',on.offsetLeft+'px');thumb.style.setProperty('--tw',on.offsetWidth+'px');}
  lb.forEach(function(b){b.addEventListener('click',function(){lang=b.getAttribute('data-lang');lb.forEach(function(x){x.setAttribute('aria-checked',x===b?'true':'false');});placeThumb();
    $$('[data-en]',log).forEach(function(n){n.textContent=n.getAttribute(lang==='ru'?'data-ru':'data-en');});
    log.classList.remove('lang-swap');void log.offsetWidth;log.classList.add('lang-swap');});});
  seg.addEventListener('keydown',function(e){if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();var o=lb.filter(function(x){return x.getAttribute('aria-checked')!=='true';})[0];o.focus();o.click();}});
  placeThumb();window.addEventListener('resize',placeThumb);
  /* greeting types itself once, when the panel is met */
  function start(){if(started){return;}started=true;var g=$('#as-greet');
    if(reduce){ask(0);return;}
    var full=g.getAttribute(lang==='ru'?'data-ru':'data-en'),i=0;g.textContent='';log.setAttribute('aria-busy','true');var caret=D.createElement('span');caret.className='caret';caret.setAttribute('aria-hidden','true');
    var tick=setInterval(function(){i++;g.textContent=full.slice(0,i);g.appendChild(caret);if(i>=full.length){clearInterval(tick);log.removeAttribute('aria-busy');setTimeout(function(){if(caret.parentNode){caret.parentNode.removeChild(caret);}ask(0);},900);}},28);}
  if('IntersectionObserver' in window){var io=new IntersectionObserver(function(en){if(en[0].isIntersecting){start();io.disconnect();}},{threshold:0.35});io.observe(chat);}else{start();}
});

/* ---------- project portfolio: stepped horizontal rail, filters, detail, before/after ---------- */
safe('portfolio',function(){
  var rail=$('#rail'),sec=$('#project-portfolio'),bar=$('#railbar');if(!rail){return;}
  var frames=$$('.frame',rail),dots=$$('.pf__dots [data-dot]',sec),chosen=null,holdUntil=0;
  function vis(){return frames.filter(function(f){return !f.classList.contains('is-out');});}
  function padL(){return parseFloat(getComputedStyle(rail).paddingLeft)||0;}
  function idx(){var vs=vis(),rl=rail.getBoundingClientRect().left+padL(),best=0,bd=Infinity;vs.forEach(function(f,i){var d=Math.abs(f.getBoundingClientRect().left-rl);if(d<bd){bd=d;best=i;}});return best;}
  function mark(){var vs=vis(),i=idx();if(chosen&&Date.now()<holdUntil&&vs.indexOf(chosen)>=0){i=vs.indexOf(chosen);}frames.forEach(function(f){f.classList.toggle('is-active',f===vs[i]);});dots.forEach(function(d,n){var on=frames[n]===vs[i];d.hidden=frames[n].classList.contains('is-out');d.classList.toggle('is-active',on);d.setAttribute('aria-current',on?'true':'false');});if(bar){bar.style.setProperty('--rw',(100/Math.max(1,vs.length))+'%');bar.style.setProperty('--rx',(i*100)+'%');}}
  function goTo(i,smooth){var vs=vis();if(!vs.length){return;}i=Math.max(0,Math.min(vs.length-1,i));var left=vs[i].getBoundingClientRect().left-rail.getBoundingClientRect().left-padL()+rail.scrollLeft;rail.scrollTo({left:left,behavior:smooth&&!reduce?'smooth':'auto'});}
  function hold(){holdUntil=Date.now()+1500;}
  var st;rail.addEventListener('scroll',function(){clearTimeout(st);st=setTimeout(mark,90);},{passive:true});
  dots.forEach(function(d,n){d.addEventListener('click',function(){var vs=vis(),k=vs.indexOf(frames[n]);if(k<0){return;}hold();chosen=frames[n];mark();goTo(k,true);});});
  $('#rail-prev').addEventListener('click',function(){hold();chosen=null;goTo(idx()-1,true);});
  $('#rail-next').addEventListener('click',function(){hold();chosen=null;goTo(idx()+1,true);});
  rail.addEventListener('keydown',function(e){if(e.target!==rail&&!e.target.classList.contains('frame__open')){return;}if(e.key==='ArrowRight'){e.preventDefault();hold();goTo(idx()+1,true);}if(e.key==='ArrowLeft'){e.preventDefault();hold();goTo(idx()-1,true);}});
  ['pointerdown','touchstart'].forEach(function(ev){rail.addEventListener(ev,hold,{passive:true});});
  rail.addEventListener('wheel',function(e){if(Math.abs(e.deltaX)>Math.abs(e.deltaY)){hold();}},{passive:true});

  /* filters */
  tabs($('.filters'),function(i,tab){var cat=tab.getAttribute('data-filter');
    frames.forEach(function(f){var show=cat==='all'||f.getAttribute('data-cat')===cat;if(!show&&!f.classList.contains('is-out')){if(reduce){f.classList.add('is-out');}else{f.classList.add('is-leaving');setTimeout(function(){f.classList.remove('is-leaving');f.classList.add('is-out');mark();},500);}}else if(show){f.classList.remove('is-out','is-leaving');}});
    rail.scrollTo({left:0});setTimeout(mark,540);});
  /* before / after */
  function initBA(ba){var range=$('.ba__range',ba),drag=false;function set(v){ba.style.setProperty('--pos',v+'%');range.value=v;}
    range.addEventListener('input',function(){set(range.value);});
    ba.addEventListener('pointerdown',function(e){drag=true;if(ba.setPointerCapture){ba.setPointerCapture(e.pointerId);}move(e);});
    ba.addEventListener('pointermove',function(e){if(drag){move(e);}});
    ba.addEventListener('pointerup',function(){drag=false;});ba.addEventListener('pointercancel',function(){drag=false;});
    function move(e){var r=ba.getBoundingClientRect();set(Math.max(0,Math.min(100,(e.clientX-r.left)/r.width*100)).toFixed(1));}}
  initBA($('#ba-main'));
  /* detail dialog */
  var dlg=$('#pd'),media=$('#pd-media'),spec=$('#pd-spec'),tgl=$('#pd-toggle'),last=null;
  function view(v){var f=last;if(!f){return;}$$('button',tgl).forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-view')===v?'true':'false');});
    var src=f.getAttribute('data-img'),title=esc(f.getAttribute('data-title'));
    if(v==='drawing'&&src){media.innerHTML='<div class="ba"><svg class="ba__before" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid meet" aria-hidden="true"><use href="#facade"/></svg><img class="ba__after" src="'+esc(src)+'" alt="'+title+'"><span class="ba__lab ba__lab--l draft">Drawing</span><span class="ba__lab ba__lab--r draft">Built</span><input class="ba__range" type="range" min="0" max="100" value="50" aria-label="Compare drawing and built"><span class="ba__handle" aria-hidden="true"><i></i></span></div>';initBA($('.ba',media));}
    else if(src){media.innerHTML='<img src="'+esc(src)+'" alt="'+title+'">';}
    else{media.innerHTML='<svg viewBox="0 0 400 300" class="pd__fallback" role="img" aria-label="'+title+'"><use href="#facade"/></svg>';}}
  $$('button',tgl).forEach(function(b){b.addEventListener('click',function(){view(b.getAttribute('data-view'));});});
  frames.forEach(function(f){$('.frame__open',f).addEventListener('click',function(){
    last=f;$('#pd-title').textContent=f.getAttribute('data-title');spec.innerHTML='';
    [['Type','data-type'],['Scope','data-scope']].forEach(function(r){var v=f.getAttribute(r[1]);if(!v){return;}var dt=D.createElement('dt');dt.className='draft';dt.textContent=r[0];var dd=D.createElement('dd');dd.textContent=v;spec.appendChild(dt);spec.appendChild(dd);});
    $('#pd-scope').textContent='';
    tgl.hidden=!f.getAttribute('data-img');view('built');
    if(typeof dlg.showModal==='function'){dlg.showModal();}else{dlg.setAttribute('open','');}
    if(!reduce&&media.animate){var a=$('.frame__in',f).getBoundingClientRect(),b=media.getBoundingClientRect();if(b.width){media.animate([{transform:'translate('+(a.left-b.left)+'px,'+(a.top-b.top)+'px) scale('+(a.width/b.width)+','+(a.height/b.height)+')',transformOrigin:'0 0'},{transform:'none',transformOrigin:'0 0'}],{duration:700,easing:'cubic-bezier(0.22,1,0.36,1)'});}}
  });});
  function closeD(){if(dlg.open&&dlg.close){dlg.close();}else{dlg.removeAttribute('open');}}
  $('#pd-close').addEventListener('click',closeD);$('#pd-cta').addEventListener('click',closeD);
  dlg.addEventListener('close',function(){if(last){$('.frame__open',last).focus();}});
  dlg.addEventListener('click',function(e){if(e.target===dlg){closeD();}});
  /* scroll signature: crossing each 16% band of the section's vertical travel steps the rail one frame (desktop pointer only; stepped, not scrubbed, not pinned) */
  if(!reduce&&fine&&'IntersectionObserver' in window){
    if(getComputedStyle(sec).position==='static'){sec.style.position='relative';}
    var bands=[];for(var b=0;b<6;b++){var sn=D.createElement('div');sn.setAttribute('data-rail-band',String(b));sn.setAttribute('aria-hidden','true');sn.style.cssText='position:absolute;left:0;width:1px;height:1px;pointer-events:none;top:'+(10+b*16)+'%';sec.appendChild(sn);bands.push(sn);}
    var bio=new IntersectionObserver(function(en){if(mqMobile.matches||Date.now()<holdUntil){return;}en.forEach(function(x){if(!x.isIntersecting){return;}chosen=null;goTo(+x.target.getAttribute('data-rail-band'),true);});},{rootMargin:'-49% 0px -50% 0px',threshold:0});
    bands.forEach(function(sn){bio.observe(sn);});
  }
  mark();
});

/* ---------- materials: index + morphing detail pane (accordion on phones) ---------- */
safe('materials',function(){
  var idx=$('#mat-idx'),pane=$('#mat-pane');if(!idx||!pane){return;}var home=pane.parentNode;
  function place(){if(mqMobile.matches){var a=idx.querySelector('[aria-selected="true"]');idx.insertBefore(pane,a.nextSibling);}else if(pane.parentNode!==home){home.appendChild(pane);}}
  var t=tabs(idx,function(i,tab){showPanel(tab);if(mqMobile.matches){idx.insertBefore(pane,tab.nextSibling);}});
  place();onMq(place);
  /* step through the guides in order */
  var gp=$('#mat-prev'),gn=$('#mat-next'),gl=t.tabs.length;
  function cur(){var c=0;t.tabs.forEach(function(x,n){if(x.getAttribute('aria-selected')==='true'){c=n;}});return c;}
  if(gn){gn.addEventListener('click',function(){t.select((cur()+1)%gl);});}
  if(gp){gp.addEventListener('click',function(){t.select((cur()-1+gl)%gl);});}
});

/* ---------- plot tools (share the visitor's chosen marla standard with the estimator) ---------- */
safe('tools',function(){
  var std=$('#pt-std'),own=$('#pt-own'),ownW=$('#pt-own-wrap');if(!std){return;}
  var timer;
  function chip(label,v,f){return '<span class="chipres">'+esc(label)+' <b data-to="'+v+'" data-f="'+f+'">'+(f==='r2'?r2(v):fmt(v))+'</b></span>';}
  function help(t){return '<p class="estep__help">'+esc(t)+'</p>';}
  function animate(box){$$('b[data-to]',box).forEach(function(b){var to=parseFloat(b.getAttribute('data-to')),f=b.getAttribute('data-f')==='r2'?r2:fmt;countTo(b,0,to,700,f);});}
  function render(){
    var s=stdValue(),v=parseFloat($('#pt-cv').value),u=$('#pt-cu').value,o1=$('#pt-cv-out');
    if(!(v>0)){o1.innerHTML='';}else if(!s&&u!=='sqft'){o1.innerHTML=help('Choose your marla standard above to convert.');}else{var sq=u==='sqft'?v:u==='kanal'?v*20*s:v*s;o1.innerHTML=(s?chip('Marla',sq/s,'r2')+chip('Kanal',sq/s/20,'r2'):'')+chip('Sq ft',sq,'i')+(!s?help('Choose your marla standard above to see marla and kanal.'):'');animate(o1);}
    var l=parseFloat($('#pt-l').value),w=parseFloat($('#pt-w').value),o2=$('#pt-pa-out');
    if(l>0&&w>0){o2.innerHTML=chip('Sq ft',l*w,'i')+(s?chip('Marla',l*w/s,'r2'):help('Choose your marla standard above to see marla.'));animate(o2);}else{o2.innerHTML='';}
    var cf=parseFloat($('#pt-cf').value),fl=parseInt($('#pt-fl').value,10),mu=parseFloat($('#pt-mu').value)||0,o3=$('#pt-ca-out');
    if(cf>0&&fl>0){o3.innerHTML=chip('Total covered area (sq ft)',cf*fl+mu,'i');animate(o3);}else{o3.innerHTML='';}
  }
  function later(){clearTimeout(timer);timer=setTimeout(render,250);}
  ['#pt-cv','#pt-l','#pt-w','#pt-cf','#pt-fl','#pt-mu'].forEach(function(s){$(s).addEventListener('input',later);});
  $('#pt-cu').addEventListener('change',render);
  std.addEventListener('change',function(){ownW.hidden=std.value!=='own';setStd(std.value||null,num(own.value),'tools');render();});
  own.addEventListener('input',function(){if(std.value==='own'){setStd('own',num(own.value),'tools');}later();});
  SS.listeners.push({src:'tools',fn:function(){std.value=SS.std?SS.std.mode:'';ownW.hidden=std.value!=='own';if(SS.std&&SS.std.mode==='own'&&SS.std.own){own.value=SS.std.own;}render();}});
});

/* ---------- customer reviews: living stack with peel-away ---------- */
safe('reviews',function(){
  var stack=$('#stack'),sec=$('#customer-reviews');if(!stack){return;}
  var sheets=$$('.sheetq',stack),ticks=$$('.ticks [role="tab"]'),wash=$('.rev__wash'),wrap=stack.parentNode,order=[0,1,2,3],timer=null,paused=false,userPaused=false,busy=false,inView=false,pb=$('#rv-pause');
  /* any manual move stops the rotation for good; the pause toggle can restart it */
  function halt(){userPaused=true;if(pb){pb.setAttribute('aria-pressed','true');}}
  function size(){var h=0;sheets.forEach(function(s){h=Math.max(h,s.offsetHeight);});stack.style.setProperty('--stack-h',(h+32)+'px');}
  function layout(){order.forEach(function(si,pos){var s=sheets[si];s.setAttribute('data-pos',String(pos));s.classList.toggle('is-active',pos===0);s.setAttribute('aria-hidden',pos===0?'false':'true');});ticks.forEach(function(t,i){var on=i===order[0];t.setAttribute('aria-selected',on?'true':'false');t.tabIndex=on?0:-1;});if(wash){wash.style.setProperty('--wx',(38+order[0]*8)+'%');}}
  function next(){if(busy){return;}var front=sheets[order[0]];if(reduce){order.push(order.shift());layout();return;}busy=true;front.classList.add('is-peel');setTimeout(function(){front.classList.remove('is-peel');order.push(order.shift());layout();busy=false;},700);}
  function prev(){if(busy){return;}order.unshift(order.pop());layout();}
  function goTo(i){var n=0;while(order[0]!==i&&n<4){order.push(order.shift());n++;}layout();}
  ticks.forEach(function(t,i){t.addEventListener('click',function(){halt();goTo(i);});t.addEventListener('keydown',function(e){if(e.key==='ArrowRight'){e.preventDefault();halt();next();ticks[order[0]].focus();}if(e.key==='ArrowLeft'){e.preventDefault();halt();prev();ticks[order[0]].focus();}});});
  $('#rv-next').addEventListener('click',function(){halt();next();});$('#rv-prev').addEventListener('click',function(){halt();prev();});
  if(pb){pb.addEventListener('click',function(){userPaused=!userPaused;pb.setAttribute('aria-pressed',userPaused?'true':'false');});}
  wrap.addEventListener('touchstart',function(){halt();},{passive:true});
  wrap.addEventListener('mouseenter',function(){paused=true;});wrap.addEventListener('mouseleave',function(){paused=false;stack.style.setProperty('--sx','0');stack.style.setProperty('--sy','0');});
  wrap.addEventListener('focusin',function(){paused=true;});wrap.addEventListener('focusout',function(){paused=false;});
  if(fine&&!reduce){wrap.addEventListener('pointermove',function(e){var r=stack.getBoundingClientRect();stack.style.setProperty('--sx',(((e.clientX-r.left)/r.width-0.5)*2).toFixed(3));stack.style.setProperty('--sy',(((e.clientY-r.top)/r.height-0.5)*2).toFixed(3));});}
  var sx0=null;stack.addEventListener('touchstart',function(e){sx0=e.touches[0].clientX;},{passive:true});stack.addEventListener('touchend',function(e){if(sx0===null){return;}var dx=e.changedTouches[0].clientX-sx0;if(Math.abs(dx)>40){halt();if(dx<0){next();}else{prev();}}sx0=null;},{passive:true});
  if('IntersectionObserver' in window){new IntersectionObserver(function(en){inView=en[0].isIntersecting;if(inView){setTimeout(function(){sec.classList.add('is-ready');},1500);}}).observe(sec);}else{inView=true;}
  /* auto-advance only with a real mouse (hover pauses it); touch visitors move the sheets themselves */
  if(!reduce&&fine){timer=setInterval(function(){if(!paused&&!userPaused&&inView&&!D.hidden){next();}},7000);}else if(pb){pb.hidden=true;}
  layout();size();window.addEventListener('resize',size);
  if(D.fonts&&D.fonts.ready){D.fonts.ready.then(size);}
});

/* ---------- FAQs: one answer open per column ---------- */
safe('faq',function(){
  /* every answer reads by default on desktop; phones start with the first answer of each column open */
  if(mqMobile.matches){$$('[data-faqcol]').forEach(function(col){$$('.qa',col).forEach(function(q,i){if(i===0){return;}q.classList.remove('is-open');var qb=$('.qa__q',q);if(qb){qb.setAttribute('aria-expanded','false');}});});}
  $$('.qa__q').forEach(function(b){b.addEventListener('click',function(){
    var qa=b.closest('.qa'),col=qa.closest('[data-faqcol]'),open=!qa.classList.contains('is-open');
    qa.classList.add('is-anim');
    if(open&&col){$$('.qa.is-open',col).forEach(function(o){if(o===qa){return;}o.classList.remove('is-open');var ob=$('.qa__q',o);if(ob){ob.setAttribute('aria-expanded','false');}});}
    qa.classList.toggle('is-open',open);b.setAttribute('aria-expanded',open?'true':'false');
  });});
});

/* ---------- project enquiry: validation, upload, confirmation ---------- */
safe('enquiry',function(){
  var form=$('#enq-form'),panel=$('#formpanel'),conf=$('#confirm');if(!form){return;}
  if(window.SSApi){SSApi.hidden(form);}
  $$('.field',form).forEach(function(f){var inp=$('.input',f),er=$('.err',f);if(inp&&er){er.id=inp.id+'-err';inp.setAttribute('aria-describedby',er.id);}});
  function msg(f,t){var e=$('.err',f);if(!e){return;}if(t){$('span',e).textContent=t;e.hidden=false;f.classList.add('is-bad');}else{e.hidden=true;f.classList.remove('is-bad');}}
  function check(inp){var f=inp.closest('.field'),v=inp.value.trim(),t='';
    if(inp.required&&!v){t='Please fill in this field.';}
    else if(inp.getAttribute('data-validate')==='phone'&&v){if(!/^(\+923\d{9}|03\d{9})$/.test(v.replace(/[\s-]/g,''))){t='Please enter a Pakistani mobile number, for example 03XX XXXXXXX.';}}
    else if(inp.getAttribute('data-validate')==='email'&&v){if(!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)){t='Please check this email address.';}}
    msg(f,t);if(t){inp.setAttribute('aria-invalid','true');}else{inp.removeAttribute('aria-invalid');}return !t;}
  $$('.input',form).forEach(function(i){if(!(i.required||i.getAttribute('data-validate'))){return;}i.addEventListener('blur',function(){check(i);});i.addEventListener('input',function(){if(i.closest('.field').classList.contains('is-bad')){check(i);}});i.addEventListener('change',function(){if(i.closest('.field').classList.contains('is-bad')){check(i);}});});
  var file=$('#f-file'),drop=$('#drop');
  function showFile(){var f=file.files&&file.files[0];$('#drop-file').hidden=!f;$('#drop-text').hidden=!!f;$('#drop-name').textContent=f?f.name:'';}
  file.addEventListener('change',showFile);
  ['dragenter','dragover'].forEach(function(ev){drop.addEventListener(ev,function(e){e.preventDefault();drop.classList.add('is-over');});});
  ['dragleave','drop'].forEach(function(ev){drop.addEventListener(ev,function(){drop.classList.remove('is-over');});});
  drop.addEventListener('drop',function(e){e.preventDefault();if(e.dataTransfer&&e.dataTransfer.files.length){try{file.files=e.dataTransfer.files;}catch(_){}showFile();}});
  $('#drop-remove').addEventListener('click',function(e){e.preventDefault();e.stopPropagation();file.value='';showFile();});
  $('#prefill-clear').addEventListener('click',function(){form.reset();showFile();$('#prefill').hidden=true;$$('.field',form).forEach(function(f){msg(f,'');});});
  var ho=$('#handoff'),fe=$('#enq-err'),sendBtn=$('[type="submit"]',form);
  var FAIL='We couldn’t send this right now. Your details are still here — please try again shortly.';
  var UNSENT=FAIL;
  function fail(t){if(!fe){return;}if(t){$('span',fe).textContent=t;fe.hidden=false;fe.scrollIntoView({block:'center',behavior:reduce?'auto':'smooth'});}else{fe.hidden=true;}}
  function busy(on){if(sendBtn){sendBtn.disabled=on;sendBtn.setAttribute('aria-busy',on?'true':'false');}}
  /* no endpoint: hand the visitor a pre-filled message to send themselves */
  function handoff(fd){
    var L={name:'Name',phone:'Phone / WhatsApp',email:'Email',location:'Location',projectType:'Project type',plotSize:'Plot size',floors:'Floors',constructionType:'Construction type',budget:'Budget range',start:'Expected start',details:'Details'},lines=['Project enquiry for Suleman Sons'];
    Object.keys(L).forEach(function(k){var v=fd.get(k);if(typeof v==='string'&&v.trim()){lines.push(L[k]+': '+v.trim());}});
    var txt=lines.join('\n'),wa=$('#handoff-wa'),ml=$('#handoff-mail');
    wa.hidden=!ENQUIRY_WHATSAPP;if(ENQUIRY_WHATSAPP){wa.href='https://wa.me/'+String(ENQUIRY_WHATSAPP).replace(/\D/g,'')+'?text='+encodeURIComponent(txt);}
    ml.hidden=!ENQUIRY_EMAIL;if(ENQUIRY_EMAIL){ml.href='mailto:'+ENQUIRY_EMAIL+'?subject='+encodeURIComponent('Project enquiry')+'&body='+encodeURIComponent(txt);}
    form.hidden=true;ho.hidden=false;ho.focus();
  }
  $('#handoff-back').addEventListener('click',function(){ho.hidden=true;form.hidden=false;if(sendBtn){sendBtn.focus();}});
  form.addEventListener('submit',function(e){e.preventDefault();var bad=null;
    $$('[required],[data-validate]',form).forEach(function(i){if(!check(i)&&!bad){bad=i;}});
    if(bad){bad.focus();bad.scrollIntoView({block:'center',behavior:reduce?'auto':'smooth'});return;}
    fail('');
    if(window.SSApi){SSApi.stamp();}
    var fd=new FormData(form);
    var done=function(){panel.style.minHeight=panel.offsetHeight+'px';form.hidden=true;conf.hidden=false;conf.focus();};
    /* offline fallback (13.5): WhatsApp / email handoff, else keep the details in this browser */
    var fallback=function(){if(ENQUIRY_WHATSAPP||ENQUIRY_EMAIL){handoff(fd);}else{try{var keep={};fd.forEach(function(v,k){if(typeof v==='string'){keep[k]=v;}});window.localStorage.setItem('ss-enquiry',JSON.stringify(keep));}catch(_){}fail(UNSENT);}};
    /* 422: the API's field messages, verbatim, under their fields (0.1 rule 7) */
    var invalid=function(j){var first=null,rest=[];Object.keys((j&&j.errors)||{}).forEach(function(k){var t=[].concat(j.errors[k])[0],i=form.elements[k],f=i&&i.closest&&i.closest('.field');if(f&&$('.err',f)){msg(f,t);i.setAttribute('aria-invalid','true');if(!first){first=i;}}else{rest.push(t);}});
      if(rest.length||!first){fail(rest.join(' ')||(j&&j.message)||FAIL);}if(first){first.focus();first.scrollIntoView({block:'center',behavior:reduce?'auto':'smooth'});}};
    var send=function(){busy(true);SSApi.post(ENQUIRY_ENDPOINT,fd,10000).p.then(function(r){busy(false);
      if(r.ok){done();SSApi.track('enquiry_submitted',fd.get('source'));}
      else if(r.status===422||r.status===429){r.json().then(function(j){if(r.status===422){invalid(j);}else{fail((j&&j.message)||FAIL);}},function(){fail(FAIL);});}
      else{fallback();}},function(e){busy(false);SSApi.warn('enquiry',e);fallback();});};
    if(ENQUIRY_ENDPOINT&&window.fetch&&window.SSApi){SSApi.captcha(fd,send);}
    else if(ENQUIRY_ENDPOINT&&window.fetch){busy(true);fetch(ENQUIRY_ENDPOINT,{method:'POST',body:fd}).then(function(r){busy(false);if(r.ok){done();}else{fail(FAIL);}},function(){busy(false);fail(FAIL);});}
    else{fallback();}
  });
});

/* ---------- footer: accordions on phones, year ---------- */
safe('footer',function(){
  $$('.fcol__btn').forEach(function(b){b.addEventListener('click',function(){var c=b.closest('.fcol'),o=c.classList.toggle('is-open');b.setAttribute('aria-expanded',o?'true':'false');});});
  var y=$('#yr');if(y){y.textContent=String(new Date().getFullYear());}
});
})();
