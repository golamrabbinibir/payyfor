@extends('layouts.app')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <h1>Admin dashboard</h1>
    <a class="btn" href="{{ route('admin.entries.create') }}">+ New sale</a>
</div>

<h2>Sales history</h2>
<div class="cards four">
    @foreach ($cards as $label => $c)
        <div class="card metric">
            <small>{{ $label }}</small>
            <b>{{ Money::usd($c['dollars']) }}</b>
            <span>{{ Money::taka($c['sales']) }} · {{ $c['count'] }} {{ $c['count'] === 1 ? 'sale' : 'sales' }}</span>
            <hr>
            <span>Cost {{ Money::taka($c['cost']) }} · Rate ৳{{ Money::plain($c['rate']) }}</span>
        </div>
    @endforeach
</div>

<div class="cards">
    <div class="card metric">
        <small>Average USD sell rate</small>
        <b>৳{{ Money::plain($total['rate']) }}</b>
        <span>This month ৳{{ Money::plain($cards['This month']['rate']) }} · Previous month ৳{{ Money::plain($previousRate) }}</span>
    </div>
    <div class="card metric">
        <small>Client due (total)</small>
        <b>{{ Money::taka($due['client']) }}</b>
        <span>{{ $clients->where('active', true)->count() }} active of {{ $clients->count() }} clients</span>
    </div>
    <div class="card metric">
        <small>Vendor due (you owe)</small>
        <b>{{ Money::taka($due['vendor']) }}</b>
        <span>{{ $vendors->count() }} {{ $vendors->count() === 1 ? 'vendor' : 'vendors' }}</span>
    </div>
    <div class="card metric">
        <small>Total sales</small>
        <b>{{ Money::usd($total['dollars']) }}</b>
        <span>{{ Money::taka($total['sales']) }} · {{ $total['count'] }} in all</span>
    </div>
    <div class="card metric">
        <small>Profit this month</small>
        <b>{{ Money::taka($cards['This month']['profit']) }}</b>
        <span>Sales with a buying rate only</span>
    </div>
    <div class="card metric">
        <small>Profit all time</small>
        <b>{{ Money::taka($total['profit']) }}</b>
        <span>Sales with a buying rate only</span>
    </div>
</div>

<div class="cards">
    <a class="strip yellow" href="{{ route('admin.entries.index') }}"><b>{{ $refunds }}</b> refunded top-ups &rarr;</a>
    <a class="strip grey" href="{{ route('admin.entries.index') }}"><b>{{ $unrated }}</b> sales without a buying rate &rarr;</a>
    <a class="strip green" href="{{ route('admin.users.index', 'client') }}"><b>{{ $clientsWithDue }}</b> clients with a due &rarr;</a>
</div>

<h2>Latest sales</h2>
@include('admin.partials.entry-table')
@endsection
