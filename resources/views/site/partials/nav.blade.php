@php
    /** @var \App\Cms\HomeViewModel $vm */
    $headerLinks = $vm->nav['header']->reject(fn ($i) => $i->is_button);
    $headerButton = $vm->nav['header']->first(fn ($i) => $i->is_button);
    $company = $vm->general->company_name;
@endphp
<div class="rt-nav rt-nav--centered" id="site-nav">
  <header class="rt-nav__bar">
    <div class="rt-nav__logo"><a href="{{ \App\Cms\HomeViewModel::anchorHref('#hero') }}" aria-label="{{ $company }} - home"><x-site.picture :asset="$vm->logo" :alt-override="$company" height="40" /></a></div>
    <nav class="rt-nav__links" aria-label="Primary" data-nav-links>@foreach ($headerLinks as $link)<a class="rt-nav__link" href="{{ $vm->href($link) }}"@if ($link->has_mega) data-mega @endif>{{ $link->t('label') }}</a>@if ($link->has_mega)<button class="mega-btn" type="button" aria-expanded="false" aria-controls="mega" aria-label="Show all sections"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></button>@endif{{-- --}}@endforeach</nav>
    <div class="rt-nav__end">
@if ($headerButton)
      <a class="btn btn--primary btn--nav" href="{{ $vm->href($headerButton) }}">{{ $headerButton->t('label') }}</a>
@endif
      <button class="rt-nav__toggle" type="button" data-nav-toggle aria-controls="rt-nav-panel" aria-expanded="false">
        <span></span><span></span><span></span><span class="rt-vh">Menu</span>
      </button>
    </div>
  </header>
  <div class="rt-nav__scrim" data-nav-scrim hidden></div>
  <div class="rt-nav__panel rt-nav__sheet" id="rt-nav-panel" role="dialog" aria-modal="true" aria-label="Menu" hidden>
    <nav class="rt-nav__sheetlinks" aria-label="Primary" data-nav-mirror></nav>
  </div>
</div>
