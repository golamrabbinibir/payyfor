@extends('auth.layout')
@section('title', $page['badge'] . ' sign in')
@section('badge', $page['badge'])
@section('content')
<h1>Sign in</h1>
<p class="intro">{{ $page['intro'] }}</p>
@if ($as === 'vendor')
<div class="services">
    <div><i>🛒</i><b>Sales</b><small>Every top-up sold through your card</small></div>
    <div><i>💳</i><b>Card fund</b><small>Cards funded and the USDT rate</small></div>
    <div><i>🏦</i><b>ACH fund</b><small>US ACH bank funding</small></div>
</div>
@endif
<form method="post" action="{{ url()->current() }}">
    @csrf
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
    <label for="password">Password</label>
    <div class="secret">
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="button" class="show">Show</button>
    </div>
    <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me signed in for <b>24 hours</b></label>
    <button class="go">Sign in</button>
</form>
<a class="link" href="{{ route($as . '.forgot') }}">Forgot password?</a>
@if ($as === 'client')
<p class="new">New to PayyFor? <a href="{{ route('register') }}">Create an account</a></p>
@endif
<a class="link" href="{{ url(['admin' => 'admin/app', 'vendor' => 'supplier/app'][$as] ?? 'app') }}">📱 Install app on your phone</a>
@endsection
