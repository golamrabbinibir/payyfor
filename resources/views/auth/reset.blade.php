@extends('auth.layout')
@section('title', 'Set a new password')
@section('content')
<h1>New password</h1>
<p class="intro">At least 8 characters.</p>
<form method="post" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
    <label for="password">New password</label>
    <div class="secret">
        <input id="password" type="password" name="password" autocomplete="new-password" required minlength="8">
        <button type="button" class="show">Show</button>
    </div>
    <label for="again">New password again</label>
    <div class="secret">
        <input id="again" type="password" name="password_confirmation" autocomplete="new-password" required>
        <button type="button" class="show">Show</button>
    </div>
    <button class="go">Save password</button>
</form>
@endsection
