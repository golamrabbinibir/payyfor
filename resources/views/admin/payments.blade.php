@extends('layouts.app')
@section('title', 'Payments')
@section('section', 'Finance')
@section('content')
@php use App\Support\Money; $client = $role === 'client'; $cur = $client ? 'BDT' : 'USDT'; @endphp
<div class="head">
    <div><h1>Payments</h1><p class="muted">One total due for each {{ \App\Models\User::roleWord($role) }}, all ad accounts and cards together.</p></div>
</div>
@include('partials.money', ['title' => $client ? 'Customer due' : 'Supplier due', 'sub' => $client ? 'Customers have to pay you' : 'You have to pay suppliers', 'data' => $money, 'paidLabel' => $client ? 'Received' : 'Paid', 'tone' => $client ? 'in' : 'out', 'link' => null])
<div class="card list">
    <div class="toolbar">
        <nav class="tabs">
            <a class="{{ $client ? 'on' : '' }}" href="{{ route('admin.payments.index') }}">Clients pay you</a>
            <a class="{{ $client ? '' : 'on' }}" href="{{ route('admin.payments.index', ['role' => 'vendor']) }}">You pay suppliers</a>
        </nav>
    </div>
    <div class="table"><table>
        <thead><tr><th>{{ ucfirst(\App\Models\User::roleWord($role)) }}</th><th class="num">Dollars</th><th class="num">Bill</th><th class="num">Paid</th><th class="num">Due</th><th></th></tr></thead>
        <tbody>
        @forelse ($money['rows'] as $row)
            @php $u = $row['user']; $t = $row['totals']; @endphp
            <tr>
                <td><a href="{{ route('admin.users.show', $u) }}"><b>{{ $u->name }}</b></a><small>{{ $u->code() }}@if ($t['unrated']) · {{ $t['unrated'] }} without a rate, not in the bill @endif</small></td>
                <td class="num">{{ Money::usd($t['dollars']) }}</td>
                <td class="num">{{ Money::in($cur, $t['billed']) }}</td>
                <td class="num good">{{ Money::in($cur, $t['paid']) }}@include('partials.bar', ['paid' => $t['paid'], 'billed' => $t['billed']])</td>
                <td class="num">@include('partials.due', ['due' => $t['due'], 'currency' => $cur])</td>
                <td class="num">
                    <button type="button" class="small" data-open="pay{{ $u->id }}">{{ $client ? 'Receive payment' : 'Pay supplier' }}</button>
                    <a class="btn outline" href="{{ route('admin.users.show', $u) }}">{{ $client ? 'Bills' : 'History' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No {{ \App\Models\User::roleWord($role) }}s yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="card list">
    <h2>{{ $client ? 'Money received' : 'Money paid' }} <span class="muted">latest 15</span></h2>
    <div class="table"><table>
        <thead><tr><th>Date</th><th>{{ $client ? 'Customer' : 'Supplier' }}</th><th>Method</th><th>Note</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @forelse ($history as $payment)
            <tr><td>{{ $payment->paid_on->format('d M Y') }}</td><td><b>{{ $payment->user->name }}</b></td><td>{{ $banks->get($payment->bank_account_id)?->bank_name ?? $payment->method }}</td><td>{{ $payment->note ?: '—' }}</td><td class="num good"><b>{{ Money::in($payment->currency, $payment->amount) }}</b></td></tr>
        @empty
            <tr><td colspan="5">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@foreach ($money['rows'] as $row)
    <dialog id="pay{{ $row['user']->id }}" class="small-popup">
        <div class="dhead"><div><h2>{{ $client ? 'Payment from' : 'Payment to' }} {{ $row['user']->name }}</h2><p>Total due now: {{ Money::in($cur, $row['totals']['due']) }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.payments.store', $row['user']) }}">
            @csrf
            <div class="pair">
                <label>Date<input type="date" name="paid_on" value="{{ now()->format('Y-m-d') }}" required></label>
                <label>Amount ({{ $client ? '৳' : 'USDT' }})<input name="amount" inputmode="decimal" required></label>
            </div>
            <label>Method<select name="method">@foreach ($client ? \App\Models\Payment::METHODS : \App\Models\Payment::USDT_METHODS as $method)<option>{{ $method }}</option>@endforeach</select></label>
            @if ($client)
            <label>Which bank <em>(optional)</em><select name="bank_account_id"><option value="">—</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->label() }}</option>@endforeach</select></label>
            @endif
            <label>Note<input name="note" maxlength="255"></label>
            <p class="hint">Part payment is fine; it comes off the total, not one top-up.</p>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save payment</button></div>
        </form>
    </dialog>
@endforeach
@endsection
