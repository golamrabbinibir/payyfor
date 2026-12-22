@extends('layouts.app')
@section('title', $user->name)
@section('content')
<div class="head">
    <div><h1>{{ $user->name }}</h1>{{ ucfirst($user->role) }} · {{ $user->hasLogin() ? $user->email : 'No login' }}</div>
    <div>
        <button type="button" data-open="payPopup">+ Add payment</button>
        @if ($user->hasLogin())
        <form class="inline" method="post" action="{{ route('admin.users.resend', $user) }}" onsubmit="return confirm('Set a new temporary password and email it?')">
            @csrf<button class="light">Send new password</button>
        </form>
        @endif
        <form class="inline" method="post" action="{{ route('admin.users.toggle', $user) }}">
            @csrf<button class="{{ $user->active ? 'danger' : 'light' }}">{{ $user->active ? 'Disable' : 'Enable' }}</button>
        </form>
    </div>
</div>
@include('partials.totals')

<dialog id="payPopup" class="small-popup" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add payment</h2><p>{{ $user->role === 'vendor' ? 'Money you paid the vendor.' : 'Money the client paid you.' }}</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.payments.store', $user) }}">
        @csrf
        <div class="pair">
            <label>Date<input type="date" name="paid_on" value="{{ old('paid_on', now()->format('Y-m-d')) }}" required></label>
            <label>Amount (৳)<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
        </div>
        <label>Method
            <select name="method">@foreach (\App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select>
        </label>
        <label>Note<input name="note" value="{{ old('note') }}"></label>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save payment</button></div>
    </form>
</dialog>

@include('partials.statement', ['viewer' => $user->role, 'account' => $user, 'canDelete' => true])
@endsection
