@extends('auth.layout')
@section('title', 'Forgot password')
@section('badge', $page['badge'])
@section('content')
<h1>Forgot password</h1>
<p class="intro">Enter your email and we will send you a link to set a new password.</p>
<form method="post" action="{{ url()->current() }}">
    @csrf
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
    <button class="go">Send reset link</button>
</form>
<a class="link" href="{{ route(['admin' => 'admin.login', 'client' => 'login', 'vendor' => 'vendor.login'][$as]) }}">Back to sign in</a>
@endsection
