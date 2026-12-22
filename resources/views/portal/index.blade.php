@extends('layouts.app')
@section('title', 'My account')
@section('content')
<h1>My account</h1>
@include('partials.totals')
@include('partials.statement', ['viewer' => auth()->user()->role, 'canDelete' => false])
@endsection
