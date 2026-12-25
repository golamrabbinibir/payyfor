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
    @include('partials.bill-style')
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
