@extends('layouts.app')
@section('title', $entry->exists ? 'Edit top-up' : 'Add funds')
@section('content')
<h1>{{ $entry->exists ? 'Edit ' . $entry->reference : 'Add funds to an ad account' }}</h1>
<div class="card narrow">@include('admin.partials.entry-fields')</div>
@endsection
