{{--
    Branded layout for every DB email template (BACKEND-PLAN 9.3). $content is already safe HTML from
    App\Services\Mail\TemplateRenderer (values escaped, Markdown html_input stripped). Nothing from the
    database is ever compiled as Blade: this file is the only Blade involved.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand['company'] }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $brand['paper'] }};font-family:Jost,'Segoe UI',Arial,sans-serif;color:{{ $brand['ink'] }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $brand['paper'] }};padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-top:4px solid {{ $brand['gold'] }};">
                <tr>
                    <td style="background:{{ $brand['green'] }};padding:20px 28px;">
                        @if ($brand['logo_url'] !== '')
                            <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['company'] }}" height="40" style="height:40px;display:block;border:0;">
                        @else
                            <span style="color:#FFFFFF;font-size:18px;font-weight:600;">{{ $brand['company'] }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;font-size:15px;line-height:1.6;">
                        {!! $content !!}
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 28px;border-top:1px solid #D9DED9;font-size:12px;line-height:1.5;color:#5B6A64;">
                        <strong style="color:{{ $brand['green'] }};">{{ $brand['company'] }}</strong>
                        @foreach ($brand['address'] as $line)
                            <br>{{ $line }}
                        @endforeach
                        @foreach ($brand['contact'] as $line)
                            <br>{{ $line }}
                        @endforeach
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
