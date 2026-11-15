@php
    $fl = $c['form_labels'] ?? [];
    $fo = $c['form_options'] ?? [];
    $err = '<p class="err" hidden><svg aria-hidden="true"><use href="#i-err"/></svg><span></span></p>';
@endphp
<!-- ===================== PROJECT ENQUIRY · SS-13 ===================== -->
<section id="project-enquiry" data-section="project-enquiry" class="sec g-white enq" data-ground="light" data-navground="white" data-draw>
  <div class="container enq__grid" data-stack>
    <div class="enq__intro">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.project-enquiry.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.project-enquiry.lede')>{{ $c['lede'] }}</p>
      <div class="prefill" id="prefill" hidden role="status"><span>{{ $c['prefill_notice'] }}</span><button type="button" id="prefill-clear">{{ $c['prefill_clear'] }}</button></div>
      <ol class="next">
@foreach ($c['next_steps'] ?? [] as $i => $step)
        <li class="fx" data-d="{{ 200 + 140 * $i }}"><div><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></div></li>
@endforeach
      </ol>
    </div>
    <div class="formpanel" id="formpanel" data-reveal="blur">
      <form id="enq-form" novalidate>
        <div class="fgrid">
          <div class="field"><label for="f-name">{{ $fl['name'] }}</label><input class="input" id="f-name" name="name" type="text" autocomplete="name" required>{!! $err !!}</div>
          <div class="field"><label for="f-phone">{{ $fl['phone'] }}</label><input class="input" id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="{{ $fl['phone_placeholder'] }}" required data-validate="phone">{!! $err !!}</div>
          <div class="field"><label for="f-email">{{ $fl['email'] }}</label><input class="input" id="f-email" name="email" type="email" autocomplete="email" data-validate="email">{!! $err !!}</div>
          <div class="field"><label for="f-city">{{ $fl['location'] }}</label><input class="input" id="f-city" name="location" type="text" required>{!! $err !!}</div>
          <div class="field"><label for="f-type">{{ $fl['project_type'] }}</label><select class="input" id="f-type" name="projectType" required><option value="">{{ $fl['project_type_placeholder'] }}</option>@foreach ($fo['project_types'] ?? [] as $o)<option>{{ $o }}</option>@endforeach</select>{!! $err !!}</div>
          <div class="field"><label for="f-plot">{{ $fl['plot_size'] }}</label><input class="input" id="f-plot" name="plotSize" type="text" placeholder="{{ $fl['plot_size_placeholder'] }}" required>{!! $err !!}</div>
          <div class="field"><label for="f-floors">{{ $fl['floors'] }}</label><select class="input" id="f-floors" name="floors"><option value="">{{ $fl['choose'] }}</option>@foreach ($fo['floors'] ?? [] as $o)<option>{{ $o }}</option>@endforeach</select></div>
          <div class="field"><label for="f-ctype">{{ $fl['construction_type'] }}</label><select class="input" id="f-ctype" name="constructionType"><option value="">{{ $fl['choose'] }}</option>@foreach ($fo['construction_types'] ?? [] as $o)<option>{{ $o }}</option>@endforeach</select></div>
          <div class="field"><label for="f-budget">{{ $fl['budget'] }}</label><input class="input" id="f-budget" name="budget" type="text"></div>
          <div class="field"><label for="f-start">{{ $fl['start'] }}</label><select class="input" id="f-start" name="start"><option value="">{{ $fl['choose'] }}</option>@foreach ($fo['start'] ?? [] as $o)<option>{{ $o }}</option>@endforeach</select></div>
          <div class="field full"><label for="f-details">{{ $fl['details'] }}</label><textarea class="input" id="f-details" name="details" rows="5"></textarea></div>
          <div class="field full"><span class="flabel">{{ $fl['file'] }}</span>
            <label class="drop" id="drop"><input type="file" id="f-file" name="drawing" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" aria-label="{{ $fl['file'] }}"><span id="drop-text">{{ $fl['file_drop'] }}</span><span class="drop__file" id="drop-file" hidden><span id="drop-name"></span><button type="button" id="drop-remove">{{ $fl['file_remove'] }}</button></span></label>
          </div>
          <div class="full"><p class="err form-err" id="enq-err" role="alert" hidden><svg aria-hidden="true"><use href="#i-err"/></svg><span></span></p><button class="btn btn--primary btn--block btn--hero" type="submit">{{ $c['submit_label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
        </div>
      </form>
      <div class="confirm" id="confirm" hidden tabindex="-1">
        <svg viewBox="0 0 220 160" aria-hidden="true" data-draw id="confirm-draw"><path class="dl" pathLength="1" d="M20 140H200" data-d="0"/><path class="dl" pathLength="1" d="M40 140V70H180V140" data-d="300"/><path class="dl" pathLength="1" d="M60 90H90V115H60ZM130 90H160V115H130ZM98 140V100H122V140" data-d="600"/><path class="dl" pathLength="1" d="M30 72L110 20L190 72" data-d="1000"/></svg>
        <h3>{{ $c['thank_you_title'] }}</h3>
        <p>{{ $c['thank_you_text'] }}</p>
      </div>
      <div class="handoff" id="handoff" hidden tabindex="-1">
        <h3>{{ $c['handoff_title'] }}</h3>
        <p>{{ $c['handoff_text'] }}</p>
        <div class="actions"><a class="btn btn--primary" id="handoff-wa" href="#project-enquiry" target="_blank" rel="noopener" hidden>{{ $c['handoff_whatsapp_label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a><a class="btn btn--outline" id="handoff-mail" href="#project-enquiry" hidden>{{ $c['handoff_email_label'] }}</a></div>
        <p><button type="button" class="tlink tlink--btn" id="handoff-back">{{ $c['handoff_back_label'] }}</button></p>
      </div>
    </div>
    <ol class="next next--m">
@foreach ($c['next_steps'] ?? [] as $step)
      <li><div><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></div></li>
@endforeach
    </ol>
  </div>
</section>
