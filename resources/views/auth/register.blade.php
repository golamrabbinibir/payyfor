@extends('auth.layout')
@section('title', 'Create account')
@section('badge', 'Customer')
@section('content')
<h1>Create account</h1>
<p class="intro">Open your own PayyFor account. You sign in with this email and password.</p>
<form method="post" action="{{ route('register') }}">
    @csrf
    <label for="name">Your name</label>
    <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required>
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
    <label for="phone">Phone / WhatsApp</label>
    <input id="phone" type="text" inputmode="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" required>
    <label for="company">Business name (optional)</label>
    <input id="company" type="text" name="company" value="{{ old('company') }}" maxlength="120">
    <label for="password">Password (at least 8 characters)</label>
    <div class="secret"><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required><button type="button" class="show">Show</button></div>
    <label for="password_confirmation">Password again</label>
    <div class="secret"><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required><button type="button" class="show">Show</button></div>
    <div class="trap" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <button class="go">Create account</button>
</form>
<p class="new">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
