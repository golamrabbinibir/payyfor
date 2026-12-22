@extends('admin.print.layout')
@section('title', 'PayyFor receipt RC-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT))
@section('content')
@php use App\Support\Money; @endphp
<p class="kicker">Money receipt RC-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</p>
<h1>{{ $payment->user->name }}</h1>
<div>{{ $payment->user->code() }} · {{ $payment->paid_on->format('d M Y') }}</div>
<div class="hero"><small>Amount received</small><b>{{ Money::taka($payment->amount) }}</b></div>
<div class="grid">
    <div><small>Paid by</small>{{ $payment->method }}</div>
    <div><small>Received in</small>{{ $bank?->bank_name ?? '—' }}</div>
    <div><small>Note</small>{{ $payment->note ?: '—' }}</div>
    <div><small>Received on</small>{{ $payment->paid_on->format('d M Y') }}</div>
</div>
<p class="note">This receipt was made by the PayyFor system.</p>
@endsection
