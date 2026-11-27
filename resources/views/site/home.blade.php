@extends('site.layouts.app')
{{-- Home page (13.1): one partial per visible section, in page order. Hidden sections are skipped. --}}

@section('main')
@php
    $partials = [
        'hero' => 'hero', 'company-introduction' => 'intro', 'why-choose' => 'why', 'our-team' => 'team', 'construction-services' => 'services',
        'construction-journey' => 'journey', 'cost-estimator' => 'estimator', 'project-assistant' => 'assistant',
        'construction-process' => 'process', 'project-portfolio' => 'portfolio', 'materials-guide' => 'materials',
        'customer-reviews' => 'reviews', 'service-areas' => 'service-areas', 'faqs' => 'faqs', 'project-enquiry' => 'enquiry',
    ];
@endphp
@foreach ($vm->sections as $anchor => $section)
@continue(! isset($partials[$anchor]))
@if ($anchor === 'customer-reviews')
<div class="rev-sep" aria-hidden="true"></div>

@endif
@include('site.sections.'.$partials[$anchor], ['c' => $section['c'], 'sheet' => $section['sheet']])

@endforeach
@endsection

@section('footer')
@if ($vm->visible('footer'))
@include('site.sections.footer', ['c' => $vm->c('footer'), 'sheet' => $vm->sheet('footer')])
@endif
@endsection
