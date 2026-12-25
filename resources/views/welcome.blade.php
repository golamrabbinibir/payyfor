<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="PayyFor adds funds to Meta, TikTok and Google ad accounts, and handles USA ACH funding. Request online, track your bill and download invoices.">
    @include('partials.pwa-head', ['pwa' => 'client'])
    <title>PayyFor · Ad account funding for Meta, TikTok and Google</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@600;700;800&family=Kaushan+Script&display=swap">
    <link rel="stylesheet" href="{{ asset('site.css') }}?v=6">
    @include('partials.favicon')
</head>
<body>
@php
    use App\Support\Site;
    $account = auth()->check();
    $start = $account ? route('home') : route('register');
    $phone = Site::text('site_phone');
    $whatsapp = preg_replace('/\D/', '', Site::text('site_whatsapp'));
    $telegram = ltrim(Site::text('site_telegram'), '@');
    $email = Site::text('site_email');
    $address = Site::text('site_address');
    $facebook = Site::text('site_facebook');
    $about = Site::text('site_about');
    $contact = $phone || $whatsapp || $telegram || $email || $address || $facebook;
    $clients = Site::clients();
@endphp
<header class="top">
    <div class="wrap">
        <a class="logo" href="{{ route('landing') }}">@include('partials.logo')</a>
        <nav><a href="#services">Services</a>@if ($clients)<a href="#clients">Clients</a>@endif
            @if ($contact)<a href="#contact">Contact</a>@endif</nav>
        <div class="doors">
            @if ($account)
                <a class="btn" href="{{ route('home') }}">My account</a>
            @else
                <a class="btn ghost" href="{{ route('login') }}">Log in</a>
                <a class="btn" href="{{ route('register') }}">Create account</a>
            @endif
        </div>
    </div>
</header>

<section class="hero">
    <div class="wrap">
        <div>
            <span class="tag">{{ Site::text('site_badge') }}</span>
            <h1>{{ Site::text('site_title') }} <em>{{ Site::text('site_highlight') }}</em></h1>
            <p>{{ Site::text('site_intro') }}</p>
            <div class="cta">
                <a class="btn big" href="{{ $start }}">{{ $account ? 'Open my account' : 'Get started' }} →</a>
                @if ($whatsapp)<a class="btn big wa" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp us</a>
                @else<a class="btn big ghost" href="#services">See services</a>@endif
            </div>
            <ul class="ticks"><li>Pay in BDT</li><li>Invoice for every top-up</li><li>Live chat support</li></ul>
        </div>
        <div class="mock" aria-hidden="true">
            <small>Fund request</small>
            <div class="row"><span class="dot meta">M</span><div><b>Meta ad account</b><small>Funds added</small></div><i>✓</i></div>
            <div class="row"><span class="dot tiktok">T</span><div><b>TikTok ad account</b><small>Funds added</small></div><i>✓</i></div>
            <div class="row"><span class="dot google">G</span><div><b>Google Ads account</b><small>Being processed</small></div><i class="wait">…</i></div>
        </div>
    </div>
</section>

@php
    $stats = collect([1, 2, 3])->map(fn ($i) => [Site::text("site_stat{$i}_number"), Site::text("site_stat{$i}_label")])->filter(fn ($stat) => $stat[0] !== '');
@endphp
@if ($stats->count())
<div class="wrap">
    <div class="stats" style="--n: {{ $stats->count() }}">
        @foreach ($stats as [$number, $label])<div><b>{{ $number }}</b><small>{{ $label }}</small></div>@endforeach
    </div>
</div>
@endif

<section id="services" class="wrap">
    <span class="over">Services</span>
    <h2>What we fund</h2>
    <p class="lead">One place for all your advertising money.</p>
    <div class="cards">
        <article><span class="dot meta">M</span><h3>Meta ads</h3><p>Add funds to the ad accounts you run for Facebook and Instagram.</p></article>
        <article><span class="dot tiktok">T</span><h3>TikTok ads</h3><p>Top up your TikTok Ads Manager accounts for your video campaigns.</p></article>
        <article><span class="dot google">G</span><h3>Google ads</h3><p>Funding for Google Ads accounts: Search, YouTube and Display campaigns.</p></article>
        <article><span class="dot ach">$</span><h3>USA ACH fund</h3><p>Funding by US ACH bank transfer for accounts that need a United States bank payment.</p></article>
    </div>
