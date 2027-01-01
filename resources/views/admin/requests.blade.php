@extends('layouts.app')
@section('title', 'Fund requests')
@section('section', 'Finance')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <div><h1>Fund requests</h1><p class="muted">What customers have asked you to add. “Add funds” opens the sale form already filled in.</p></div>
</div>
<div class="card list">
    <h2>Waiting <span class="muted">{{ $pending->count() }}</span></h2>
    <div class="table"><table>
        <thead><tr><th>Asked</th><th>Customer</th><th>Ad account</th><th class="num">Dollars</th><th>Note</th><th></th></tr></thead>
        <tbody>
        @forelse ($pending as $item)
            <tr>
                <td data-label="Asked">{{ $item->created_at->timezone('Asia/Dhaka')->format('d M, g:i A') }}</td>
                <td data-label="Customer"><b>{{ $item->client->name }}</b><small>{{ $item->client->code() }}</small></td>
                <td data-label="Ad account"><b>{{ $item->ad_account_name }}</b><small class="mono">{{ $item->ad_account_id }}</small></td>
                <td data-label="Dollars" class="num"><b>{{ Money::usd($item->dollar_cents) }}</b></td>
                <td data-label="Note">{{ $item->note ?: '—' }}</td>
                <td class="num">
                    <a class="btn accent small" href="{{ route('admin.entries.index', ['add' => 1, 'request' => $item->id]) }}">Add funds</a>
                    <button type="button" class="danger small" data-open="reject{{ $item->id }}">Reject</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No requests are waiting.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="card list">
    <h2>Answered <span class="muted">latest 30</span></h2>
    <div class="table" data-short><table>
        <thead><tr><th>Asked</th><th>Customer</th><th>Ad account</th><th class="num">Dollars</th><th>Result</th></tr></thead>
        <tbody>
        @forelse ($closed as $item)
            <tr>
                <td data-label="Asked">{{ $item->created_at->timezone('Asia/Dhaka')->format('d M') }}</td>
                <td data-label="Customer">{{ $item->client->name }}</td>
                <td data-label="Ad account">{{ $item->ad_account_name }}<small class="mono">{{ $item->ad_account_id }}</small></td>
                <td data-label="Dollars" class="num">{{ Money::usd($item->dollar_cents) }}</td>
                <td data-label="Result"><span class="badge {{ $item->status === 'done' ? 'done' : 'off' }}">{{ $item->status === 'done' ? 'added' : 'rejected' }}</span>@if ($item->reason)<small>{{ $item->reason }}</small>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@foreach ($pending as $item)
    <dialog id="reject{{ $item->id }}" class="small-popup">
        <div class="dhead"><div><h2>Reject this request?</h2><p>{{ $item->client->name }} · {{ Money::usd($item->dollar_cents) }} · {{ $item->ad_account_name }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.requests.reject', $item) }}">
            @csrf
            <label>Reason shown to the customer <em>(optional)</em><input name="reason" maxlength="190"></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="danger">Reject</button></div>
        </form>
    </dialog>
@endforeach
@endsection
