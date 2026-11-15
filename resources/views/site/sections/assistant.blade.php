<!-- ===================== AI PROJECT ASSISTANT · SS-06 ===================== -->
<section id="project-assistant" data-section="ai-project-assistant" class="sec g-sage asst-sec" data-ground="light" data-navground="sage">
  <div class="container asst__grid" data-stack>
    <div class="asst__intro" data-reveal="left">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.project-assistant.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.project-assistant.lede')>{{ $c['lede'] }}</p>
      <p class="lede lede--m">{{ $c['lede_mobile'] }}</p>
      <ul class="asst__list">
@foreach ($c['features'] ?? [] as $feature)
        <li>{{ $feature }}</li>
@endforeach
      </ul>
      <p class="honesty">{{ $c['honesty_note'] }}</p>
      <svg class="asst__plan" viewBox="0 0 180 110" aria-hidden="true" data-draw><path class="dl s-green" pathLength="1" stroke-width="1.2" d="M10 20H110V100H10Z M10 60H60M60 20V100"/><path class="dl s-gold" pathLength="1" stroke-width="1" d="M110 40C140 40 150 30 168 14M150 12H168V30" data-d="300"/></svg>
    </div>
    <div class="chat" id="chat" data-reveal="clip">
      <div class="chat__head">
        <x-site.picture :asset="$vm->logo" :alt-override="$vm->general->short_name" height="28" loading="lazy" />
        <span class="chat__title">{{ $c['chat_title'] }}</span>
        <div class="seg" role="radiogroup" aria-label="Language">
          <span class="seg__thumb" aria-hidden="true"></span>
          <button type="button" role="radio" aria-checked="true" data-lang="en">EN</button>
          <button type="button" role="radio" aria-checked="false" data-lang="ru">Roman Urdu</button>
        </div>
      </div>
      <div class="chat__prog" aria-hidden="true" id="as-prog">{!! str_repeat('<i></i>', count($vm->assistant) ?: 10) !!}</div>
      <div class="transcript" id="as-log" aria-live="polite" aria-label="Conversation">
        <div class="bub bub--bot" data-en="{{ $c['greeting_en'] }}" data-ru="{{ $c['greeting_ru'] }}" id="as-greet">{{ $c['greeting_en'] }}</div>
      </div>
      <div class="composer">
        <div class="chips" id="as-chips" role="group" aria-label="Suggested answers"></div>
        <div class="dimrow" id="as-dims" hidden>
          <input class="input" type="number" id="as-len" placeholder="Length (ft)" aria-label="Length in feet" inputmode="decimal">
          <input class="input" type="number" id="as-wid" placeholder="Width (ft)" aria-label="Width in feet" inputmode="decimal">
          <button class="btn btn--primary" type="button" id="as-dimsend">Send</button>
        </div>
        <div class="composer__row">
          <input class="input" type="text" id="as-text" placeholder="Type your own answer" aria-label="Type your own answer">
          <button class="btn btn--primary" type="button" id="as-send">Send <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
          <button class="btn btn--outline skipbtn" type="button" id="as-skip" hidden>Skip</button>
        </div>
      </div>
    </div>
  </div>
{{-- M7: assistant questions from the CMS (assistant_questions), read by site.js (13.5: the assistant stays fully client-side) --}}
<script type="application/json" data-cms-assistant>@json($vm->assistant)</script>
</section>
