<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@600;700&family=Kaushan+Script&display=swap">
    <link rel="stylesheet" href="{{ asset('auth.css') }}?v=2">
</head>
<body>
<main>
    <div class="top">
        <div class="logo"><b>{{ config('app.name') }}</b><small>Ad account funding</small></div>
        @hasSection('badge')<span class="pill">@yield('badge')</span>@endif
    </div>
    @if (session('ok'))<p class="msg ok">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p class="msg bad">{{ $errors->first() }}</p>@endif
    @yield('content')
</main>
<script>
document.querySelectorAll('.show').forEach(button => button.addEventListener('click', () => {
    const input = button.previousElementSibling, hidden = input.type === 'password';
    input.type = hidden ? 'text' : 'password';
    button.textContent = hidden ? 'Hide' : 'Show';
}));
</script>
</body>
</html>
