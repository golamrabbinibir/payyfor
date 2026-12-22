@extends('layouts.app')
@section('title', ucfirst($role) . 's')
@section('content')
@php use App\Support\Money; @endphp
<h1>{{ ucfirst($role) }}s</h1>
<form class="card" method="post" action="{{ route('admin.users.store', $role) }}">
    @csrf
    <div class="grid">
        <label>Name<input name="name" value="{{ old('name') }}" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
        <label>Phone<input name="phone" value="{{ old('phone') }}"></label>
        <label>Company<input name="company" value="{{ old('company') }}"></label>
        <button>Create and email login</button>
    </div>
</form>
<h2>All {{ $role }}s</h2>
<div class="table">
    <table>
        <thead><tr><th>Name</th><th>Phone</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Due</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            @php $t = $user->totals(); @endphp
            <tr>
                <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a><small>{{ $user->email }}</small></td>
                <td>{{ $user->phone }}</td>
                <td class="num">{{ Money::taka($t['billed']) }}</td>
                <td class="num">{{ Money::taka($t['paid']) }}</td>
                <td class="num">{{ Money::taka($t['due']) }}</td>
                <td>@unless ($user->active)<span class="badge off">disabled</span>@endunless</td>
            </tr>
        @empty
            <tr><td colspan="6">No {{ $role }}s yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
