@extends('layouts.app')
@section('title', 'Treasury')
@section('section', 'Finance')
@section('content')
<div class="head"><div><h1>Treasury</h1><p class="muted">How much money the business has: the opening total, each month's final result, and withdrawals.</p></div></div>
<div class="card lockbox">
    <i>🔒</i>
    @if ($hasPin)
        <h2>Enter your PIN</h2>
        <p class="muted">The Treasury opens only with your own PIN.</p>
        <form method="post" action="{{ route('admin.treasury.open') }}" autocomplete="off">
            @csrf
            <label>PIN<input type="password" name="pin" inputmode="numeric" maxlength="8" autocomplete="off" required autofocus></label>
            <button>Open</button>
        </form>
        <button type="button" class="linkbtn" data-open="pinPopup">Forgot your PIN?</button>
    @else
        <h2>Set your PIN</h2>
        <p class="muted">Choose 4 to 8 digits. The Treasury will open only with it.</p>
        <button type="button" data-open="pinPopup">Set PIN</button>
    @endif
</div>
<dialog id="pinPopup" class="small-popup" @if ($errors->has('password') || $errors->has('pin') && old('password') !== null) data-show @endif>
    <div class="dhead"><div><h2>{{ $hasPin ? 'New PIN' : 'Set your PIN' }}</h2><p>Your account password confirms it is you.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.treasury.pin') }}" autocomplete="off">
        @csrf
        <label>Account password<input type="password" name="password" required></label>
        <div class="pair">
            <label>New PIN<input type="password" name="pin" inputmode="numeric" maxlength="8" autocomplete="new-password" required></label>
            <label>PIN again<input type="password" name="pin_confirmation" inputmode="numeric" maxlength="8" autocomplete="new-password" required></label>
        </div>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save PIN</button></div>
    </form>
</dialog>
@endsection
