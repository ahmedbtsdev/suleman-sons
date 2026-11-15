{{-- Red structure frame drawing (6.7). The four floor labels are editable (journey chapter extras.svg_labels). --}}
@php $lbl = fn (int $i, string $default): string => (string) ($labels[$i] ?? $default); @endphp
        <svg class="s-frame" viewBox="0 0 640 420" aria-label="Red structure assembling floor by floor: concrete frame and exposed brick walls on the ground floor, first floor and mumty" role="img">
          <path d="M20 400H620" class="s-goldl" stroke-width="1"/>
          <g class="fx-up" data-d="0"><rect x="73" y="280" width="14" height="120" class="f-con s-white" stroke-width=".5"/><rect x="233" y="280" width="14" height="120" class="f-con s-white" stroke-width=".5"/><rect x="393" y="280" width="14" height="120" class="f-con s-white" stroke-width=".5"/><rect x="553" y="280" width="14" height="120" class="f-con s-white" stroke-width=".5"/><path d="M80 285V395M240 285V395M400 285V395M560 285V395" class="s-gold" stroke-width=".7"/></g>
          <g class="fx-x" data-d="600"><rect x="66" y="268" width="508" height="12" class="f-con2"/></g>
          <g class="fx-up" data-d="900"><rect x="87" y="280" width="146" height="120" fill="url(#brickR)"/><rect x="247" y="280" width="146" height="120" fill="url(#brickR)"/><rect x="407" y="280" width="146" height="120" fill="url(#brickR)"/></g>
          <g class="fx" data-d="1000"><path d="M66 268H170" class="s-goldl" stroke-width="1"/><text x="95" y="415" class="t-draft t-goldl">{{ $lbl(0, 'GROUND FLOOR') }}</text></g>
          <g class="fx-up" data-d="1200"><rect x="73" y="160" width="14" height="108" class="f-con s-white" stroke-width=".5"/><rect x="233" y="160" width="14" height="108" class="f-con s-white" stroke-width=".5"/><rect x="393" y="160" width="14" height="108" class="f-con s-white" stroke-width=".5"/><rect x="553" y="160" width="14" height="108" class="f-con s-white" stroke-width=".5"/><path d="M80 165V265M240 165V265M400 165V265M560 165V265" class="s-gold" stroke-width=".7"/></g>
          <g class="fx-x" data-d="1800"><rect x="66" y="148" width="508" height="12" class="f-con2"/></g>
          <g class="fx-up" data-d="2100"><rect x="87" y="160" width="146" height="108" fill="url(#brickR)"/><rect x="247" y="160" width="146" height="108" fill="url(#brickR)"/><rect x="407" y="160" width="146" height="108" fill="url(#brickR)"/></g>
          <g class="fx" data-d="2200"><path d="M66 148H170" class="s-goldl" stroke-width="1"/><text x="74" y="138" class="t-draft t-goldl">{{ $lbl(1, 'FIRST FLOOR') }}</text></g>
          <g class="fx-up" data-d="2400"><rect x="393" y="70" width="14" height="78" class="f-con s-white" stroke-width=".5"/><rect x="553" y="70" width="14" height="78" class="f-con s-white" stroke-width=".5"/></g>
          <g class="fx-x" data-d="2900"><rect x="386" y="58" width="188" height="12" class="f-con2"/></g>
          <g class="fx-up" data-d="3100"><rect x="407" y="70" width="146" height="78" fill="url(#brickR)"/></g>
          <g class="fx" data-d="3200"><path d="M386 58H470" class="s-goldl" stroke-width="1"/><text x="394" y="48" class="t-draft t-goldl">{{ $lbl(2, 'MUMTY') }}</text></g>
          <g class="fx" data-d="3500"><text x="74" y="96" class="t-draft t-goldl">{{ $lbl(3, 'BRICK WALLS · NO PLASTER') }}</text></g>
        </svg>
