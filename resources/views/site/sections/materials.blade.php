@php $gapDone = false; @endphp
<!-- ===================== MATERIALS & FINISHING GUIDE · SS-09 ===================== -->
<section id="materials-guide" data-section="materials-finishing-guide" class="sec g-paper grain mat" data-ground="light" data-navground="light">
  <div class="container">
    <div class="mat__head">
      <p class="sheet draft">{{ $sheet }}</p>
      <h2 class="h2"@cms('sections.materials-guide.heading')>{{ $c['heading'] }}</h2>
      <p class="lede"@cms('sections.materials-guide.lede')>{{ $c['lede'] }}</p>
    </div>
    <div class="explorer" data-stack>
      <div class="idx" role="tablist" aria-label="Material guides" aria-orientation="vertical" id="mat-idx" data-reveal="left">
@foreach ($vm->materials as $i => $guide)
@if (! $gapDone && $guide->kind !== \App\Enums\MaterialGuideKind::Material)
@php $gapDone = true; @endphp
        <span class="idx__gap" aria-hidden="true"></span>
@endif
        <button class="idx__row{{ $i === 0 ? ' is-active' : '' }}" role="tab" id="mt-{{ $i }}" aria-controls="mp-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"@if ($i > 0) tabindex="-1"@endif data-dot><span class="draft">{{ $guide->number_label }}</span><span>{{ $guide->t('name') }}</span><span class="idx__sum">{{ $guide->t('summary') }}</span></button>
@endforeach
      </div>
      <div class="pane" id="mat-pane">
        <!-- guide entry component -->
@foreach ($vm->materials as $i => $guide)
@php $cmp = $guide->comparisonFor(); @endphp
        <div class="mp{{ $i === 0 ? ' is-active' : '' }}" role="tabpanel" id="mp-{{ $i }}" aria-labelledby="mt-{{ $i }}" data-slide>
