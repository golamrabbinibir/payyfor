<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    @include('partials.pwa-head', ['pwa' => ['admin' => 'admin', 'vendor' => 'supplier'][auth()->user()?->role] ?? 'client'])
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('app.css') }}?v=47">
    @include('partials.favicon')
</head>
<body>
@auth
    @php
        $me = auth()->user();
        $link = fn (string $url, bool $on, string $icon, string $label) =>
            '<a href="' . e($url) . '" class="' . ($on ? 'on' : '') . '"><svg viewBox="0 0 24 24"><path d="' . $icon . '"/></svg>' . e($label) . '</a>';
        $home = 'M3 11l9-8 9 8M5 10v10h14V10';
        $sales = 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v10M15 9h-4.5a1.5 1.5 0 000 3h3a1.5 1.5 0 010 3H9';
        $plus = 'M12 5v14M5 12h14';
        $people = 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21a7 7 0 0114 0M17 11a3 3 0 100-6M22 20a6 6 0 00-5-6';
        $box = 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10';
        $lock = 'M6 11h12v10H6zM8 11V7a4 4 0 018 0v4';
    @endphp
    <aside>
        <a class="brand" href="{{ route('home') }}"><strong>@include('partials.logo')</strong><small>Ad account funding</small></a>
        <nav>
            @if (! $me->must_change_password)
                @if ($me->isAdmin())
                    @if ($me->allows('dashboard'))
                    {!! $link(route('admin.dashboard'), request()->routeIs('admin.dashboard'), $home, 'Dashboard') !!}
                    @endif
                    <h6>Clients &amp; ads</h6>
                    @if ($me->allows('clients'))
                    {!! $link(route('admin.users.index', 'client'), request()->is('admin/clients'), $people, 'Clients') !!}
                    @endif
                    <h6>Finance</h6>
                    @if ($me->allows('entries'))
                    {!! $link(route('admin.entries.index'), request()->routeIs('admin.entries.*'), $sales, 'Add funds') !!}
                    @endif
                    @php $asked = \App\Models\FundRequest::pending()->count(); @endphp
                    @if ($me->allows('requests'))
                    <a href="{{ route('admin.requests.index') }}" class="{{ request()->routeIs('admin.requests.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="{{ $plus }}"/></svg>Fund requests
                        @if ($asked)<em>{{ $asked }}</em>@endif</a>
                    @endif
                    @if ($me->allows('payments'))
                    {!! $link(route('admin.payments.index'), request()->routeIs('admin.payments.*'), $box, 'Payments') !!}
                    @endif
                    @php $toApprove = \App\Models\PaymentProof::pending()->count(); @endphp
                    @if ($me->allows('approvals'))
                    <a href="{{ route('admin.approvals.index') }}" class="{{ request()->routeIs('admin.approvals.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M5 12l4 4 10-10"/></svg>Approvals
                        @if ($toApprove)<em>{{ $toApprove }}</em>@endif</a>
                    @endif
                    @if ($me->allows('banks'))
                    {!! $link(route('admin.banks.index'), request()->routeIs('admin.banks.*'), 'M3 10l9-6 9 6M5 10v8M10 10v8M14 10v8M19 10v8M3 20h18', 'Bank accounts') !!}
                    @endif
                    @if ($me->allows('vendors'))
                    {!! $link(route('admin.users.index', 'vendor'), request()->is('admin/vendors'), $box, 'Suppliers') !!}
                    @endif
                    {{-- Profit & report lives inside Treasury; Team access is in the account menu at the top. --}}
                    @if ($me->allows('treasury') || $me->allows('report'))
                    {!! $link(route($me->allows('treasury') ? 'admin.treasury' : 'admin.report'), request()->routeIs('admin.treasury*', 'admin.report*'), 'M6 11h12v9H6zM9 11V8a3 3 0 016 0v3', $me->allows('treasury') ? 'Treasury' : 'Profit & report') !!}
                    @endif
                    <h6>Support</h6>
                    @php $waiting = \App\Models\Message::unreadForAdmin()->count() + \App\Models\VisitorMessage::unreadForAdmin()->count(); @endphp
                    @if ($me->allows('chat'))
                    <a href="{{ route('admin.chat.index') }}" class="{{ request()->routeIs('admin.chat.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/></svg>Live chat
                        <em class="navbadge" data-url="{{ route('admin.chat.unread') }}" @if (! $waiting) hidden @endif>{{ $waiting }}</em></a>
                    @endif
                @else
                    @if ($me->role === 'client')
                        <a class="cta" href="{{ route('portal', ['request' => 1]) }}" data-request><svg viewBox="0 0 24 24"><path d="{{ $plus }}"/></svg>Request funds</a>
                        {!! $link(route('portal'), request()->routeIs('portal'), $home, 'My account') !!}
                        {!! $link(route('portal.bills'), request()->routeIs('portal.bills'), 'M7 3h10v18l-2.5-2-2.5 2-2.5-2L7 21zM10 8h4M10 12h4', 'Bills') !!}
                        {!! $link(route('portal.funds'), request()->routeIs('portal.funds'), $sales, 'Ad fund history') !!}
                        {!! $link(route('portal.payments'), request()->routeIs('portal.payments'), $box, 'Payment history') !!}
                        {!! $link(route('portal.requests'), request()->routeIs('portal.requests'), 'M4 6h16M4 12h16M4 18h10', 'My requests') !!}
                    @else
                        {!! $link(route('portal'), request()->routeIs('portal'), $home, 'My account') !!}
                        {!! $link(route('portal.bills'), request()->routeIs('portal.bills'), 'M7 3h10v18l-2.5-2-2.5 2-2.5-2L7 21zM10 8h4M10 12h4', 'Bills') !!}
                        {!! $link(route('portal.funds'), request()->routeIs('portal.funds'), $sales, 'Top-up history') !!}
                        {!! $link(route('portal.payments'), request()->routeIs('portal.payments'), $box, 'Payment history') !!}
                    @endif
                @endif
            @endif
            @if ($me->must_change_password)
                {!! $link(route('password.edit'), true, $lock, 'Password') !!}
            @endif
        </nav>
    </aside>
    <div class="shade"></div>
    @include('partials.tabbar')
    <div class="page">
        <header>
            <button type="button" class="menu" aria-label="Open menu" aria-expanded="false">☰</button>
            <span class="mbrand">@include('partials.logo')</span>
            <span class="crumb">PayyFor · @hasSection('section') @yield('section') @else {{ ucfirst(\App\Models\User::roleWord($me->role)) }} @endif</span>
            @include('partials.topmenu')
        </header>
        @if ($me->role === 'client' && ! $me->must_change_password && ($tops = \App\Support\Setting::topMessages()))
            <div class="topbar" data-messages="{{ json_encode($tops) }}">{{ $tops[0] }}</div>
        @endif
@endauth
<main>
    @if (session('ok'))<div class="msg">{{ session('ok') }}</div>@endif
    @if (session('error'))<div class="msg bad">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="msg bad">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @if (in_array(auth()->user()?->role, ['client', 'vendor'], true) && ! auth()->user()->must_change_password)
        @include('partials.push')
    @endif
    @yield('content')
</main>
@auth
    </div>
@endauth
@include('partials.popups')
@include('partials.mobile')
@include('partials.short-lists')
@auth
    @include('partials.chat-script')
@endauth
</body>
</html>
