<!-- ===================== COST ESTIMATOR · SS-05 (interactive set piece) ===================== -->
@php
    /** @var array<string, mixed> $est  estimator options from track B's tables (PublicEstimatorConfig, 12.6) */
    $est = $vm->estimator;
    // site.js keys of the step-3 switches (data-switch) per add-on key.
    $switchKeys = ['car_porch' => 'porch', 'mumty' => 'mumty', 'basement' => 'basement', 'boundary_wall_gate' => 'wall'];
@endphp
<section id="cost-estimator" data-section="cost-estimator" class="sec g-white est" data-ground="light" data-navground="white">
  <div class="container">
    <div class="est__head">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.cost-estimator.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.cost-estimator.lede')>{{ $c['lede'] }}</p>

    </div>
    <div class="inst" data-reveal="blur" data-stack id="estimator">
      <div class="mstep"><span class="draft mcount" id="est-mcount" role="status">Step 1 of 6</span><span class="mdots" aria-hidden="true"><i class="is-on"></i><i></i><i></i><i></i><i></i><i></i></span></div>
      <div class="rail" role="tablist" aria-orientation="vertical" aria-label="Estimator steps">
        <span class="rail__spine" aria-hidden="true"><i></i></span>
        <button class="rail__step is-active" role="tab" id="est-t-1" aria-controls="est-s-1" aria-selected="true" data-dot><span class="draft">01</span><b>{{ $c['step_labels'][0] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
        <button class="rail__step" role="tab" id="est-t-2" aria-controls="est-s-2" aria-selected="false" tabindex="-1" data-dot><span class="draft">02</span><b>{{ $c['step_labels'][1] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
        <button class="rail__step" role="tab" id="est-t-3" aria-controls="est-s-3" aria-selected="false" tabindex="-1" data-dot><span class="draft">03</span><b>{{ $c['step_labels'][2] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
        <button class="rail__step" role="tab" id="est-t-4" aria-controls="est-s-4" aria-selected="false" tabindex="-1" data-dot><span class="draft">04</span><b>{{ $c['step_labels'][3] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
        <button class="rail__step" role="tab" id="est-t-5" aria-controls="est-s-5" aria-selected="false" tabindex="-1" data-dot><span class="draft">05</span><b>{{ $c['step_labels'][4] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
        <button class="rail__step" role="tab" id="est-t-6" aria-controls="est-s-6" aria-selected="false" tabindex="-1" data-dot><span class="draft">06</span><b>{{ $c['step_labels'][5] ?? '' }}</b><svg class="rail__tick" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8l3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>
      </div>

      <div class="zoneB">
        <div class="zoneB__steps">
          <div class="estep is-active" id="est-s-1" role="tabpanel" aria-labelledby="est-t-1" data-slide>
            <p class="draft estep__label">Step 01 · {{ $c['step_labels'][0] ?? '' }}</p>
            <h3>{{ $c['step_questions'][0] ?? '' }}</h3>
            <div class="tiles" role="radiogroup" aria-label="Project type" data-group="type">
              @foreach ($est['packages'] as $p)
              <button class="tile" type="button" role="radio" aria-checked="false" data-v="{{ $p['name'] }}" data-cms-key="{{ $p['key'] }}">{{ $p['name'] }}</button>
@endforeach
            </div>
          </div>
          <div class="estep" id="est-s-2" role="tabpanel" aria-labelledby="est-t-2" data-slide>
            <p class="draft estep__label">Step 02 · {{ $c['step_labels'][1] ?? '' }}</p>
            <h3>{{ $c['step_questions'][1] ?? '' }}</h3>
            <div class="tiles tiles--3" role="radiogroup" aria-label="Plot size" data-group="plot">
              @foreach ($est['plot_presets'] as $p)
              <button class="tile" type="button" role="radio" aria-checked="false" data-v="{{ ! empty($p['is_kanal']) && $p['marla'] == 20 ? 'kanal' : $p['marla'] }}" data-cms-id="{{ $p['id'] }}">{{ $p['label'] }}</button>
@endforeach
              <button class="tile" type="button" role="radio" aria-checked="false" data-v="custom">Custom</button>
            </div>
            <div class="subq" id="est-custom" hidden>
              <h4>Your plot size</h4>
              <div class="tiles tiles--3" role="radiogroup" aria-label="Unit" data-group="cunit">
                <button class="tile" type="button" role="radio" aria-checked="true" data-v="marla">Marla</button>
                <button class="tile" type="button" role="radio" aria-checked="false" data-v="kanal">Kanal</button>
                <button class="tile" type="button" role="radio" aria-checked="false" data-v="feet">Feet</button>
              </div>
              <div class="field" id="est-cval-wrap"><label for="est-cval">Plot size</label><div class="unitwrap"><input class="input" id="est-cval" type="number" min="0" step="0.25" inputmode="decimal"><span class="unit draft" id="est-cunit">Marla</span></div></div>
            </div>
            <div class="subq" id="est-stdq">
              <h4>Which marla standard does your society use?</h4>
              <p class="estep__help">{{ $c['marla_help'] }}</p>
              <div class="tiles" role="radiogroup" aria-label="Marla standard" data-group="std">
                @foreach ($est['marla_standards'] as $m)
                <button class="tile" type="button" role="radio" aria-checked="false" data-v="{{ $m['sqft'] }}" data-cms-id="{{ $m['id'] }}">{{ $m['label'] }}</button>
@endforeach
@if ($est['allow_custom_marla'])
                <button class="tile" type="button" role="radio" aria-checked="false" data-v="own">Enter my own figure</button>
@endif
              </div>
              <div class="field" id="est-own-wrap" hidden><label for="est-own">Square feet per marla</label><div class="unitwrap"><input class="input" id="est-own" type="number" min="1" step="0.25" inputmode="decimal"><span class="unit draft">sq ft / marla</span></div></div>
              <p class="mt-4"><button type="button" class="tlink tlink--btn" id="est-dims-link">I'll enter length × width instead</button></p>
            </div>
            <div class="fields2" id="est-dims" hidden>
              <div class="field"><label for="est-len">Length (ft)</label><div class="unitwrap"><input class="input" id="est-len" type="number" min="1" step="0.5" inputmode="decimal"><span class="unit draft">ft</span></div></div>
              <div class="field"><label for="est-wid">Width (ft)</label><div class="unitwrap"><input class="input" id="est-wid" type="number" min="1" step="0.5" inputmode="decimal"><span class="unit draft">ft</span></div></div>
            </div>
          </div>
          <div class="estep" id="est-s-3" role="tabpanel" aria-labelledby="est-t-3" data-slide>
            <p class="draft estep__label">Step 03 · {{ $c['step_labels'][2] ?? '' }}</p>
            <h3>{{ $c['step_questions'][2] ?? '' }}</h3>
            <div class="fields2 fields3">
              <div class="field"><span class="flabel" id="lb-floors">Floors</span><div class="stepper" data-stepper="floors" data-min="1" data-max="{{ min(4, (int) $est['max_floors']) }}"><button type="button" aria-label="Fewer floors">−</button><output aria-labelledby="lb-floors"><span class="odo">1</span></output><button type="button" aria-label="More floors">+</button></div><span class="estep__help" id="est-floornames">Ground</span></div>
              <div class="field"><label for="est-cov">Covered area per floor</label><div class="unitwrap"><input class="input" id="est-cov" type="number" min="0" step="1" inputmode="numeric"><span class="unit draft">sq ft</span></div><span class="estep__help">{{ $c['covered_help'] }}</span></div>
              <div class="field"><span class="flabel" id="lb-bed">Bedrooms</span><div class="stepper" data-stepper="bedrooms" data-min="0" data-max="12"><button type="button" aria-label="Fewer bedrooms">−</button><output aria-labelledby="lb-bed"><span class="odo">0</span></output><button type="button" aria-label="More bedrooms">+</button></div></div>
              <div class="field"><span class="flabel" id="lb-bath">Bathrooms</span><div class="stepper" data-stepper="bathrooms" data-min="0" data-max="12"><button type="button" aria-label="Fewer bathrooms">−</button><output aria-labelledby="lb-bath"><span class="odo">0</span></output><button type="button" aria-label="More bathrooms">+</button></div></div>
              <div class="field"><span class="flabel" id="lb-kit">Kitchen</span><div class="stepper" data-stepper="kitchens" data-min="0" data-max="4"><button type="button" aria-label="Fewer kitchens">−</button><output aria-labelledby="lb-kit"><span class="odo">0</span></output><button type="button" aria-label="More kitchens">+</button></div></div>
              <div class="field"><span class="flabel" id="lb-liv">Living / TV lounge</span><div class="stepper" data-stepper="living" data-min="0" data-max="6"><button type="button" aria-label="Fewer lounges">−</button><output aria-labelledby="lb-liv"><span class="odo">0</span></output><button type="button" aria-label="More lounges">+</button></div></div>
            </div>
            <div class="toggles">
              @foreach ($est['building_toggles'] as $t)
@continue(! isset($switchKeys[$t['key']]))
              <button class="switch" type="button" role="switch" aria-checked="false" data-switch="{{ $switchKeys[$t['key']] }}" data-cms-key="{{ $t['key'] }}">{{ $t['label'] }} <i aria-hidden="true"></i></button>
@endforeach
            </div>
            <div class="fields2">
              <div class="field" id="est-mumty-wrap" hidden><label for="est-mumty">Mumty area</label><div class="unitwrap"><input class="input" id="est-mumty" type="number" min="0" step="1" inputmode="numeric" placeholder="From your drawing"><span class="unit draft">sq ft</span></div></div>
              <div class="field" id="est-base-wrap" hidden><label for="est-base">Basement area</label><div class="unitwrap"><input class="input" id="est-base" type="number" min="0" step="1" inputmode="numeric"><span class="unit draft">sq ft</span></div></div>
            </div>
            <div class="subq"><h4>Roof type</h4>
              <div class="tiles" role="radiogroup" aria-label="Roof type" data-group="roof">
                @foreach ($est['roof_types'] as $i => $r)
                <button class="tile" type="button" role="radio" aria-checked="{{ $i === 0 ? 'true' : 'false' }}" data-v="{{ $r }}">{{ $r }}</button>
@endforeach
              </div>
            </div>
          </div>
          <div class="estep" id="est-s-4" role="tabpanel" aria-labelledby="est-t-4" data-slide>
            <p class="draft estep__label">Step 04 · {{ $c['step_labels'][3] ?? '' }}</p>
            <h3>{{ $c['step_questions'][3] ?? '' }}</h3>
            <div class="tiles" role="radiogroup" aria-label="Construction quality" data-group="quality">
              @foreach ($est['quality_tiers'] as $q)
              <button class="tile" type="button" role="radio" aria-checked="false" data-v="{{ $q['name'] }}" data-cms-key="{{ $q['key'] }}"@if ($q['swatches'] !== []) data-cms-swatches="{{ json_encode(array_map(fn ($sw) => [$sw['background'], $sw['label']], $q['swatches'])) }}"@endif>{{ $q['name'] }}</button>
@endforeach
            </div>
            <div class="field" id="est-qnote-wrap" hidden><label for="est-qnote">{{ $c['custom_quality_label'] }}</label><textarea class="input" id="est-qnote" rows="3"></textarea></div>
          </div>
          <div class="estep" id="est-s-5" role="tabpanel" aria-labelledby="est-t-5" data-slide>
            <p class="draft estep__label">Step 05 · {{ $c['step_labels'][4] ?? '' }}</p>
            <h3>{{ $c['step_questions'][4] ?? '' }}</h3>
            <div class="tiles tiles--3" data-group="extras" aria-label="Additional requirements" role="group">
              @foreach ($est['extras'] as $x)
              <button class="tile" type="button" aria-pressed="false" data-v="{{ $x['label'] }}" data-cms-key="{{ $x['key'] }}">{{ $x['label'] }}</button>
@endforeach
            </div>
            <div class="field" id="est-other-wrap" hidden><label for="est-other">{{ $c['other_requirement_label'] }}</label><input class="input" id="est-other" type="text"></div>
          </div>
          <div class="estep" id="est-s-6" role="tabpanel" aria-labelledby="est-t-6" data-slide>
            <p class="draft estep__label">Step 06 · {{ $c['step_labels'][5] ?? '' }}</p>
            <h3>{{ $c['step_questions'][5] ?? '' }}</h3>
            <div class="results">
              <div class="tb">
                <div class="tb__head"><span class="draft">{{ $c['results_heading'] }}</span><x-site.picture :asset="$vm->logo" :alt-override="$vm->general->short_name" height="24" loading="lazy" /></div>
                <dl>
                  <div class="tb__row"><dt class="draft">Plot area</dt><dd><span data-res="plot">—</span> sq ft</dd></div>
                  <div class="tb__row tb__row--total"><dt class="draft">Total covered area</dt><dd><span class="ringfig" id="est-ring"><svg viewBox="0 0 36 36" aria-hidden="true"><circle class="r-bg" cx="18" cy="18" r="15"/><circle class="r-fg" cx="18" cy="18" r="15" pathLength="1"/></svg><span><span data-res="covered">—</span> sq ft</span></span></dd></div>
                  <div class="tb__row"><dt class="draft">Construction type</dt><dd data-res="type">—</dd></div>
                  <div class="tb__row"><dt class="draft">Quality</dt><dd data-res="quality">—</dd></div>
                  <div class="tb__row"><dt class="draft">Stage-wise scope · Red structure</dt><dd><span data-res="red">—</span></dd></div>
                  <div class="tb__row"><dt class="draft">Stage-wise scope · Grey structure</dt><dd><span data-res="grey">—</span></dd></div>
                  <div class="tb__row"><dt class="draft">Finishing</dt><dd><span data-res="finish">—</span></dd></div>
                  <div class="tb__row"><dt class="draft">Additional work</dt><dd data-res="extra">—</dd></div>
                  <div id="est-money" hidden>
                    <div class="tb__row"><dt class="draft">Structure estimate</dt><dd data-res="m-grey">—</dd></div>
                    <div class="tb__row"><dt class="draft">Finishing estimate</dt><dd data-res="m-finish">—</dd></div>
                    <div class="tb__row"><dt class="draft">Additional work estimate</dt><dd data-res="m-extra">—</dd></div>
                    <div class="tb__row"><dt class="draft">Estimated total</dt><dd data-res="m-total">—</dd></div>
                    <div class="tb__row"><dt class="draft">Cost per covered sq ft</dt><dd data-res="m-rate">—</dd></div>
                  </div>
                </dl>
              </div>
              <div class="norates" id="est-norates">
                <p>{{ $c['no_rates_text'] }}</p>
                <button class="btn btn--gold" type="button" data-est-quote>{{ $c['no_rates_cta'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
              </div>
              <p class="prelim" id="est-prelim">{{ $c['prelim_disclaimer'] }}</p>
              <div class="actions">
                <button class="btn btn--outline" type="button" data-est-edit>{{ $c['buttons']['edit'] }}</button>
                <button class="btn btn--outline" type="button" data-est-restart>{{ $c['buttons']['restart'] }}</button>
                <button class="btn btn--primary" type="button" data-est-quote>{{ $c['buttons']['quote'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
              </div>
            </div>
          </div>
        </div>
        <p class="est__need" id="est-need" role="status"></p>
        <div class="zoneB__nav">
          <button class="btn btn--outline" type="button" data-est-back>{{ $c['buttons']['back'] }}</button>
          <button class="btn btn--primary" type="button" data-est-next aria-describedby="est-need">{{ $c['buttons']['continue'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        </div>
      </div>

      <aside class="zoneC" aria-label="Live drawing of your plot">
        <button class="zoneC__toggle" type="button" aria-expanded="true" aria-controls="zc-body"><span>View drawing</span><span class="draft" id="zc-mread">— SQ FT</span></button>
        <div class="zoneC__body" id="zc-body">
          <div class="zoneC__top"><span class="draft">SS-05.1 · Your plot</span><span class="draft readout" id="zc-readout" aria-live="polite">— SQ FT</span></div>
          <svg viewBox="0 0 360 470" id="zc-svg" aria-hidden="true">
            <text x="20" y="18" class="t-draft t-muted">PLAN</text>
            <rect id="zc-plot" class="zc-plot" x="90" y="70" width="200" height="120"/>
            <rect id="zc-cover" class="zc-cover" x="110" y="90" width="0" height="0"/>
            <g id="zc-dimx"><line class="zc-dim" id="zc-dx" x1="90" y1="48" x2="290" y2="48"/><line class="zc-dim" id="zc-dxa" x1="90" y1="42" x2="90" y2="54"/><line class="zc-dim" id="zc-dxb" x1="290" y1="42" x2="290" y2="54"/><text id="zc-dxt" x="190" y="40" text-anchor="middle" class="t-draft t-gold">— FT</text></g>
            <g id="zc-dimy"><line class="zc-dim" id="zc-dy" x1="68" y1="70" x2="68" y2="190"/><line class="zc-dim" id="zc-dya" x1="62" y1="70" x2="74" y2="70"/><line class="zc-dim" id="zc-dyb" x1="62" y1="190" x2="74" y2="190"/><text id="zc-dyt" x="56" y="130" text-anchor="middle" class="t-draft t-gold" transform="rotate(-90 56 130)">— FT</text></g>
            <text id="zc-area" x="190" y="134" text-anchor="middle" class="t-draft t-green">— SQ FT</text>
            <text id="zc-note" x="20" y="262" class="t-draft t-muted" font-size="9"></text>
            <text x="20" y="292" class="t-draft t-muted">ELEVATION</text>
            <g id="zc-elev"></g>
            <line class="zc-ground" x1="20" y1="420" x2="340" y2="420"/>
          </svg>
          <div class="zc-swatches" id="zc-sw" aria-label="Material palette for the chosen quality">
            <div class="zc-sw"><i></i><span class="draft">Choose quality</span></div>
            <div class="zc-sw"><i></i><span class="draft">—</span></div>
            <div class="zc-sw"><i></i><span class="draft">—</span></div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>
