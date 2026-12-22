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
            <label>Amount ({{ $user->role === 'vendor' ? 'USDT' : '৳' }})<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
        </div>
        <label>Method
            <select name="method">@foreach ($user->role === 'vendor' ? \App\Models\Payment::USDT_METHODS : \App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select>
        </label>
        @if ($user->role === 'client')
        <label>Which bank <em>(optional)</em><select name="bank_account_id"><option value="">—</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->label() }}</option>@endforeach</select></label>
        @endif
        <label>Note<input name="note" value="{{ old('note') }}"></label>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save payment</button></div>
    </form>
</dialog>

@if ($bills)
    @include('partials.bills', ['button' => 'Mark paid'])
    <dialog id="payBills" class="small-popup">
        <div class="dhead"><div><h2>Mark paid</h2><p>Ticked bills are paid first; with none ticked, the oldest ones.</p></div><button class="x" type="button" data-close>✕</button></div>
        <form id="payForm" method="post" action="{{ route('admin.payments.store', $user) }}">
            @csrf
            <div class="pair">
                <label>Date<input type="date" name="paid_on" value="{{ now()->format('Y-m-d') }}" required></label>
                <label>Amount (৳)<input name="amount" inputmode="decimal" required></label>
                <label>Method<select name="method">@foreach (\App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select></label>
                <label>Which bank<select name="bank_account_id"><option value="">No bank (cash)</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->label() }}</option>@endforeach</select></label>
            </div>
            <label>Note<input name="note" maxlength="255"></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Mark paid</button></div>
        </form>
    </dialog>
@endif

@include('partials.statement', ['viewer' => $user->role, 'account' => $user, 'canDelete' => true])
@endsection
