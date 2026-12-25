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
    <link rel="stylesheet" href="{{ asset('site.css') }}?v=5">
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
        <nav><a href="#services">Services</a><a href="#how">How it works</a>@if ($clients)<a href="#clients">Clients</a>@endif<a href="#faq">FAQ</a>@if ($contact)<a href="#contact">Contact</a>@endif</nav>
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

<div class="wrap">
    <div class="promise">
        <div><span>⚡</span><b>Quick top-ups</b><small>Request online any time</small></div>
        <div><span>🔒</span><b>Private account</b><small>Your own secure login</small></div>
        <div><span>🧾</span><b>Clear billing</b><small>Every dollar on an invoice</small></div>
        <div><span>💬</span><b>Real support</b><small>Chat with our team</small></div>
    </div>
</div>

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

<section id="how" class="band">
    <div class="wrap">
        <span class="over">Simple</span>
        <h2>How it works</h2>
        <ol class="steps">
            <li><b>Create your account</b><span>Sign up with your email, or use the login we send you.</span></li>
            <li><b>Request funds</b><span>Choose the ad account and enter how many dollars you need.</span></li>
            <li><b>We add the funds</b><span>The top-up appears in your history with its rate and amount.</span></li>
            <li><b>Pay your bill</b><span>Pay to our bank account, upload the screenshot, and we confirm it.</span></li>
        </ol>
    </div>
</section>

<section class="wrap">
    <span class="over">Your portal</span>
    <h2>Everything you can see in your account</h2>
    <div class="cards three">
        <article><h3>📊 Clear due</h3><p>One total for all your ad accounts: billed, paid and still due.</p></article>
        <article><h3>🧾 Invoices</h3><p>A printable invoice for every top-up and every payment.</p></article>
        <article><h3>📱 Phone app</h3><p>Add PayyFor to your home screen and get a notification for every top-up.</p><a href="{{ url('app') }}">Install app →</a></article>
    </div>
</section>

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

<section id="faq" class="wrap faq">
    <span class="over">Help</span>
    <h2>Questions</h2>
    <details><summary>Do I need an account before asking for funds?</summary><p>Yes. Create one here, or ask us and we will email your login.</p></details>
    <details><summary>I received a password by email. What now?</summary><p>Sign in with it. You will be asked to set your own password before anything else.</p></details>
    <details><summary>How do I pay?</summary><p>Your account shows our payment details for your bill. Upload the payment screenshot and we confirm it.</p></details>
    <details><summary>Can I talk to someone?</summary><p>Yes. Once signed in, use the live chat.</p></details>
</section>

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
