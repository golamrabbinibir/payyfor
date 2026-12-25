@php
    use App\Support\Money;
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
        <small>Bill {{ $bill->number() }} · {{ $user->code() }} · {{ $bill->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</small>
        <div class="sum">
            <div><small>Total payable</small><b>{{ Money::taka($summary['total']) }}</b></div>
            <div><small>Paid</small><b>{{ Money::taka($summary['paid']) }}</b></div>
            <div class="due"><small>Due</small><b>{{ Money::taka($summary['due']) }}</b></div>
        </div>
    </section>

    @foreach (['new' => 'This bill', 'previous' => 'Previous due'] as $key => $title)
        @if ($summary[$key]->count())
            <section class="card">
                <h2>{{ $title }} · {{ Money::taka($summary[$key]->sum('amount')) }}</h2>
                @foreach ($summary[$key] as $row)
                    @php
                        $entry = $row['entry'];
                        $status = $row['due'] === 0 ? 'paid' : ($row['paid'] > 0 ? 'partial' : 'due');
                    @endphp
                    <div class="row">
                        <div><b>{{ $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }}@if ($entry->extraId()) · {{ $entry->extraId() }}@endif</small><small>{{ Money::usd($entry->dollar_cents) }} × {{ Money::taka($entry->sell_rate) }}</small></div>
                        <div><b>{{ Money::taka($row['amount']) }}</b><span class="badge {{ $status }}">{{ ['paid' => 'Paid', 'partial' => 'Part paid', 'due' => 'Due'][$status] }}</span>@if ($status === 'partial')<small>due {{ Money::taka($row['due']) }}</small>@endif</div>
                    </div>
                @endforeach
            </section>
        @endif
    @endforeach

    @if ($user->hasLogin() && $summary['due'] > 0)
        <p class="foot"><a class="btn" href="{{ $user->loginUrl() }}">Log in to pay</a></p>
    @endif
</main>
</body>
</html>
