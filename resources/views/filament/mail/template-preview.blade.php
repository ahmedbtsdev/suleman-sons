{{-- 9.3 editor preview: the template rendered by TemplateRenderer with sample data. $html is already safe. --}}
<div style="border:1px solid rgba(127,127,127,.3);border-radius:8px;overflow:hidden;">
    <div style="padding:8px 12px;font-size:13px;border-bottom:1px solid rgba(127,127,127,.3);">
        <span style="opacity:.7;">Subject:</span> <strong>{{ $subject }}</strong>
    </div>
    <div style="padding:14px 16px;font-size:14px;line-height:1.6;background:#fff;color:#2B3632;">
        {!! $html !!}
    </div>
</div>
@if ($warnings !== [])
    <ul style="margin-top:8px;color:#9B3D2E;font-size:13px;">
        @foreach ($warnings as $warning)
            <li>{{ $warning }}</li>
        @endforeach
    </ul>
@else
    <p style="margin-top:6px;font-size:12px;opacity:.7;">Rendered with sample data. Every placeholder is known.</p>
@endif
