@php
    /** @var \App\Models\Lead $lead */
    $lead = $getRecord();
    $items = \App\Services\Leads\LeadTimeline::for($lead);
@endphp

<div class="space-y-3">
    @forelse ($items as $item)
        <div class="flex gap-3 border-l-2 pl-3" style="border-color: var(--{{ $item['color'] === 'gray' ? 'gray' : $item['color'] }}-500, #9ca3af)">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
                    <span class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</span>
                    @if ($item['by'])
                        <span class="text-gray-500">· {{ $item['by'] }}</span>
                    @endif
                    <span class="text-xs text-gray-500">{{ $item['at']?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</span>
                </div>
                @if ($item['body'])
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $item['body'] }}</p>
                @endif
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-500">No activity yet.</p>
    @endforelse
</div>
