@extends('admin.print.layout')
@section('title', 'PayyFor top-up report ' . now()->format('Y-m-d'))
@section('content')
@php
    use App\Support\Money;
    $live = $entries->where('status', '!=', 'refund');
@endphp
<p class="kicker">Report</p>
<h1>Add funds</h1>
<div>{{ $entries->count() }} top-ups · {{ Money::usd((int) $live->sum('dollar_cents')) }} added · cost {{ Money::taka((int) $live->sum(fn ($e) => $e->buyTotal() ?? 0)) }}</div>
<table>
    <thead><tr><th>Date</th><th>Ad account</th><th>Client</th><th>Card</th><th>Supplier</th><th class="num">Dollars</th><th class="num">Rate</th><th class="num">Cost</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($entries as $e)
        <tr>
            <td>{{ $e->entry_date->format('d M Y') }}</td><td>{{ $e->ad_account_name }}</td><td>{{ $e->client->name }}</td>
            <td>····{{ $e->card_last4 }}</td><td>{{ $e->vendor->name }}</td><td class="num">{{ Money::usd($e->dollar_cents) }}</td>
            <td class="num">{{ $e->usdt_rate !== null ? Money::rate($e->usdt_rate) . ' USDT' : ($e->buy_rate === null ? '—' : '৳' . Money::plain($e->buy_rate)) }}</td>
            <td class="num">{{ $e->buyTotal() === null ? '—' : Money::taka($e->buyTotal()) }}</td><td>{{ ucfirst($e->status) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
