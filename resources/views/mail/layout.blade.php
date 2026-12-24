{{-- One frame for every email. Tables and inline styles only: mail apps drop most other CSS. --}}
@php $logo = \App\Support\Brand::url('logo'); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f8;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#1b1830">
<div style="display:none;max-height:0;overflow:hidden">{{ $preview }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f8">
<tr><td align="center" style="padding:28px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">
        <tr><td align="center" style="padding:0 0 18px">
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ config('app.name') }}" height="40" style="height:40px;max-width:220px;border:0">
            @else
                <span style="font:italic bold 28px Georgia,serif;color:#c3163c">{{ config('app.name') }}</span>
            @endif
        </td></tr>
        <tr><td style="background:#ffffff;border:1px solid #ecebf2;border-top:4px solid #c3163c;border-radius:12px;padding:30px 28px">
            <h1 style="margin:0 0 16px;font-size:21px;line-height:1.3;color:#1b1830">{{ $title }}</h1>
            @yield('body')
        </td></tr>
        <tr><td align="center" style="padding:18px 12px 0;font-size:12px;line-height:1.6;color:#8b889a">
            This is an automatic email from {{ config('app.name') }}.<br>
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