@if ($guide->kind === \App\Enums\MaterialGuideKind::Material)
@php $gMedia = $vm->asset($guide->media_asset_id); @endphp
          <div class="mp__top">@if ($guide->visual_type === 'image' && $gMedia)<div class="mp__vis"><x-site.picture :class="$guide->media_class" :asset="$gMedia" :alt-override="$guide->t('media_alt_override')" width="600" height="400" loading="lazy" decoding="async" sizes="(max-width: 900px) 100vw, 30vw" /></div>@elseif ($guide->visual_type === 'texture')<div class="mp__vis {{ $guide->texture_key }}" role="img" aria-label="{{ $guide->t('texture_aria_label') }}"></div>@endif

            <div class="mp__dia">@include('site.partials.svg.material-diagram', ['key' => $guide->diagram_key])</div></div>
          <h3>{{ $guide->t('name') }}</h3>
          <p>{!! \App\Support\HtmlSanitizer::clean((string) $guide->t('body')) !!}</p>
          <table class="cmp"><thead><tr>@foreach ($cmp['columns'] ?? [] as $k => $col)<th scope="col"@if ($k === 0) class="draft"@endif>{{ $col }}</th>@endforeach</tr></thead><tbody>@foreach ($cmp['rows'] ?? [] as $row)<tr><th scope="row" class="draft">{{ $row['label'] }}</th>@foreach ($row['cells'] ?? [] as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
@elseif ($guide->kind === \App\Enums\MaterialGuideKind::StageComparison)
          <h3 class="mp__h0">{!! \App\Support\HtmlSanitizer::clean((string) $guide->t('body')) !!}</h3>
          <table class="cmp">
            <thead><tr>@foreach ($cmp['columns'] ?? [] as $col)<th scope="col">{{ $col }}</th>@endforeach</tr></thead>
            <tbody><tr>
@foreach ($cmp['lists'] ?? [] as $list)
              <td><ul>@foreach ($list as $item)<li>{{ $item }}</li>@endforeach</ul></td>
@endforeach
            </tr></tbody>
          </table>
@else
@php $tools = $cmp['tools'] ?? []; $cfg = $cmp['floor_configs'] ?? []; @endphp
          <h3 class="mp__h0">{!! \App\Support\HtmlSanitizer::clean((string) $guide->t('body')) !!}</h3>
          <div class="tools">
            <div class="tool">
              <h4>{{ $tools['standard'] ?? 'Marla standard' }}</h4>
              <div class="tool__row">
                <div class="field"><label for="pt-std">Marla standard</label><select class="input" id="pt-std"><option value="">Choose your society's standard</option><option value="225">225 sq ft</option><option value="272.25">272.25 sq ft</option><option value="own">Enter my own figure</option></select></div>
                <div class="field" id="pt-own-wrap" hidden><label for="pt-own">Sq ft per marla</label><input class="input" id="pt-own" type="number" min="1" step="0.25" inputmode="decimal"></div>
              </div>
            </div>
            <div class="tool">
              <h4>{{ $tools['converter'] ?? 'Marla converter' }}</h4>
              <div class="tool__row">
                <div class="field"><label for="pt-cv">Value</label><input class="input" id="pt-cv" type="number" min="0" step="0.25" inputmode="decimal"></div>
                <div class="field"><label for="pt-cu">Unit</label><select class="input" id="pt-cu"><option value="marla">Marla</option><option value="kanal">Kanal</option><option value="sqft">Sq ft</option></select></div>
              </div>
              <div id="pt-cv-out" aria-live="polite"></div>
            </div>
            <div class="tool">
              <h4>{{ $tools['plot_area'] ?? 'Plot area calculator' }}</h4>
              <div class="tool__row">
                <div class="field"><label for="pt-l">Length ft</label><input class="input" id="pt-l" type="number" min="0" step="0.5" inputmode="decimal"></div>
                <div class="field"><label for="pt-w">Width ft</label><input class="input" id="pt-w" type="number" min="0" step="0.5" inputmode="decimal"></div>
              </div>
              <div id="pt-pa-out" aria-live="polite"></div>
            </div>
            <div class="tool">
              <h4>{{ $tools['covered_area'] ?? 'Covered area calculator' }}</h4>
              <div class="tool__row">
                <div class="field"><label for="pt-cf">Covered area per floor</label><input class="input" id="pt-cf" type="number" min="0" step="1" inputmode="numeric"></div>
                <div class="field"><label for="pt-fl">Floors</label><input class="input" id="pt-fl" type="number" min="1" max="6" step="1" inputmode="numeric"></div>
                <div class="field"><label for="pt-mu">Mumty</label><input class="input" id="pt-mu" type="number" min="0" step="1" inputmode="numeric" placeholder="sq ft"></div>
              </div>
              <div id="pt-ca-out" aria-live="polite"></div>
            </div>
            <div class="tool">
              <h4>{{ $tools['floor_guide'] ?? 'Floor configuration guide' }}</h4>
              <div class="floorcfg">
                <div><svg viewBox="0 0 120 90" aria-hidden="true"><path d="M10 80H110M20 80V50H100V80M20 50H100" fill="none" stroke="currentColor" stroke-width="1.2"/><text x="60" y="70" text-anchor="middle" class="t-draft t-green" font-size="8">GROUND FLOOR</text></svg><p>{{ $cfg[0] ?? '' }}</p></div>
                <div><svg viewBox="0 0 120 90" aria-hidden="true"><path d="M10 80H110M20 80V25H100V80M20 52H100M70 25V12H96V25" fill="none" stroke="currentColor" stroke-width="1.2"/><text x="60" y="72" text-anchor="middle" class="t-draft t-green" font-size="7">GROUND</text><text x="60" y="44" text-anchor="middle" class="t-draft t-green" font-size="7">FIRST</text></svg><p>{{ $cfg[1] ?? '' }}</p></div>
                <div><svg viewBox="0 0 120 90" aria-hidden="true"><path d="M10 86H110M20 86V16H100V86M20 62H100M20 39H100M72 16V5H96V16" fill="none" stroke="currentColor" stroke-width="1.2"/><text x="60" y="78" text-anchor="middle" class="t-draft t-green" font-size="7">GROUND</text><text x="60" y="55" text-anchor="middle" class="t-draft t-green" font-size="7">FIRST</text><text x="60" y="32" text-anchor="middle" class="t-draft t-green" font-size="7">SECOND</text></svg><p>{{ $cfg[2] ?? '' }}</p></div>
              </div>
            </div>
          </div>
@endif
        </div>
@endforeach
      </div>
    </div>
    <div class="mat__foot">
      <div class="mat__step"><button class="btn btn--outline" type="button" id="mat-prev" aria-controls="mat-pane" aria-label="Previous guide"><svg class="btn__arrow btn__arrow--flip" aria-hidden="true"><use href="#i-arrow"/></svg></button><button class="btn btn--outline" type="button" id="mat-next" aria-controls="mat-pane">{{ $c['next_label'] ?? 'Next guide' }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></button></div>
      <a class="tlink rt-underline" href="{{ $c['footer_link']['href'] }}">{{ $c['footer_link']['label'] }} <svg class="btn__arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>
