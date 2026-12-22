@extends('layouts.app')
@section('title', 'Payments')
@section('section', 'Finance')
@section('content')
@php use App\Support\Money; $client = $role === 'client'; @endphp
<div class="head">
    <div><h1>Payments</h1><p class="muted">One total due for each {{ $role }}, all ad accounts and cards together.</p></div>
</div>
<div class="card list">
    <div class="toolbar">
        <nav class="tabs">
            <a class="{{ $client ? 'on' : '' }}" href="{{ route('admin.payments.index') }}">Clients pay you</a>
            <a class="{{ $client ? '' : 'on' }}" href="{{ route('admin.payments.index', ['role' => 'vendor']) }}">You pay vendors</a>
        </nav>
        <b>Total due: {{ Money::taka($rows->sum(fn ($r) => max(0, $r['totals']['due']))) }}</b>
    </div>
    <div class="table"><table>
        <thead><tr><th>{{ ucfirst($role) }}</th><th class="num">Dollars</th><th class="num">Bill</th><th class="num">Paid</th><th class="num">Due</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            @php $u = $row['user']; $t = $row['totals']; @endphp
            <tr>
                <td><a href="{{ route('admin.users.show', $u) }}"><b>{{ $u->name }}</b></a><small>{{ $u->code() }}@if ($t['unrated']) · {{ $t['unrated'] }} without a rate, not in the bill @endif</small></td>
                <td class="num">{{ Money::usd($t['dollars']) }}</td>
                <td class="num">{{ Money::taka($t['billed']) }}</td>
                <td class="num">{{ Money::taka($t['paid']) }}</td>
                <td class="num"><b>{{ Money::taka(abs($t['due'])) }}</b>@if ($t['due'] < 0)<small>advance</small>@endif</td>
                <td class="num">
                    <button type="button" class="small" data-open="pay{{ $u->id }}">{{ $client ? 'Receive payment' : 'Pay vendor' }}</button>
                    <a class="btn outline" href="{{ route('admin.users.show', $u) }}">History</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No {{ $role }}s yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@foreach ($rows as $row)
    <dialog id="pay{{ $row['user']->id }}" class="small-popup">
        <div class="dhead"><div><h2>{{ $client ? 'Payment from' : 'Payment to' }} {{ $row['user']->name }}</h2><p>Total due now: {{ Money::taka($row['totals']['due']) }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.payments.store', $row['user']) }}">
            @csrf
            <div class="pair">
                <label>Date<input type="date" name="paid_on" value="{{ now()->format('Y-m-d') }}" required></label>
                <label>Amount (৳)<input name="amount" inputmode="decimal" required></label>
            </div>
            <label>Method<select name="method">@foreach (\App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select></label>
            <label>Note<input name="note" maxlength="255"></label>
            <p class="hint">Part payment is fine; it comes off the total, not one top-up.</p>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save payment</button></div>
        </form>
    </dialog>
@endforeach
@endsection
