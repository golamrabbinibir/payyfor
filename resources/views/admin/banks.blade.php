@extends('layouts.app')
@section('title', 'Bank accounts')
@section('section', 'Finance')
@section('content')
<div class="head">
    <div><h1>Bank accounts</h1><p class="muted">Your receiving accounts. Customers see the ones that are switched on.</p></div>
    <button type="button" class="accent" data-open="bankPopup">+ Add account</button>
</div>
<div class="banks">
    @forelse ($banks as $bank)
        <div class="card bank {{ $bank->active ? '' : 'off' }}">
            <small>{{ $bank->type }}@unless ($bank->active) · hidden @endunless</small>
            <b>{{ $bank->bank_name }}</b>
            <span class="mono">{{ $bank->account_number }}</span>
            <span>{{ $bank->account_name }}@if ($bank->branch) · {{ $bank->branch }} @endif</span>
            @if ($bank->note)<span class="muted">{{ $bank->note }}</span>@endif
            <form method="post" action="{{ route('admin.banks.toggle', $bank) }}">@csrf<button class="outline small">{{ $bank->active ? 'Hide' : 'Show' }}</button></form>
        </div>
    @empty
        <div class="card">No account yet. Add one so that customers know where to pay.</div>
    @endforelse
</div>
<dialog id="bankPopup" class="small-popup" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add a receiving account</h2><p>Check the number twice: customers will send money to it.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.banks.store') }}" autocomplete="off">
        @csrf
        <div class="pair">
            <label>Type<select name="type">@foreach (\App\Models\BankAccount::TYPES as $type)<option @selected(old('type') === $type)>{{ $type }}</option>@endforeach</select></label>
            <label>Bank name<input name="bank_name" value="{{ old('bank_name') }}" required></label>
            <label>Account name<input name="account_name" value="{{ old('account_name') }}" required></label>
            <label>Account number<input name="account_number" value="{{ old('account_number') }}" required></label>
            <label>Branch <em>(optional)</em><input name="branch" value="{{ old('branch') }}"></label>
            <label>Note <em>(optional)</em><input name="note" value="{{ old('note') }}" placeholder="e.g. Send Money only"></label>
        </div>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Save account</button></div>
    </form>
</dialog>
@endsection
