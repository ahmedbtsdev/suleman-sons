@php /** @var \App\Cms\HomeViewModel $vm */ @endphp
<!-- Services mega menu: five columns, fourteen client links (anchors now, grouped to map onto future page URLs) -->
<div class="mega" id="mega" role="region" hidden aria-label="All sections">
@foreach ($vm->nav['mega'] as $heading => $links)
  <div><h3 class="draft">{{ $heading }}</h3>@foreach ($links as $link)<a href="{{ $vm->href($link) }}"@if ($link->link_type === 'service') data-service="{{ $vm->serviceIndex($link->service_id) }}"@endif><span>{{ $link->t('label') }}</span></a>@endforeach</div>
@endforeach
</div>
