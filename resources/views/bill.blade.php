@php
    use App\Support\Money;
    $client = $user->role === 'client';
    $currency = $user->currency();
    $labels = ['paid' => 'Paid', 'partial' => 'Part paid', 'due' => 'Due'];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bill · {{ $user->name }} · PayyFor</title>
    <style>
        *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        body{margin:0;font:14px/1.45 system-ui,"Segoe UI",sans-serif;color:#1b1830;background:#fbf4f4;padding:16px}
        main{max-width:720px;margin:0 auto}
        header{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}
        .logo{font:italic 800 24px Georgia,serif;color:#c3163c}
        .brandimg{display:block;max-height:44px;max-width:180px}
        button,.btn{border:0;border-radius:10px;background:#d4365a;color:#fff;padding:9px 16px;font:600 13px system-ui;text-decoration:none;cursor:pointer;white-space:nowrap}
        .card{background:#fff;border:1px solid #f1e6e8;border-radius:18px;padding:18px;margin-bottom:12px}
        h1{font-size:19px;margin:0}
        h2{font-size:15px;margin:0 0 4px}
        small,.muted{color:#77748a;font-size:12px}
        .sum{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px;text-align:center}
        .sum div{background:#f8f6f9;border-radius:12px;padding:10px 4px}
        .sum .due{background:#fdecee;color:#a6192e}
        .sum b{display:block;font-size:17px;overflow-wrap:anywhere}
        .row{display:flex;justify-content:space-between;gap:12px;border-top:1px solid #f1eef3;padding:11px 0}
        .row>div{min-width:0;overflow-wrap:anywhere}
        .row>div:last-child{text-align:right;flex:none}
        .row b,.row small{display:block}
        .badge{display:inline-block;border-radius:99px;padding:2px 9px;font-size:11px;font-weight:700;background:#fdecee;color:#a6192e}
        .badge.paid{background:#e8f7ee;color:#146c37}
        .badge.partial{background:#fdf1dc;color:#8a5a0a}
        .foot{text-align:center;margin:16px 0}
        @media(max-width:480px){body{padding:10px}.sum b{font-size:14px}}
        @media print{body{background:#fff}button,.btn{display:none}}
    </style>
    @include('partials.favicon')
</head>
<body>
<main>
    <header><span class="logo">@include('partials.logo')</span><button type="button" onclick="window.print()">Print / PDF</button></header>

    <section class="card">
        <h1>{{ $user->name }}</h1>
        <small>{{ $client ? 'Bill' : 'Supplier statement' }} · {{ $user->code() }} · {{ now()->format('d M Y') }}</small>
        <div class="sum">
            <div><small>Total</small><b>{{ Money::in($currency, $totals['billed']) }}</b></div>
            <div><small>Paid</small><b>{{ Money::in($currency, $totals['paid']) }}</b></div>
            <div class="due"><small>{{ $totals['due'] < 0 ? 'Advance' : 'Due' }}</small><b>{{ Money::in($currency, abs($totals['due'])) }}</b></div>
        </div>
    </section>

    <section class="card">
        <h2>{{ $client ? 'Top-ups' : 'Card funding' }}</h2>
        @if ($client)
            @forelse ($bills as $bill)
                @php $entry = $bill['entry']; @endphp
                <div class="row">
                    <div><b>{{ $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->extraId() }}</small><small>{{ Money::usd($entry->dollar_cents) }} × {{ Money::taka($entry->sell_rate) }}</small></div>
                    <div><b>{{ Money::taka($bill['total']) }}</b><span class="badge {{ $bill['status'] }}">{{ $labels[$bill['status']] }}</span>@if ($bill['status'] === 'partial')<small>due {{ Money::taka($bill['due']) }}</small>@endif</div>
                </div>
            @empty
                <p class="muted">No bills yet.</p>
            @endforelse
        @else
            @forelse ($entries as $entry)
                <div class="row">
                    <div><b>Card {{ $entry->maskedCard() }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->ad_account_name }}</small><small>{{ Money::usd($entry->dollar_cents) }}@if ($entry->usdt_rate !== null) × {{ Money::rate($entry->usdt_rate) }} USDT @endif @if ($entry->showsFee()) + fee {{ $entry->feePercent() }} @endif</small></div>
                    <div><b>{{ $entry->buyUsdt() === null ? 'Rate pending' : Money::usdt($entry->buyUsdt()) }}</b></div>
                </div>
            @empty
                <p class="muted">No card funding yet.</p>
            @endforelse
        @endif
    </section>

    <section class="card">
        <h2>Payments</h2>
        @forelse ($payments as $payment)
            <div class="row">
                <div><b>{{ $payment->method }}</b><small>{{ $payment->paid_on->format('d M Y') }}</small></div>
                <div><b>{{ Money::in($currency, $payment->amount) }}</b></div>
            </div>
        @empty
            <p class="muted">No payments yet.</p>
        @endforelse
    </section>

    @if ($user->hasLogin())
        <p class="foot"><a class="btn" href="{{ $user->loginUrl() }}">{{ $client ? 'Log in to pay' : 'Log in' }}</a></p>
    @endif
</main>
</body>
</html>