</section>

@if ($about)
<section class="wrap about">
    <span class="over">About us</span>
    <h2>Who we are</h2>
    <p>{!! nl2br(e($about)) !!}</p>
</section>
@endif

@if (! $clients && $account && auth()->user()->isOwner())
<p class="wrap ownerhint">Only you see this: the client list is empty. <a href="{{ route('admin.website') }}#clients">Add your clients</a> and they appear here.</p>
@endif

@if ($clients)
<section id="clients" class="clients">
    <div class="wrap">
        <span class="over">Trusted by</span>
        <h2>{{ Site::text('site_clients_title') }}</h2>
    </div>
    {{-- A short list stands still; a long one scrolls, with a second copy to make the loop seamless. --}}
    @php $moving = count($clients) > 5; @endphp
    <div class="strip {{ $moving ? 'moving' : '' }}">
        <ul style="--time: {{ count($clients) * 3 }}s">
            @foreach ($moving ? [false, true] : [false] as $copy)
                @foreach ($clients as $client)
                    <li @if ($copy) aria-hidden="true" class="copy" @endif>
                        @if ($client['url'])<a href="{{ $client['url'] }}" target="_blank" rel="noopener nofollow" @if ($copy) tabindex="-1" @endif>@endif
                        @if ($logo = Site::logoUrl($client))<img src="{{ $logo }}" alt="{{ $client['name'] }}" loading="lazy">@else<b>{{ $client['name'] }}</b>@endif
                        @if ($client['url'])</a>@endif
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
</section>
@endif

@if ($whatsapp || $telegram || $phone || $email)
<section class="wrap talk">
    <span class="over">Talk to us</span>
    <h2>Need funds or have a question?</h2>
    <p class="lead">Reach our team the way you like.</p>
    <div class="ways">
        @if ($whatsapp)<a class="wa" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><span>💬</span><b>WhatsApp</b><small>Chat with us</small></a>@endif
        @if ($telegram)<a class="tg" href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener"><span>✈️</span><b>Telegram</b><small>&#64;{{ $telegram }}</small></a>@endif
        @if ($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><span>📞</span><b>Call us</b><small>{{ $phone }}</small></a>@endif
        @if ($email)<a href="mailto:{{ $email }}"><span>✉️</span><b>Email</b><small>{{ $email }}</small></a>@endif
    </div>
</section>
@endif

<section class="wrap">
    <div class="callout">
        <div><h2>Ready to fund your next campaign?</h2><p>Open your account and send your first request.</p></div>
        <a class="btn big light" href="{{ $start }}">{{ $account ? 'Open my account' : 'Create account' }}</a>
    </div>
</section>

<footer id="contact">
    <div class="wrap cols">
        <div>
            <b class="logo">@include('partials.logo')</b>
            <p>Ad account funding for Meta, TikTok and Google.</p>
        </div>
        @if ($contact)
        <div>
            <h4>Contact</h4>
            @if ($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">📞 {{ $phone }}</a>@endif
            @if ($whatsapp)<a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">💬 WhatsApp</a>@endif
            @if ($telegram)<a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener">✈️ Telegram</a>@endif
            @if ($email)<a href="mailto:{{ $email }}">✉️ {{ $email }}</a>@endif
            @if ($facebook)<a href="{{ $facebook }}" target="_blank" rel="noopener">👍 Facebook</a>@endif
            @if ($address)<span>📍 {{ $address }}</span>@endif
        </div>
        @endif
        <div>
            <h4>Account</h4>
            <a href="{{ route('login') }}">Customer login</a>
            <a href="{{ route('register') }}">Create account</a>
            <a href="{{ url('app') }}">Install app</a>
        </div>
    </div>
    <p class="wrap legal">© {{ date('Y') }} PayyFor. Meta, TikTok and Google are trademarks of their owners. PayyFor is an independent funding service and is not affiliated with them.</p>
</footer>
@if ($whatsapp)<a class="floatwa" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="WhatsApp us"><svg viewBox="0 0 24 24"><path d="M4 20l1.3-4A8 8 0 1112 20a8 8 0 01-2.7-1.2z"/></svg></a>@endif
</body>
</html>
