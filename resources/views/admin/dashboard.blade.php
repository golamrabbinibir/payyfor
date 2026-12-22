@extends('layouts.app')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <h1>Admin dashboard</h1>
    <a class="btn" href="{{ route('admin.entries.create') }}">+ New sale</a>
</div>

<div class="two money">
    @include('partials.money', ['title' => 'Customer due', 'sub' => 'Customers have to pay you', 'data' => $money['client'], 'paidLabel' => 'Received', 'tone' => 'in', 'link' => route('admin.payments.index')])
    @include('partials.money', ['title' => 'Supplier due', 'sub' => 'You have to pay suppliers', 'data' => $money['vendor'], 'paidLabel' => 'Paid', 'tone' => 'out', 'link' => route('admin.payments.index', ['role' => 'vendor'])])
</div>

<div class="two">
    @foreach (['client' => ['Customer dues', 'Received'], 'vendor' => ['Supplier dues', 'Paid']] as $role => [$heading, $paidLabel])
        <section class="card list">
            <h2>{{ $heading }} <a class="btn outline small" href="{{ route('admin.payments.index', ['role' => $role]) }}">All payments</a></h2>
            <div class="table"><table>
                <thead><tr><th>{{ $role === 'client' ? 'Customer' : 'Supplier' }}</th><th class="num">Bill</th><th class="num">{{ $paidLabel }}</th><th class="num">Due</th></tr></thead>
                <tbody>
                @forelse ($money[$role]['rows']->take(6) as $row)
                    <tr class="click" data-href="{{ route('admin.users.show', $row['user']) }}">
                        <td><b>{{ $row['user']->name }}</b><small>{{ $row['user']->code() }}</small></td>
                        <td class="num">{{ Money::taka($row['totals']['billed']) }}</td>
                        <td class="num good">{{ Money::taka($row['totals']['paid']) }}</td>
                        <td class="num">@include('partials.due', ['due' => $row['totals']['due']])</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nobody yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    @endforeach
</div>

<h2>Sales history</h2>
<div class="cards four">
    @foreach ($cards as $label => $c)
        <div class="card metric">
            <small>{{ $label }}</small>
            <b>{{ Money::usd($c['dollars']) }}</b>
            <span>{{ Money::taka($c['sales']) }} · {{ $c['count'] }} {{ $c['count'] === 1 ? 'sale' : 'sales' }}</span>
            <hr>
            <span>Selling rate ৳{{ Money::plain($c['rate']) }}</span>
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
        <small>Total sales</small>
        <b>{{ Money::usd($total['dollars']) }}</b>
        <span>{{ Money::taka($total['sales']) }} · {{ $total['count'] }} in all</span>
    </div>
</div>

<div class="cards">
    <a class="strip yellow" href="{{ route('admin.entries.index') }}"><b>{{ $refunds }}</b> refunded top-ups &rarr;</a>
    <a class="strip grey" href="{{ route('admin.entries.index') }}"><b>{{ $unrated }}</b> sales without a buying rate &rarr;</a>
    <a class="strip green" href="{{ route('admin.payments.index') }}"><b>{{ $clientsWithDue }}</b> clients with a due &rarr;</a>
</div>

<h2>Latest sales</h2>
@include('admin.partials.entry-table')
@endsection
