@extends('layouts.app')
@section('title', 'Change password')
@section('content')
<div class="card auth">
    <h1>Change password</h1>
    @if (auth()->user()->must_change_password)
        <p>Set your own password to open your account.</p>
    @endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf @method('put')
        @unless (auth()->user()->must_change_password)
            <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        @endunless
        <label>New password (at least 8 characters)<input type="password" name="password" required minlength="8"></label>
        <label>New password again<input type="password" name="password_confirmation" required></label>
        <button>Save password</button>
    </form>
    @if (auth()->user()->must_change_password)
        <form method="post" action="{{ route('logout') }}">@csrf<button class="light">Log out</button></form>
    @endif
</div>
@endsection
