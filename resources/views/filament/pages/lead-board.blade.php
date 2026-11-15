<x-filament-panels::page>
    @php($columns = $this->columns())

    <style>
        .ss-board-tools { display:flex; flex-wrap:wrap; gap:.75rem 1.25rem; align-items:center; }
        .ss-board-tools input[type=search] { min-width:16rem; max-width:100%; padding:.45rem .7rem; border-radius:.5rem; border:1px solid rgba(127,127,127,.35); background:transparent; color:inherit; }
        .ss-board { display:flex; gap:.9rem; overflow-x:auto; padding-bottom:.75rem; align-items:flex-start; }
        .ss-col { flex:0 0 17rem; border-radius:.75rem; background:rgba(127,127,127,.08); padding:.6rem; min-height:12rem; transition:outline-color .1s; outline:2px dashed transparent; outline-offset:-2px; }
        .ss-col[data-droppable="1"] { outline-color:rgba(127,127,127,.55); }
        .ss-col[data-over="1"] { outline-color:var(--primary-500, #0E3B2E); background:rgba(127,127,127,.16); }
        .ss-col[data-blocked="1"] { opacity:.45; }
        .ss-col-head { display:flex; justify-content:space-between; align-items:center; gap:.5rem; margin:0 0 .6rem; font-size:.875rem; font-weight:600; }
        .ss-cards { display:grid; gap:.5rem; margin:0; padding:0; list-style:none; }
        .ss-card { border-radius:.6rem; padding:.6rem .7rem; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.08); border:1px solid rgba(127,127,127,.18); font-size:.8rem; line-height:1.35; }
        .dark .ss-card { background:rgba(255,255,255,.05); }
        .ss-card[draggable="true"] { cursor:grab; }
        .ss-card[data-dragging="1"] { opacity:.5; }
        .ss-card a { font-weight:600; text-decoration:none; color:inherit; }
        .ss-card a:hover { text-decoration:underline; }
        .ss-meta { opacity:.75; }
        .ss-card select { margin-top:.4rem; width:100%; font-size:.75rem; padding:.2rem .3rem; border-radius:.4rem; border:1px solid rgba(127,127,127,.35); background:transparent; color:inherit; }
        .ss-more { font-size:.75rem; opacity:.75; margin-top:.5rem; }
    </style>

    <div class="ss-board-tools">
        <label>
            <span class="sr-only">Search leads</span>
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search reference, name, city, project…">
        </label>
        <label style="display:flex;gap:.4rem;align-items:center;font-size:.875rem">
            <input type="checkbox" wire:model.live="onlyMine"> Only my leads
        </label>
        <span style="font-size:.8rem;opacity:.75">Drag a card to another column, or use its "Move to" menu. Only the moves the workflow allows are offered.</span>
    </div>

    <div
        class="ss-board"
        data-lead-board
        x-data="{
            dragging: null,
            allowed: [],
            over: null,
            start(event, id, allowed) {
                this.dragging = id;
                this.allowed = allowed;
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(id));
            },
            end() { this.dragging = null; this.allowed = []; this.over = null; },
            canDrop(status) { return this.dragging !== null && this.allowed.includes(status); },
            drop(status) {
                if (this.canDrop(status)) { $wire.moveLead(this.dragging, status); }
                this.end();
            },
        }"
    >
        @foreach ($columns as $column)
            <section
                class="ss-col"
                wire:key="col-{{ $column['status'] }}"
                data-status="{{ $column['status'] }}"
                aria-label="{{ $column['label'] }}: {{ $column['count'] }} lead(s)"
                x-bind:data-droppable="canDrop('{{ $column['status'] }}') ? '1' : '0'"
                x-bind:data-blocked="dragging !== null && ! canDrop('{{ $column['status'] }}') ? '1' : '0'"
                x-bind:data-over="over === '{{ $column['status'] }}' ? '1' : '0'"
                x-on:dragover="if (canDrop('{{ $column['status'] }}')) { $event.preventDefault(); $event.dataTransfer.dropEffect = 'move'; over = '{{ $column['status'] }}'; }"
                x-on:dragleave="if (over === '{{ $column['status'] }}') { over = null; }"
                x-on:drop.prevent="drop('{{ $column['status'] }}')"
            >
                <h2 class="ss-col-head">
                    <x-filament::badge :color="$column['color']">{{ $column['label'] }}</x-filament::badge>
                    <span data-count style="font-variant-numeric:tabular-nums">{{ $column['count'] }}</span>
                </h2>

                <ul class="ss-cards">
                    @foreach ($column['cards'] as $card)
                        <li
                            class="ss-card"
                            wire:key="lead-{{ $card['id'] }}"
                            data-lead="{{ $card['reference'] }}"
                            @if ($card['can_move'] && $card['allowed'] !== [])
                                draggable="true"
                                x-on:dragstart="start($event, {{ $card['id'] }}, @js(array_column($card['allowed'], 'value')))"
                                x-on:dragend="end()"
                                x-bind:data-dragging="dragging === {{ $card['id'] }} ? '1' : '0'"
                            @endif
                        >
                            <a href="{{ $card['url'] }}" wire:navigate>{{ $card['reference'] }}</a>
                            <div>{{ $card['name'] }}</div>
                            @if (filled($card['phone']))
                                <div class="ss-meta" data-phone>{{ $card['phone'] }}</div>
                            @endif
                            <div class="ss-meta">{{ $card['project'] }}{{ filled($card['city']) ? ' · ' . $card['city'] : '' }}</div>
                            <div class="ss-meta">{{ $card['assignee'] ?? 'Unassigned' }} · {{ $card['created'] }}</div>

                            @if ($card['can_move'] && $card['allowed'] !== [])
                                <label>
                                    <span class="sr-only">Move {{ $card['reference'] }} to</span>
                                    <select x-on:change="if ($event.target.value) { $wire.moveLead({{ $card['id'] }}, $event.target.value); } $event.target.value = '';">
                                        <option value="">Move to…</option>
                                        @foreach ($card['allowed'] as $option)
                                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($column['more'] > 0)
                    <p class="ss-more">+{{ $column['more'] }} more: use the table view to see them all.</p>
                @endif
                @if ($column['count'] === 0)
                    <p class="ss-more">No leads</p>
                @endif
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
