<x-filament-widgets::widget>
    <x-filament::section
        :heading="$blockers === 0 ? 'Launch checklist: ready' : 'Launch checklist: ' . $blockers . ' blocking item(s)'"
        description="Red items block the launch (13.4). Amber items depend on the client or are optional."
    >
        <x-slot name="afterHeader">
            <x-filament::button size="sm" color="gray" wire:click="dismiss" wire:confirm="Hide the launch checklist from the dashboard?">
                Dismiss
            </x-filament::button>
        </x-slot>

        <ul style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.5rem 1.5rem;margin:0;padding:0;list-style:none">
            @foreach ($items as $item)
                @php
                    $colour = $item['ok'] ? '#16a34a' : ($item['blocking'] ? '#dc2626' : '#d97706');
                    $state = $item['ok'] ? 'OK' : ($item['blocking'] ? 'Blocking' : 'To do');
                @endphp
                <li style="display:flex;gap:.6rem;align-items:flex-start" data-check="{{ $item['key'] }}" data-ok="{{ $item['ok'] ? '1' : '0' }}">
                    <span aria-hidden="true" style="flex:none;width:.75rem;height:.75rem;margin-top:.3rem;border-radius:9999px;background:{{ $colour }}"></span>
                    <span>
                        <strong>{{ $item['label'] }}</strong>
                        <span class="sr-only">({{ $state }})</span><br>
                        <span style="font-size:.8rem;opacity:.75">{{ $item['detail'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
