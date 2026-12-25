@extends('admin.print.layout')
@section('title', "PayyFor invoice {$entry->reference}")
@section('content')
@php use App\Support\Money; @endphp
<p class="kicker">Invoice {{ $entry->reference }}</p>
<h1>{{ $entry->client->name }}</h1>
<div>{{ $entry->client->code() }} · {{ $entry->entry_date->format('d M Y') }}</div>
<div class="hero"><small>Invoice total · {{ $bill ? ['paid' => 'paid', 'partial' => 'part paid', 'due' => 'due'][$bill['status']] : 'refunded' }}</small><b>{{ Money::taka($entry->sellTotal()) }}</b></div>
<table>
    <thead><tr><th>Ad account</th><th class="num">Dollars</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
    <tbody><tr>
        <td>{{ $entry->ad_account_name }}<br>{{ $entry->extraId() ? $entry->extraId() . ' · ' : '' }}card {{ $entry->maskedCard() }}</td>
        <td class="num">{{ Money::usd($entry->dollar_cents) }}</td>
        <td class="num">৳{{ Money::plain($entry->sell_rate) }}</td>
        <td class="num">{{ Money::taka($entry->sellTotal()) }}</td>
    </tr></tbody>
</table>
@if ($bill)
    <table><tbody>
        <tr><td>Paid</td><td class="num">{{ Money::taka($bill['paid']) }}</td></tr>
        <tr><td><b>Due</b></td><td class="num"><b>{{ Money::taka($bill['due']) }}</b></td></tr>
    </tbody></table>
@endif
<p class="note">This invoice was made by the PayyFor system.</p>
@endsection
