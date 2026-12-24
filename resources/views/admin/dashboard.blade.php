@extends('layouts.app')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <div>
        <h1>Hello, {{ \Illuminate\Support\Str::before(auth()->user()->name.' ', ' ') }}</h1>
        <p class="muted">{{ now()->format('l, d F Y') }} · here is where the money stands.</p>
    </div>
    <div class="buttons">
        @if (auth()->user()->allows('payments'))
<a class="btn outline" href="{{ route('admin.payments.index') }}">Receive payment</a>
@endif
        @if (auth()->user()->allows('entries'))
<a class="btn accent" href="{{ route('admin.entries.create') }}">+ New sale</a>
@endif
    </div>
</div>

@if ($waiting && auth()->user()->allows('requests'))
    <a class="alert" href="{{ route('admin.requests.index') }}"><b>{{ $waiting }}</b> fund {{ $waiting === 1 ? 'request is' : 'requests are' }} waiting <span>Open &rarr;</span></a>
@endif

@if ($approvals && auth()->user()->allows('approvals'))
    <a class="alert" href="{{ route('admin.approvals.index') }}"><b>{{ $approvals }}</b> {{ $approvals === 1 ? 'payment is' : 'payments are' }} waiting for approval <span>Open &rarr;</span></a>
@endif

<div class="two money">
    @include('partials.money', ['title' => 'Customer due', 'sub' => 'Customers have to pay you', 'data' => $money['client'], 'paidLabel' => 'Received', 'tone' => 'in', 'link' => route('admin.payments.index')])
    @include('partials.money', ['title' => 'Supplier due', 'sub' => 'You have to pay suppliers', 'data' => $money['vendor'], 'paidLabel' => 'Paid', 'tone' => 'out', 'link' => route('admin.payments.index', ['role' => 'vendor'])])
</div>

<div class="cards four kpis">
    @foreach ($cards as $label => $c)
        <div class="card kpi k{{ $loop->iteration }}">
            <small>{{ $label }}</small>
            <b>{{ Money::usd($c['dollars']) }}</b>
            <span>{{ Money::taka($c['sales']) }}</span>
            <span class="foot">{{ $c['count'] }} {{ $c['count'] === 1 ? 'sale' : 'sales' }} · rate ৳{{ Money::plain($c['rate']) }}</span>
        </div>
    @endforeach
</div>

@php $peak = max(1, $days->max('dollars')); @endphp
<div class="overview">
    <section class="card">
        <div class="cardhead">
            <div><h2>Sales, last 14 days</h2><p class="muted">Dollars added to ad accounts</p></div>
            <div class="num"><strong>{{ Money::usd($days->sum('dollars')) }}</strong><p class="muted">14-day total</p></div>
        </div>
        <div class="chart">
            @foreach ($days as $d)
                <div class="col {{ $loop->last ? 'now' : '' }}" title="{{ $d['day']->format('d M') }}: {{ Money::usd($d['dollars']) }}">
                    <span><i style="height:{{ (int) round($d['dollars'] * 100 / $peak) }}%"></i></span>
                    <small>{{ $d['day']->format('d') }}</small>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card">
        <div class="cardhead"><div><h2>At a glance</h2></div></div>
        <ul class="facts">
            <li><a href="{{ route('admin.entries.index') }}">Total sales <small>{{ $total['count'] }} in all · {{ Money::taka($total['sales']) }}</small></a><b>{{ Money::usd($total['dollars']) }}</b></li>
            <li><span>Average sell rate <small>Previous month ৳{{ Money::plain($previousRate) }}</small></span><b>৳{{ Money::plain($total['rate']) }}</b></li>
            <li><a href="{{ route('admin.payments.index') }}">Clients with a due</a><b class="pill red">{{ $clientsWithDue }}</b></li>
            <li><a href="{{ route('admin.entries.index') }}">Sales without a cost rate</a><b class="pill amber">{{ $unrated }}</b></li>
            <li><a href="{{ route('admin.entries.index') }}">Refunded top-ups</a><b class="pill grey">{{ $refunds }}</b></li>
        </ul>
    </section>
</div>

<div class="two dues">
    @foreach (['client' => ['Customer dues', 'Received'], 'vendor' => ['Supplier dues', 'Paid']] as $role => [$heading, $paidLabel])
        <section class="card list">
            <h2>{{ $heading }} <a class="btn outline small" href="{{ route('admin.payments.index', ['role' => $role]) }}">All payments</a></h2>
            <ul class="owers">
                @forelse ($money[$role]['rows']->take(6) as $row)
                    <li>
                        <a href="{{ route('admin.users.show', $row['user']) }}">
                            <i class="avatar {{ $role }}">{{ strtoupper(mb_substr($row['user']->name, 0, 1)) }}</i>
                            <span class="grow">
                                <b>{{ $row['user']->name }}</b>
                                <small>{{ $paidLabel }} {{ Money::in($row['user']->currency(), $row['totals']['paid']) }} of {{ Money::in($row['user']->currency(), $row['totals']['billed']) }}</small>
                                @include('partials.bar', ['paid' => $row['totals']['paid'], 'billed' => $row['totals']['billed']])
                            </span>
                            @include('partials.due', ['due' => $row['totals']['due'], 'currency' => $row['user']->currency()])
                        </a>
                    </li>
                @empty
                    <li class="none">Nobody yet.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>

@if (auth()->user()->allows('entries'))
<div class="head sub"><h2>Latest sales</h2><a class="btn outline small" href="{{ route('admin.entries.index') }}">See all</a></div>
@include('admin.partials.entry-table')
@endif
@endsection
