@extends('layouts.app')
@section('title', 'Profit details')
@section('section', 'Finance')
@section('content')
@include('admin.partials.treasury-tabs')
@php use App\Support\Money; @endphp
<div class="head">
    <div><h1>Profit details</h1><p class="muted">Selling amount minus what the dollars cost you, in taka.</p></div>
    <div class="buttons"><a class="btn outline" href="{{ route('admin.report') }}">‹ Monthly report</a> <button class="outline" type="button" onclick="window.print()">Print / PDF</button></div>
</div>
<form method="get" class="card reportfilter">
    <label>From<input type="date" name="from" value="{{ $filter['from'] }}"></label>
    <label>To<input type="date" name="to" value="{{ $filter['to'] }}"></label>
    <label>Client<select name="client_id"><option value="">All clients</option>@foreach ($clients as $c)<option value="{{ $c->id }}" @selected($filter['client_id'] == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label>Supplier<select name="vendor_id"><option value="">All suppliers</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected($filter['vendor_id'] == $v->id)>{{ $v->name }}</option>@endforeach</select></label>
    <button>Show</button>
</form>
<div class="tiles">
    <div class="tile blue"><small>Dollars sold</small><b>{{ Money::usd($total['dollars']) }}</b></div>
    <div class="tile orange"><small>Sales</small><b>{{ Money::taka($total['sales']) }}</b></div>
    <div class="tile red"><small>Cost</small><b>{{ Money::taka($total['cost']) }}</b><small>{{ Money::usdt($total['usdt']) }}</small></div>
    <div class="tile {{ $total['profit'] < 0 ? 'red' : 'green' }}"><small>{{ $total['profit'] < 0 ? 'Loss' : 'Profit' }}</small><b class="{{ $total['profit'] < 0 ? 'warn' : 'good' }}">{{ Money::taka(abs($total['profit'])) }}</b></div>
</div>
@if ($total['pending'])
    <p class="info">{{ $total['pending'] }} top-up(s) have no cost rate yet, so they are not counted in sales, cost or profit. Add the rate from Add funds → No rate.</p>
@endif
@foreach (['By client' => $byClient, 'By supplier' => $byVendor] as $heading => $groups)
    <div class="card list">
        <h2>{{ $heading }}</h2>
        <div class="table"><table>
            <thead><tr><th>Name</th><th class="num">Dollars</th><th class="num">Sales</th><th class="num">Cost</th><th class="num">Profit / loss</th></tr></thead>
            <tbody>
            @forelse ($groups as $g)
                <tr><td><b>{{ $g['name'] }}</b></td><td class="num">{{ Money::usd($g['dollars']) }}</td><td class="num">{{ Money::taka($g['sales']) }}</td><td class="num">{{ Money::taka($g['cost']) }}</td><td class="num"><b class="{{ $g['profit'] < 0 ? 'warn' : 'good' }}">{{ Money::taka($g['profit']) }}</b></td></tr>
            @empty
                <tr><td colspan="5">Nothing in these dates.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endforeach
<div class="card list">
    <h2>Every top-up</h2>
    <div class="table"><table>
        <thead><tr><th>Date</th><th>Ad account</th><th>Client / supplier</th><th class="num">Dollars</th><th class="num">Sales</th><th class="num">Cost</th><th class="num">Profit / loss</th></tr></thead>
        <tbody>
        @forelse ($entries as $e)
            @php $cost = $e->buyTotal(); $profit = $cost === null ? null : $e->sellTotal() - $cost; @endphp
            <tr>
                <td>{{ $e->entry_date->format('d M Y') }}<small class="mono">{{ $e->reference }}</small></td>
                <td>{{ $e->ad_account_name }}<small class="mono">{{ $e->ad_account_id }}</small></td>
                <td>{{ $e->client->name }}<small>{{ $e->vendor->name }}</small></td>
                <td class="num">{{ Money::usd($e->dollar_cents) }}</td>
                <td class="num">{{ Money::taka($e->sellTotal()) }}<small>@ ৳{{ Money::plain($e->sell_rate) }}</small></td>
                <td class="num">{{ $cost === null ? 'No rate' : Money::taka($cost) }}@if ($e->usdt_rate)<small>{{ Money::usdt($e->buyUsdt()) }} @ {{ Money::rate($e->usdt_rate) }}@if ($e->usdt_bdt) · ৳{{ Money::plain($e->usdt_bdt) }}@endif</small>@endif</td>
                <td class="num">@if ($profit === null)—@else<b class="{{ $profit < 0 ? 'warn' : 'good' }}">{{ Money::taka($profit) }}</b>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7">Nothing in these dates.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
