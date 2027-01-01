@extends('layouts.app')
@section('title', 'Live chat')
@section('section', 'Support')
@section('content')
<div class="head"><h1>Live chat</h1></div>
<div class="chatwrap {{ $selected || $visitor ? 'picked' : '' }}">
    <nav class="card list people">
        @foreach ($visitors as $v)
            <a class="{{ $visitor?->id === $v->id ? 'on' : '' }}" href="{{ route('admin.chat.index', ['visitor' => $v->id]) }}">
                <span><b>{{ $v->name }}</b><small>Website visitor · {{ \Illuminate\Support\Str::limit($v->messages->firstWhere('from_team', false)?->body, 30) }}</small></span>
                @if ($v->unread && $visitor?->id !== $v->id)<em>{{ $v->unread }}</em>@endif
            </a>
        @endforeach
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
        @if ($visitor)
            <div class="chathead"><div><strong>{{ $visitor->name }}</strong><small>Website visitor{{ $visitor->phone ? ' · ' . $visitor->phone : '' }}</small></div>
                <div class="buttons"><form method="post" action="{{ route('admin.chat.visitor.destroy', $visitor) }}" onsubmit="return confirm('Delete this chat?')">@csrf @method('delete')<button class="danger">Delete</button></form><a class="btn outline back" href="{{ route('admin.chat.index') }}">← All chats</a></div></div>
            @include('partials.chat-box', ['url' => route('admin.chat.visitor.messages', $visitor)])
        @elseif ($selected)
            <div class="chathead"><div><strong>{{ $selected->name }}</strong><small>{{ $selected->role === 'vendor' ? 'Supplier' : 'Customer' }} · {{ $selected->code() }}</small></div><a class="btn outline back" href="{{ route('admin.chat.index') }}">← All chats</a></div>
            @include('partials.chat-box', ['url' => route('admin.chat.show', $selected)])
        @else
            <p class="chatempty">Choose a person to read and reply.</p>
        @endif
    </section>
</div>
@endsection
