@extends('layouts.app')
@section('title', ucfirst(\App\Models\User::roleWord($role)) . 's')
@section('content')
@php use App\Support\Money; @endphp
<div class="head">
    <h1>{{ ucfirst(\App\Models\User::roleWord($role)) }}s</h1>
    <button type="button" data-open="userPopup">+ Add {{ \App\Models\User::roleWord($role) }}</button>
</div>
<dialog id="userPopup" class="small-popup" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add a {{ \App\Models\User::roleWord($role) }}</h2><p>Login details go to the email address.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.users.store', $role) }}">
        @csrf
        <label>Name<input name="name" value="{{ old('name') }}" required></label>
        <label>Email @if ($role === 'vendor')<em>(optional, needed for login)</em>@endif<input type="email" name="email" value="{{ old('email') }}" @required($role === 'client')></label>
        <div class="pair">
            <label>Phone<input name="phone" value="{{ old('phone') }}"></label>
            <label>Company<input name="company" value="{{ old('company') }}"></label>
        </div>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Create</button></div>
    </form>
</dialog>
<h2>All {{ \App\Models\User::roleWord($role) }}s</h2>
<div class="table">
    <table>
        <thead><tr><th>Name</th><th>Phone</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Due</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            @php $t = $user->totals(); @endphp
            <tr>
                <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a><small>{{ $user->hasLogin() ? $user->email : 'No login' }}</small></td>
                <td>{{ $user->phone }}</td>
                <td class="num">{{ Money::in($user->currency(), $t['billed']) }}</td>
                <td class="num">{{ Money::in($user->currency(), $t['paid']) }}</td>
                <td class="num">{{ Money::in($user->currency(), $t['due']) }}</td>
                <td><a class="btn small outline" href="{{ route('admin.users.show', $user) }}#billlink">Bill link</a> @unless ($user->active)<span class="badge off">disabled</span>@endunless</td>
            </tr>
        @empty
            <tr><td colspan="6">No {{ \App\Models\User::roleWord($role) }}s yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
