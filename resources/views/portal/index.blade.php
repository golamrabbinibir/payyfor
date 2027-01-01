@extends('layouts.app')
@php
    $titles = ['home' => 'My account', 'bills' => 'Bills', 'funds' => 'Ad fund history', 'payments' => 'Payment history', 'requests' => 'My requests'];
@endphp
@section('title', auth()->user()->role === 'vendor' && $page === 'funds' ? 'Top-up history' : $titles[$page])
@section('content')
@php
    use App\Support\Money;
    $me = auth()->user();
    $supplier = $me->role === 'vendor';
    $due = $totals['due'];
    $cur = $me->currency();
    if ($supplier) {
        $titles = ['home' => 'My account', 'bills' => 'Bills', 'funds' => 'Top-up history', 'payments' => 'Payment history'];
    }
@endphp
@if ($page === 'home')
    <div class="hello">
        <h1>Hi, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</h1>
        <p>{{ now('Asia/Dhaka')->format('l, d M Y') }}</p>
    </div>
    <section class="due {{ $due > 0 ? '' : 'clear' }}">
        <small>{{ $supplier ? ($due < 0 ? 'Paid to you in advance' : 'You will receive') : ($due < 0 ? 'Your advance' : 'Your due bill') }}</small>
        <b>{{ Money::in($cur, abs($due)) }}</b>
        <span>{{ $supplier ? 'Total' : 'Total bill' }} {{ Money::in($cur, $totals['billed']) }} − {{ $supplier ? 'received' : 'paid' }} {{ Money::in($cur, $totals['paid']) }}@if ($totals['unrated']) · {{ $totals['unrated'] }} top-ups are waiting for a rate and are not counted yet @endif</span>
        @php $pct = $totals['billed'] > 0 ? (int) min(100, max(0, round($totals['paid'] * 100 / $totals['billed']))) : 0; @endphp
        <div class="meter"><i style="width:{{ $pct }}%"></i></div>
        <em>{{ $pct }}% {{ $supplier ? 'received' : 'paid' }}</em>
        @if ($supplier)
            <p><a class="pay" href="{{ route('portal.bills') }}">See my bills</a></p>
        @endif
        @unless ($supplier)
            <p>
                @if ($due > 0)<a class="pay" href="{{ route('portal.bills') }}">Pay bill</a>@endif
                <a class="ask" href="{{ route('portal', ['request' => 1]) }}" data-request>+ Request funds</a>
            </p>
        @endunless
    </section>
    @if ($supplier)
        @include('portal.vendor-rate')
    @endif
    @php
        $tiles = [
            ['Total dollars', Money::usd($totals['dollars']), 'blue', 'M12 3v18M16 7H10a2.5 2.5 0 000 5h4a2.5 2.5 0 010 5H7'],
            [$supplier ? 'Total amount' : 'Total bill', Money::in($cur, $totals['billed']), 'orange', 'M7 3h10v18l-2.5-2-2.5 2-2.5-2L7 21zM10 8h4M10 12h4'],
            [$supplier ? 'Received' : 'Paid', Money::in($cur, $totals['paid']), 'green', 'M5 12l4 4 10-10'],
        ];
        if (! $supplier) {
            $tiles[] = ['Dollars still unpaid', Money::usd($dueDollars), 'red', 'M12 8v5M12 16.5v.01M12 3a9 9 0 100 18 9 9 0 000-18z'];
        } else {
            $tiles[] = ['Top-ups', (string) $entries->total(), 'red', 'M3 7h18v11H3zM3 11h18'];
        }
    @endphp
    <div class="tiles">
        @foreach ($tiles as [$label, $value, $tone, $icon])
            <div class="tile {{ $tone }}"><i><svg viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></i><small>{{ $label }}</small><b>{{ $value }}</b></div>
        @endforeach
    </div>
    @if (! $supplier && $feed->count())
        <div class="recenthead"><h2>Recent activity</h2><a href="{{ route('portal.funds') }}">See all ›</a></div>
        <div class="card recent">
            @foreach ($feed->take(3) as $item)
                <a href="{{ $item['kind'] === 'payment' ? route('portal.payments') : ($item['kind'] === 'request' ? route('portal.requests') : route('portal.funds')) }}">
                    <i class="{{ $item['kind'] }}">{{ $item['kind'] === 'payment' ? '↓' : ($item['kind'] === 'request' ? '…' : '↑') }}</i>
                    <span><b>{{ $item['title'] }}</b><small>{{ $item['at']->format('d M, g:i A') }}</small></span>
                    <span class="right"><b class="{{ $item['kind'] === 'payment' ? 'good' : '' }}">{{ $item['amount'] }}</b><span class="badge {{ $item['badge'][0] }}">{{ $item['badge'][1] }}</span></span>
                </a>
            @endforeach
        </div>
    @endif
    @if ($supplier)
        <div class="recenthead"><h2>Latest top-ups</h2><a href="{{ route('portal.funds') }}">See all ›</a></div>
        @include('portal.vendor-rows', ['rows' => $entries->take(3)])
        <div class="recenthead"><h2>Latest payments</h2><a href="{{ route('portal.payments') }}">See all ›</a></div>
        @include('portal.vendor-payment-rows', ['rows' => $payments->take(3)])
    @endif
@elseif ($supplier)
    <h1>{{ $titles[$page] }}</h1>
    @if ($page !== 'payments')
        @include('portal.vendor-rate')
    @endif
    @if ($page === 'bills')
        @include('portal.vendor-bills')
    @elseif ($page === 'funds')
        @include('portal.vendor-rows', ['rows' => $entries])
        <div class="pages">{{ $entries->links('partials.pager') }}</div>
    @else
        @include('portal.vendor-payment-rows', ['rows' => $payments])
    @endif
@else
    @include('portal.' . $page)
@endif
@unless ($supplier)
    @include('portal.request-popup')
@endunless
@include('partials.chat-widget')
@endsection
