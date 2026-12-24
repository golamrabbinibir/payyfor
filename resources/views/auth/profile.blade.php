@extends('layouts.app')
@section('title', 'Profile')
@section('section', 'Account')
@section('content')
@php $me = auth()->user(); @endphp
<div class="head">
    <div><h1>My profile</h1><p class="muted">{{ $me->email }} · {{ ['admin' => 'Admin', 'client' => 'Customer', 'vendor' => 'Supplier'][$me->role] }}@unless ($me->isAdmin()) · {{ $me->code() }} @endunless</p></div>
</div>
<div class="two">
    <section class="card">
        <h2 class="first">Details</h2>
        <form method="post" action="{{ route('profile.update') }}" class="stack">
            @csrf @method('put')
            <label>Name<input name="name" maxlength="120" value="{{ old('name', $me->name) }}" required></label>
            <label>Email (used to sign in)<input value="{{ $me->email }}" disabled></label>
            <label>Phone<input name="phone" maxlength="30" value="{{ old('phone', $me->phone) }}"></label>
            <label>Company<input name="company" maxlength="120" value="{{ old('company', $me->company) }}"></label>
            <button>Save details</button>
        </form>
    </section>
    <section class="card" id="password">
        <h2 class="first">Change password</h2>
        <form method="post" action="{{ route('password.update') }}" class="stack">
            @csrf @method('put')
            <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>New password (at least 8 characters)<input type="password" name="password" autocomplete="new-password" required minlength="8"></label>
            <label>New password again<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button>Save password</button>
        </form>
    </section>
</div>
@if ($me->isOwner())
<div class="logoutbar card">
    <div><b>Settings</b><p class="muted">Website logo, link logo, support icon and app icon.</p></div>
    <a class="btn" href="{{ route('admin.settings') }}">Open settings</a>
</div>
@endif
<div class="logoutbar card">
    <div><b>Phone app</b><p class="muted">Add PayyFor to your home screen.</p></div>
    <a class="btn" href="{{ url(['admin' => 'admin/app', 'vendor' => 'supplier/app'][$me->role] ?? 'app') }}">Install app</a>
</div>
<form method="post" action="{{ route('logout') }}" class="logoutbar card">
    @csrf
    <div><b>Sign out</b><p class="muted">Signs you out on this device.</p></div>
    <button class="danger">Log out</button>
</form>
@endsection
