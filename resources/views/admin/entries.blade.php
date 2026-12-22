@extends('layouts.app')
@section('title', 'Sales')
@section('content')
<div class="head">
    <h1>Sales</h1>
    <form method="get" class="head">
        <input name="q" value="{{ $q }}" placeholder="Client, ad account, ref, last 4" style="width:260px">
        <button class="light">Search</button>
        <a class="btn" href="{{ route('admin.entries.create') }}">+ New sale</a>
    </form>
</div>
@include('admin.partials.entry-table')
<div class="pages">{{ $entries->links('pagination::simple-default') }}</div>
@endsection
