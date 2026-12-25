@php
    use App\Support\Money;
    $vendor = $user->role === 'vendor';
    $money = fn (int $minor) => Money::in($user->currency(), $minor);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bill {{ $bill->number() }} · {{ $user->name }} · PayyFor</title>
    @include('partials.bill-style')
    @include('partials.favicon')
</head>
<body>
<main>
    <header><span class="logo">@include('partials.logo')</span><button type="button" onclick="window.print()">Print / PDF</button></header>

    <section class="card">
        <h1>{{ $user->name }}</h1>
        <small>{{ $vendor ? 'Supplier bill' : 'Bill' }} {{ $bill->number() }} · {{ $user->code() }} · {{ $bill->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</small>
        <div class="sum">
            <div><small>Total payable</small><b>{{ $money($summary['total']) }}</b></div>
            <div><small>Paid</small><b>{{ $money($summary['paid']) }}</b></div>
            <div class="due"><small>Due</small><b>{{ $money($summary['due']) }}</b></div>
        </div>
    </section>

    @foreach (['new' => 'This bill', 'previous' => 'Previous due'] as $key => $title)
        @if ($summary[$key]->count())
            <section class="card">
                <h2>{{ $title }} · {{ $money($summary[$key]->sum('amount')) }}</h2>
                @foreach ($summary[$key] as $row)
                    @php
                        $entry = $row['entry'];
                        $status = $row['due'] === 0 ? 'paid' : ($row['paid'] > 0 ? 'partial' : 'due');
                    @endphp
                    <div class="row">
                        @if ($vendor)
                            {{-- No customer and no selling rate, and only the last four digits of the card. --}}
                            <div><b>Card {{ $entry->maskedCard() }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->ad_account_name }}</small><small>{{ Money::usd($entry->dollar_cents) }} × {{ Money::rate($entry->usdt_rate) }} USDT @if ($entry->showsFee()) + {{ $entry->feePercent() }} fee {{ Money::usdt($entry->feeUsdt()) }} @endif</small></div>
                        @else
                            <div><b>{{ $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }}@if ($entry->extraId()) · {{ $entry->extraId() }}@endif</small><small>{{ Money::usd($entry->dollar_cents) }} × {{ Money::taka($entry->sell_rate) }}</small></div>
                        @endif
                        <div><b>{{ $money($row['amount']) }}</b><span class="badge {{ $status }}">{{ ['paid' => 'Paid', 'partial' => 'Part paid', 'due' => 'Due'][$status] }}</span>@if ($status === 'partial')<small>due {{ $money($row['due']) }}</small>@endif</div>
                    </div>
                @endforeach
            </section>
        @endif
    @endforeach

    @if ($user->hasLogin() && $summary['due'] > 0)
        <p class="foot"><a class="btn" href="{{ $user->loginUrl() }}">{{ $vendor ? 'Log in' : 'Log in to pay' }}</a></p>
    @endif
</main>
</body>
</html>
