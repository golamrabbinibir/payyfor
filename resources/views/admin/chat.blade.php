@extends('layouts.app')
@section('title', 'Live chat')
@section('section', 'Support')
@section('content')
<div class="head"><h1>Live chat</h1></div>
<div class="chatwrap {{ $selected ? 'picked' : '' }}">
    <nav class="card list people">
        @forelse ($people as $person)
            <a class="{{ $selected?->id === $person->id ? 'on' : '' }}" href="{{ route('admin.chat.index', ['user' => $person->id]) }}">
                <span><b>{{ $person->name }}</b><small>{{ $person->role === 'vendor' ? 'Supplier' : 'Customer' }}@if (isset($previews[$person->id])) · {{ \Illuminate\Support\Str::limit($previews[$person->id]->body, 30) }}@endif</small></span>
                @if (($unread[$person->id] ?? 0) && $selected?->id !== $person->id)<em>{{ $unread[$person->id] }}</em>@endif
            </a>
        @empty
            <p class="chatempty">No customers or suppliers yet.</p>
        @endforelse
    </nav>
    <section class="card list thread">
        @if ($selected)
            <div class="chathead"><div><strong>{{ $selected->name }}</strong><small>{{ $selected->role === 'vendor' ? 'Supplier' : 'Customer' }} · {{ $selected->code() }}</small></div><a class="btn outline back" href="{{ route('admin.chat.index') }}">← All chats</a></div>
            @include('partials.chat-box', ['url' => route('admin.chat.show', $selected)])
        @else
            <p class="chatempty">Choose a person to read and reply.</p>
        @endif
    </section>
</div>
@endsection
