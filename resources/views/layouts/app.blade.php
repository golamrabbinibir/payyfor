<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body>
@auth
    <header>
        <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <nav>
            @if (auth()->user()->isAdmin() && ! auth()->user()->must_change_password)
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.entries.index') }}">Sales</a>
                <a href="{{ route('admin.users.index', 'client') }}">Clients</a>
                <a href="{{ route('admin.users.index', 'vendor') }}">Vendors</a>
            @endif
        </nav>
        <span>{{ auth()->user()->name }}</span>
        <a href="{{ route('password.edit') }}">Password</a>
        <form class="inline" method="post" action="{{ route('logout') }}">@csrf<button class="light">Log out</button></form>
    </header>
@endauth
<main>
    @if (session('ok'))<div class="msg">{{ session('ok') }}</div>@endif
    @if (session('error'))<div class="msg bad">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="msg bad">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @yield('content')
</main>
</body>
</html>
