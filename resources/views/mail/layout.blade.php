{{-- One frame for every email. Tables and inline styles only: mail apps drop most other CSS. --}}
@php
    $logo = \App\Support\Brand::url('logo');
    $name = config('app.name');
    [$mark, $ink, $tint] = ['ok' => ['✓', '#1f8f4a', '#e3fbe6'], 'info' => ['i', '#7ab51d', '#eef9eb']][$tone ?? 'info'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f5fbf3;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#151a14">
<div style="display:none;max-height:0;overflow:hidden">{{ $preview }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5fbf3">
<tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">
        <tr><td style="padding:0 10px 18px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                <td>
                    @if ($logo)
                        <img src="{{ $logo }}" alt="{{ $name }}" height="36" style="height:36px;max-width:200px;border:0">
                    @else
                        <span style="font:italic bold 28px Georgia,serif;color:#2f7d32">{{ $name }}</span>
                    @endif
                </td>
                <td align="right" style="font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:#838d80">{{ $portal ?? 'Advertising portal' }}</td>
            </tr></table>
        </td></tr>
        <tr><td height="5" bgcolor="#4f9420" style="height:5px;line-height:5px;font-size:0;background:#4f9420;background-image:linear-gradient(90deg,#2f7d32,#4f9420,#7ab51d);border-radius:12px 12px 0 0">&nbsp;</td></tr>
        <tr><td style="background:#ffffff;border:1px solid #e2ecdf;border-top:0;border-radius:0 0 12px 12px;padding:30px 28px 28px">
            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                <td align="center" width="52" height="52" style="width:52px;height:52px;border-radius:50%;background:{{ $tint }};color:{{ $ink }};font-size:22px;font-weight:bold">{{ $mark }}</td>
            </tr></table>
            <div style="margin:18px 0 6px;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:{{ $ink }}">{{ $label }}</div>
            <h1 style="margin:0 0 16px;font-size:23px;line-height:1.3;color:#151a14">{{ $title }}</h1>
            @yield('body')
        </td></tr>
        <tr><td align="center" style="padding:20px 14px 0;font-size:12px;line-height:1.7;color:#838d80">
            @if (empty($staff))
                Need help? Reply to this email, or use Live chat in your portal.<br>
                @if (! empty($portalUrl))<a href="{{ $portalUrl }}" style="color:#151a14;font-weight:bold;text-decoration:none">Open portal</a><br>@endif
            @endif
            This is a service email from {{ $name }}. Please do not share it with anyone.<br>
            &copy; {{ date('Y') }} {{ $name }}
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
