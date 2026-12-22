@extends('layouts.app')
@section('title', 'My account')
@section('content')
@php
    use App\Support\Money;
    $me = auth()->user();
    $supplier = $me->role === 'vendor';
    $due = $totals['due'];
@endphp
{{-- For a customer the summary belongs to the Bills screen. --}}
<div @unless ($supplier) data-panel="bills" @endunless>
<h1>My account</h1>
<div class="card hero {{ $due > 0 ? 'owing' : '' }}">
    <small>{{ $supplier ? ($due < 0 ? 'Paid to you in advance' : 'You will receive') : ($due < 0 ? 'Your advance' : 'Your due bill') }}</small>
    <b>{{ Money::taka(abs($due)) }}</b>
    <span>{{ $supplier ? 'Total' : 'Total bill' }} {{ Money::taka($totals['billed']) }} − {{ $supplier ? 'received' : 'paid' }} {{ Money::taka($totals['paid']) }}@if ($totals['unrated']) · {{ $totals['unrated'] }} top-ups are waiting for a rate and are not counted yet @endif</span>
    @include('partials.bar', ['paid' => $totals['paid'], 'billed' => $totals['billed']])
</div>
<div class="stats">
    <div class="card stat"><small>Total dollars</small><b>{{ Money::usd($totals['dollars']) }}</b></div>
    <div class="card stat"><small>{{ $supplier ? 'Total amount' : 'Total bill' }}</small><b>{{ Money::taka($totals['billed']) }}</b></div>
    <div class="card stat"><small>{{ $supplier ? 'Received' : 'Paid' }}</small><b>{{ Money::taka($totals['paid']) }}</b></div>
    @unless ($supplier)
        <div class="card stat"><small>Dollars still unpaid</small><b>{{ Money::usd($dueDollars) }}</b></div>
    @endunless
</div>
</div>
@if ($supplier)
    @include('partials.statement', ['account' => $me, 'viewer' => $me->role, 'canDelete' => false])
@else
    @include('portal.client')
@endif
@include('partials.chat-widget')
@endsection
