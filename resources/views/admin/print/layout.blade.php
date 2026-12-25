<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        body{font:12px/1.5 Figtree,system-ui,"Segoe UI",sans-serif;color:#1b1830;max-width:780px;margin:24px auto;padding:0 16px}
        header{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #ece3df;padding-bottom:14px}
        .stripe{height:6px;border-radius:99px;margin-bottom:16px;background:linear-gradient(90deg,#d5432f,#b8336a,#7b46c8)}
        header strong{font:italic 800 22px Georgia,serif;color:#c3163c}
        header em{font-style:normal;font-size:9px;border:1px solid #ddd;border-radius:99px;padding:2px 10px;margin-left:10px;letter-spacing:.1em}
        header span{font-size:10px;color:#6d6a7c;text-align:right}
        .kicker{color:#b8336a;font-size:10px;letter-spacing:.12em;text-transform:uppercase;font-weight:700;margin:22px 0 0}
        h1{font-size:24px;margin:4px 0}
        .hero{background:#1c1a2e;color:#fff;border-radius:14px;padding:18px 20px;margin:18px 0}
        .hero small{color:#f3b9cb;text-transform:uppercase;font-size:10px;font-weight:700}
        .hero b{display:block;font-size:30px}
        .grid{display:grid;grid-template-columns:1fr 1fr;border:1px solid #ecebf2;border-radius:10px}
        .grid div{padding:10px 14px;border-bottom:1px solid #ecebf2}
        .grid small{display:block;font-size:9px;text-transform:uppercase;color:#6d6a7c}
        .note{background:#f7f4f2;border-radius:8px;padding:10px 14px;color:#6d6a7c;font-size:10px;margin-top:16px}
        table{width:100%;border-collapse:collapse;margin-top:14px}
        th,td{text-align:left;padding:7px 6px;border-bottom:1px solid #ecebf2;font-size:11px}
        th{font-size:9px;text-transform:uppercase;letter-spacing:.08em;color:#6d6a7c;background:#f8f3f1}
        .num{text-align:right}
        .page2{break-before:page}.page2 img{max-width:100%;max-height:900px}
        .bar{text-align:right;margin-bottom:12px}
        button{background:#1b1830;color:#fff;border:0;border-radius:8px;padding:9px 16px;font:inherit;cursor:pointer}
        @media screen and (max-width:600px){.grid{grid-template-columns:1fr}table{display:block;overflow-x:auto;white-space:nowrap}}
        @media print{.bar{display:none}body{margin:0;max-width:none}}
        .brandimg{display:block;max-height:44px;max-width:180px}
    </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Save as PDF</button></div>
<div class="stripe"></div>
<header><div><strong>@include('partials.logo')</strong><em>FINANCE</em></div><span>Made {{ now()->format('d M Y, g:i A') }}<br>by {{ auth()->user()->name }}</span></header>
@yield('content')
<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
