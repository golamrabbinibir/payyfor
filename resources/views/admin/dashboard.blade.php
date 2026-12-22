@extends('layouts.app')
@section('content')
@php use App\Support\Money; @endphp
<div class="head"><h1>Dashboard</h1><a class="btn" href="{{ route('admin.entries.create') }}">+ New sale</a></div>
<div class="stats">
    <div class="card stat"><small>Total dollars</small><b>{{ Money::usd($sum['dollars']) }}</b></div>
    <div class="card stat"><small>Clients owe you</small><b>{{ Money::taka($sum['clientDue']) }}</b></div>
    <div class="card stat"><small>You owe vendors</small><b>{{ Money::taka($sum['vendorDue']) }}</b></div>
    <div class="card stat"><small>Profit (rated sales)</small><b>{{ Money::taka($sum['profit']) }}</b></div>
    <div class="card stat"><small>Buying rate missing</small><b>{{ $sum['unrated'] }}</b></div>
</div>
<h2>Latest sales</h2>
@include('admin.partials.entry-table')
@endsection
