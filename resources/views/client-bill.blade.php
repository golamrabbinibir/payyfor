@php
    use App\Support\Money;
    $vendor = $user->role === 'vendor';
    $money = fn (int $minor) => Money::in($user->currency(), $minor);
    $state = $summary['due'] === 0 ? 'paid' : ($summary['paid'] > 0 ? 'partial' : 'due');
    $labels = ['paid' => 'Paid', 'partial' => 'Part paid', 'due' => 'Due'];
    $title = $vendor ? 'Supplier statement' : 'Invoice';
    $all = $summary['new']->concat($summary['previous']);
    $dates = $all->map(fn (array $r) => $r['entry']->entry_date);
    $dollars = (int) $all->sum(fn (array $r) => $r['entry']->dollar_cents);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} {{ $bill->number() }} · {{ $user->name }} · PayyFor</title>
    @include('partials.favicon')
    <style>
        *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        body{margin:0;font:14px/1.5 Inter,system-ui,"Segoe UI",sans-serif;color:#1a1614;background:#f4efed;padding:24px 16px}
        .tools{max-width:800px;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:8px}
        .btn{border:0;border-radius:10px;background:#1c1a2e;color:#fff;padding:10px 18px;font:600 13px system-ui,sans-serif;text-decoration:none;cursor:pointer}
        .btn.pay{background:#c3163c}
        .sheet{max-width:800px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 18px 50px rgba(60,30,30,.10)}
        .stripe{height:7px;background:linear-gradient(90deg,#d5432f,#b8336a,#7b46c8)}
        .pad{padding:32px 36px}
        .top{display:flex;justify-content:space-between;gap:20px;align-items:flex-start}
        .logo{font:italic 800 24px Georgia,serif;color:#c3163c}
        .brandimg{display:block;max-height:56px;max-width:190px}
        .site{display:block;color:#8a807c;font-size:12px;margin-top:4px}
        .what{text-align:right}
        h1{margin:0;font-size:24px;letter-spacing:.08em;text-transform:uppercase}
        .what p{margin:2px 0 0;color:#756c68;font-size:13px}
        .stamp{display:inline-block;margin-top:8px;border-radius:99px;padding:4px 14px;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;border:1.5px solid currentColor}
        .due{color:#b3192f}.partial{color:#9a6208}.paid{color:#146c37}
        .parties{display:flex;justify-content:space-between;gap:20px;margin:28px 0 8px;padding:18px 20px;background:#f8f3f1;border-radius:14px}
        .caps{display:block;color:#8a807c;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;margin-bottom:3px}
        .parties b{display:block;font-size:17px}
        .parties small{color:#756c68;font-size:12px;display:block}
        .parties>div:last-child{text-align:right}
        .count{margin:14px 0 0;color:#756c68;font-size:13px;font-weight:600}
        .big{font-size:26px!important;color:#b3192f}
        .big.zero{color:#146c37}
        h2{font-size:12px;letter-spacing:.1em;text-transform:uppercase;margin:26px 0 8px;color:#b8336a}
        .prev{margin-top:26px}
        .prev summary{display:flex;justify-content:space-between;align-items:center;gap:14px;cursor:pointer;list-style:none;padding:14px 16px;border:1px solid #eadfdc;border-radius:14px;background:#fdf9f8;margin-bottom:8px}
        .prev summary::-webkit-details-marker{display:none}
        .prev summary strong{display:block;font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:#b8336a}
        .prev summary small{display:block;color:#756c68;font-size:12px}
        .prev .right{text-align:right;flex:none}
        .prev .right b{display:block;font-size:16px}
        .prev em{font-style:normal;font-size:12px;font-weight:700;color:#5b3fa8}
        .prev em::after{content:"See details ▾"}
        .prev[open] em::after{content:"Hide ▴"}
        table{width:100%;border-collapse:collapse}
        th{font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#8a807c;text-align:left;padding:9px 10px;background:#f8f3f1}
        th:first-child{border-radius:8px 0 0 8px}th:last-child{border-radius:0 8px 8px 0}
        td{padding:12px 10px;border-bottom:1px solid #eee6e3;vertical-align:top;font-size:13px}
        td b{display:block;font-size:14px}
        td small{display:block;color:#8a807c;font-size:12px}
        .num{text-align:right;white-space:nowrap}
        .tag{font-size:11px;font-weight:700}
        .totals{margin:24px 0 0 auto;width:min(340px,100%)}
        .totals div{display:flex;justify-content:space-between;gap:14px;padding:7px 14px;font-size:14px}
        .totals .line{border-top:1px solid #e8dedb;font-weight:700;margin-top:4px;padding-top:11px}
        .totals .usd{background:#f8f3f1;border-radius:10px;font-size:16px;font-weight:700;margin-bottom:6px}
        .totals .good b{color:#146c37}
        .totals .grand{margin-top:8px;border-radius:12px;background:#1c1a2e;color:#fff;font-size:17px;font-weight:800;padding:13px 14px}
        .thanks{margin-top:32px;border-top:1px dashed #e3d8d4;padding-top:16px;color:#8a807c;font-size:12px;text-align:center}
        @media(max-width:600px){
            body{padding:10px}.pad{padding:22px 16px}h1{font-size:17px}.big{font-size:20px!important}.parties{padding:14px}
            thead{display:none}table,tbody,tr,td{display:block}
            tr{border-bottom:1px solid #eee6e3;padding:10px 0;display:grid;grid-template-columns:1fr auto;column-gap:12px}
            td{border:0;padding:2px 0}
            td.desc{grid-column:1;grid-row:1 / span 3}
            td.num{grid-column:2}
        }
        @page{margin:10mm}
        @media print{body{background:#fff;padding:0}.tools{display:none}.prev em{display:none}.sheet{box-shadow:none;border-radius:0;max-width:none}.pad{padding:22px 8px}tr{break-inside:avoid}}
    </style>
</head>
<body>
<div class="tools">
    @if ($user->hasLogin() && $summary['due'] > 0)
        <a class="btn pay" href="{{ $user->loginUrl() }}">{{ $vendor ? 'Log in' : 'Log in to pay' }}</a>
    @endif
    <button type="button" class="btn" onclick="window.print()">Print / PDF</button>
</div>
<main class="sheet">
    <div class="stripe"></div>
    <div class="pad">
        <div class="top">
            <div><span class="logo">@include('partials.logo')</span><span class="site">payyfor.com · Ad account funding</span></div>
            <div class="what">
                <h1>{{ $title }}</h1>
                <p>No. <b>{{ $bill->number() }}</b></p>
                <p>Date {{ $bill->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</p>
                <span class="stamp {{ $state }}">{{ $labels[$state] }}</span>
            </div>
        </div>

        <div class="parties">
            <div>
                <span class="caps">{{ $vendor ? 'Supplier' : 'Bill to' }}</span>
                <b>{{ $user->name }}</b>
                @if ($user->company)<small>{{ $user->company }}</small>@endif
                <small>{{ $user->code() }}</small>
            </div>
            <div>
                <span class="caps">Balance due</span>
                <b class="big {{ $summary['due'] === 0 ? 'zero' : '' }}">{{ $money($summary['due']) }}</b>
            </div>
        </div>

        @if ($all->count())
            <p class="count">{{ $all->count() }} invoice(s) · {{ Money::usd($dollars) }} · {{ $dates->min()->format('d M Y') }} – {{ $dates->max()->format('d M Y') }} · <span class="paid">{{ $all->where('due', 0)->count() }} paid</span> · <span class="due">{{ $all->where('due', '>', 0)->count() }} due</span></p>
        @endif

        @foreach (['new' => 'This bill', 'previous' => 'Previous due'] as $key => $heading)
            @if ($summary[$key]->count())
                @if ($key === 'previous')
                    {{-- Older invoices stay folded into one box; a tap shows each of them. --}}
                    @php $old = $summary['previous']; @endphp
                    <details class="prev" @if (! $summary['new']->count()) open @endif>
                        <summary>
                            <span><strong>{{ $heading }}</strong><small>{{ $old->count() }} invoice(s) · {{ Money::usd((int) $old->sum(fn (array $r) => $r['entry']->dollar_cents)) }} · {{ $old->min(fn (array $r) => $r['entry']->entry_date)->format('d M Y') }} – {{ $old->max(fn (array $r) => $r['entry']->entry_date)->format('d M Y') }}</small></span>
                            <span class="right"><b class="{{ $old->sum('due') ? 'due' : 'paid' }}">{{ $old->sum('due') ? $money($old->sum('due')) . ' due' : 'Paid' }}</b><em></em></span>
                        </summary>
                @else
                    <h2>{{ $heading }}</h2>
                @endif
                <table>
                    <thead><tr><th>Description</th><th class="num">Dollars</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
                    <tbody>
                    @foreach ($summary[$key] as $row)
                        @php
                            $entry = $row['entry'];
                            $status = $row['due'] === 0 ? 'paid' : ($row['due'] < $row['total'] ? 'partial' : 'due');
                        @endphp
                        <tr>
                            <td class="desc">
                                @if ($vendor)
                                    {{-- No customer, ad account or selling rate, and only the last four digits of the card. --}}
                                    <b>Card {{ $entry->maskedCard() }}</b>
                                    <small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->number() }}@if ($entry->showsFee()) · {{ $entry->feePercent() }} fee {{ Money::usdt($entry->feeUsdt()) }}@endif</small>
                                @else
                                    <b>{{ $entry->ad_account_name }}</b>
                                    <small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->number() }}@if ($entry->card_last4) · Card {{ $entry->maskedCard() }}@endif @if ($entry->extraId()) · {{ $entry->extraId() }}@endif</small>
                                @endif
                                <span class="tag {{ $status }}">{{ $labels[$status] }}@if ($status === 'partial') · due {{ $money($row['due']) }}@endif</span>
                                @include('partials.paid-progress', ['total' => $row['total'], 'due' => $row['due'], 'history' => $row['history'], 'currency' => $user->currency()])
                            </td>
                            <td class="num">{{ Money::usd($entry->dollar_cents) }}</td>
                            <td class="num">{{ $vendor ? Money::rate($entry->usdt_rate) . ' USDT' : Money::taka($entry->sell_rate) }}</td>
                            <td class="num"><b>{{ $money($row['amount']) }}</b></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @if ($key === 'previous')
                    </details>
                @endif
            @endif
        @endforeach

        <div class="totals">
            <div class="usd"><span>Total dollars</span><b>{{ Money::usd($dollars) }}</b></div>
            <div><span>This bill</span><b>{{ $money($summary['new']->sum('amount')) }}</b></div>
            @if ($summary['previous']->count())
                <div><span>Previous due</span><b>{{ $money($summary['previous']->sum('amount')) }}</b></div>
            @endif
            <div class="line"><span>Total payable</span><b>{{ $money($summary['total']) }}</b></div>
            <div class="good"><span>Paid ({{ $summary['total'] > 0 ? (int) floor($summary['paid'] * 100 / $summary['total']) : 0 }}%)</span><b>{{ $money($summary['paid']) }}</b></div>
            <div class="grand"><span>Balance due</span><b>{{ $money($summary['due']) }}</b></div>
        </div>

        <p class="thanks">{{ $vendor ? 'Thank you for working with PayyFor.' : 'Thank you for your business.' }} This {{ strtolower($title) }} was made by the PayyFor system.</p>
    </div>
</main>
</body>
</html>
