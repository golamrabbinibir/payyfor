@extends('layouts.app')
@section('title', 'Team access')
@section('section', 'Team')
@section('content')
<div class="head">
    <div><h1>Team access</h1><p class="muted">Give each person only the parts they need. Only you, the owner, can see this page.</p></div>
    <button type="button" data-open="memberAdd">+ Add team member</button>
</div>

@forelse ($members as $member)
    <section class="card member">
        <div class="memberhead">
            <div><b>{{ $member->name }}</b><small>{{ $member->email }}</small></div>
            @unless ($member->active)<span class="badge off">disabled</span>@endunless
        </div>
        <form method="post" action="{{ route('admin.team.update', $member) }}">
            @csrf @method('put')
            @include('admin.partials.permissions', ['has' => $member->permissions ?? []])
            <button>Save access</button>
        </form>
        <div class="linkrow">
            <button type="button" class="light" data-open="memberEdit{{ $member->id }}">Edit name / email</button>
            <form method="post" action="{{ route('admin.team.password', $member) }}" onsubmit="return confirm('Set a new temporary password and email it?')">@csrf<button class="light">Send new password</button></form>
            <form method="post" action="{{ route('admin.team.status', $member) }}">@csrf<button class="{{ $member->active ? 'danger' : 'light' }}">{{ $member->active ? 'Disable' : 'Enable' }}</button></form>
        </div>
    </section>
    @php $bad = $errors->getBag('member' . $member->id); @endphp
    <dialog id="memberEdit{{ $member->id }}" @if ($bad->any()) data-show @endif>
        <div class="dhead"><div><h2>Edit {{ $member->name }}</h2><p>If you change the email, the old password stops working and a new one is sent to the new address.</p></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.team.details', $member) }}">
            @csrf @method('put')
            @if ($bad->any())<p class="info">{{ $bad->first() }}</p>@endif
            <label>Name<input name="name" value="{{ $bad->any() ? old('name') : $member->name }}" required></label>
            <label>Email<input type="email" name="email" value="{{ $bad->any() ? old('email') : $member->email }}" required></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save</button></div>
        </form>
    </dialog>
@empty
    <section class="card"><p class="muted">No team members yet.</p></section>
@endforelse

<dialog id="memberAdd" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add a team member</h2><p>They get their login by email and set their own password.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.team.add') }}">
        @csrf
        <div class="pair">
            <label>Name<input name="name" value="{{ old('name') }}" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
        </div>
        @include('admin.partials.permissions', ['has' => old('permissions', [])])
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Create</button></div>
    </form>
</dialog>
@endsection
