@extends('layouts.app')
@section('title', 'Payment approvals')
@section('section', 'Finance')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <div><h1>Payment approvals</h1><p class="muted">Check your bank before approving. Money counts only after you approve.</p></div>
</div>
<div class="card list">
    <h2>Waiting <span class="muted">{{ $pending->count() }}</span></h2>
    <div class="table"><table>
        <thead><tr><th>Sent</th><th>Customer</th><th>Paid into</th><th>Txn ID</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody>
        @forelse ($pending as $proof)
            <tr>
                <td>{{ $proof->created_at->timezone('Asia/Dhaka')->format('d M, g:i A') }}</td>
                <td><a href="{{ route('admin.users.show', $proof->client) }}"><b>{{ $proof->client->name }}</b></a><small>{{ $proof->entry_ids ? count($proof->entry_ids) . ' bill(s) chosen' : 'Oldest bills' }}</small></td>
                <td>{{ $proof->bank->bank_name }}<small class="mono">{{ $proof->bank->account_number }}</small></td>
                <td class="mono">{{ $proof->txn_ref ?: '—' }}</td>
                <td class="num"><b>{{ Money::taka($proof->amount) }}</b></td>
                <td class="num">
                    <a class="btn outline small" target="_blank" href="{{ route('proofs.file', $proof) }}">Screenshot</a>
                    <button type="button" class="accent small" data-open="ok{{ $proof->id }}">Approve</button>
                    <button type="button" class="danger small" data-open="no{{ $proof->id }}">Reject</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nothing is waiting.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="card list">
    <h2>Answered <span class="muted">latest 30</span></h2>
    <div class="table" data-short><table>
        <thead><tr><th>Sent</th><th>Customer</th><th>Paid into</th><th class="num">Amount</th><th>Result</th><th></th></tr></thead>
        <tbody>
        @forelse ($closed as $proof)
            <tr>
                <td>{{ $proof->created_at->timezone('Asia/Dhaka')->format('d M') }}</td>
                <td>{{ $proof->client->name }}</td>
                <td>{{ $proof->bank->bank_name }}</td>
                <td class="num">{{ Money::taka($proof->amount) }}</td>
                <td><span class="badge {{ $proof->status === 'approved' ? 'done' : 'off' }}">{{ $proof->status }}</span>@if ($proof->reason)<small>{{ $proof->reason }}</small>@endif</td>
                <td class="num"><a class="btn outline small" target="_blank" href="{{ route('proofs.file', $proof) }}">Screenshot</a></td>
            </tr>
        @empty
            <tr><td colspan="6">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@foreach ($pending as $proof)
    <dialog id="ok{{ $proof->id }}" class="small-popup">
        <div class="dhead"><div><h2>Approve payment</h2><p>{{ $proof->client->name }} · {{ $proof->bank->bank_name }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.approvals.approve', $proof) }}">
            @csrf
            <label>Amount received (৳)<input name="amount" inputmode="decimal" value="{{ Money::plain($proof->amount) }}" required></label>
            <p class="hint">Change it if your bank shows a different figure.</p>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Approve</button></div>
        </form>
    </dialog>
    <dialog id="no{{ $proof->id }}" class="small-popup">
        <div class="dhead"><div><h2>Reject payment</h2><p>{{ $proof->client->name }} · {{ Money::taka($proof->amount) }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.approvals.reject', $proof) }}">
            @csrf
            <label>Reason shown to the customer <em>(optional)</em><input name="reason" maxlength="190"></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="danger">Reject</button></div>
        </form>
    </dialog>
@endforeach
@endsection
