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
    <section class="card">
        <h2 class="first">Profile photo</h2>
        <div class="photorow">@include('partials.avatar')
            <form method="post" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
                @csrf
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" required>
                <button>Upload photo</button>
            </form>
        </div>
        <p class="muted">PNG, JPG or WebP, up to 2 MB. A square picture looks best.</p>
        @if ($me->photo)
            <form method="post" action="{{ route('profile.photo.remove') }}">@csrf @method('delete')<button class="linkbtn">Remove photo</button></form>
        @endif
        <p><a class="btn outline" href="{{ route('password.edit') }}">Change password</a></p>
    </section>
</div>
@if ($me->isOwner())
<div class="logoutbar card">
    <div><b>Website clients</b><p class="muted">Add client names and logos shown on payyfor.com.</p></div>
    <a class="btn" href="{{ route('admin.website') }}#clients">Add clients</a>
</div>
<div class="logoutbar card">
    <div><b>Settings</b><p class="muted">Logos, icons, email server and top bar messages.</p></div>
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
