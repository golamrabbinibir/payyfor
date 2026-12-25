@php
    $role = ['admin' => $me->isOwner() ? 'Admin' : 'Team', 'client' => 'Customer', 'vendor' => 'Supplier'][$me->role];
    $notes = $me->must_change_password ? collect() : \App\Support\Notices::for($me);
    $unread = \App\Support\Notices::unread($me, $notes);
@endphp
<div class="topright">
    @unless ($me->must_change_password)
    <details class="drop bell">
        <summary aria-label="Notifications"><svg viewBox="0 0 24 24"><path d="M6 9a6 6 0 0112 0c0 6 2 7 2 8H4c0-1 2-2 2-8M10 21h4"/></svg>@if ($unread)<em>{{ $unread }}</em>@endif</summary>
        <div class="panel wide">
            <div class="panelhead"><b>Notifications</b>
                <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="linkbtn">Mark all read</button></form></div>
            <div class="notes">
                @forelse ($notes->take(8) as $item)
                    <a href="{{ $item['url'] }}">{{ $item['text'] }}<small>{{ $item['at']->diffForHumans() }}</small></a>
                @empty
                    <p class="muted">Nothing new.</p>
                @endforelse
            </div>
            <a class="seeall" href="{{ route('notifications') }}">See all notifications</a>
        </div>
    </details>
    @endunless
    <details class="drop usermenu">
        <summary aria-label="My account">@include('partials.avatar')<span>{{ $me->name }}</span><b>⌄</b></summary>
        <div class="panel">
            <div class="who2"><b>{{ $me->name }}</b><small>{{ $me->email }}</small><span class="rolepill">{{ $role }}</span></div>
            @if (! $me->must_change_password)
                <a href="{{ route('profile.edit') }}">My profile</a>
                <a href="{{ route('notifications') }}">Notifications</a>
                <a href="{{ route('password.edit') }}">Change password</a>
                @if ($me->isOwner())
                    <a href="{{ route('admin.settings') }}">Settings <small>logo, email</small></a>
                    <a href="{{ route('admin.website') }}">Website <small>text, clients</small></a>
                    <a href="{{ route('admin.team') }}">Team access</a>
                @endif
                <a href="{{ url(['admin' => 'admin/app', 'vendor' => 'supplier/app'][$me->role] ?? 'app') }}">Install app</a>
            @endif
            <form method="post" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
        </div>
    </details>
</div>
