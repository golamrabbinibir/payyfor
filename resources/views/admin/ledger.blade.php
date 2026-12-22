@extends('layouts.app')
@section('title', $user->name)
@section('content')
<div class="head">
    <div><h1>{{ $user->name }}</h1>{{ ucfirst($user->role) }} · {{ $user->email }}</div>
    <div>
        <form class="inline" method="post" action="{{ route('admin.users.resend', $user) }}" onsubmit="return confirm('Set a new temporary password and email it?')">
            @csrf<button class="light">Send new password</button>
        </form>
        <form class="inline" method="post" action="{{ route('admin.users.toggle', $user) }}">
            @csrf<button class="{{ $user->active ? 'danger' : 'light' }}">{{ $user->active ? 'Disable' : 'Enable' }}</button>
        </form>
    </div>
</div>
@include('partials.totals')

<h2>Add payment ({{ $user->role === 'vendor' ? 'you paid the vendor' : 'client paid you' }})</h2>
<form class="card grid" method="post" action="{{ route('admin.payments.store', $user) }}">
    @csrf
    <label>Date<input type="date" name="paid_on" value="{{ old('paid_on', now()->format('Y-m-d')) }}" required></label>
    <label>Amount (৳)<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
    <label>Method
        <select name="method">@foreach (\App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select>
    </label>
    <label>Note<input name="note" value="{{ old('note') }}"></label>
    <button>Save payment</button>
</form>

@include('partials.statement', ['viewer' => $user->role, 'canDelete' => true])
@endsection
