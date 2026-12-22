@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="card auth">
    <h1>{{ config('app.name') }}</h1>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        <label><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button>Log in</button>
    </form>
</div>
@endsection
