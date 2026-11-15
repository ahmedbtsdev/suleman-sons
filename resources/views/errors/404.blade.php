@php
    // 18.0 Phase-1 default (built by track H with the 404 log): the 404 page uses the site layout.
    // Admin / Livewire 404s and any failure to build the site view model fall back to a plain page.
    $vm = null;
    if (! request()->is(trim((string) config('ss.admin_path', 'admin'), '/'), trim((string) config('ss.admin_path', 'admin'), '/').'/*', 'livewire/*', 'livewire-*', 'filament/*')) {
        try {
            $vm = new \App\Cms\HomeViewModel(\App\Cms\ContentOverlay::none(), app()->getLocale());
        } catch (\Throwable) {
            $vm = null;
        }
    }
@endphp
@if ($vm !== null)
@include('site.not-found', ['vm' => $vm])
@else
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Page not found</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font:16px/1.5 Jost,Arial,sans-serif;background:#F6F3EC;color:#0E3B2E}main{max-width:32rem;padding:2rem;text-align:center}a{color:inherit}</style>
</head>
<body>
<main>
<h1>Page not found</h1>
<p>The page you are looking for does not exist or has moved.</p>
<p><a href="{{ url('/') }}">Back to the home page</a></p>
</main>
</body>
</html>
@endif
