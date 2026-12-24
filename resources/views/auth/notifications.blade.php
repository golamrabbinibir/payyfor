@extends('layouts.app')
@section('title', 'Notifications')
@section('section', 'Account')
@section('content')
<div class="head"><div><h1>Notifications</h1></div>
    <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="outline">Mark all as read</button></form>
</div>
<section class="card notes">
    @forelse ($items as $item)
        <a href="{{ $item['url'] }}">{{ $item['text'] }}<small>{{ $item['at']->diffForHumans() }}</small></a>
    @empty
        <p class="muted">Nothing new.</p>
    @endforelse
</section>
@endsection
