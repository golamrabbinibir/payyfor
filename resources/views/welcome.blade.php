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
    <link rel="stylesheet" href="{{ asset('site.css') }}?v=1">
</head>
<body>
@php
    $account = auth()->check();
    $start = $account ? route('home') : route('register');
@endphp
<header class="top">
    <div class="wrap">
        <a class="logo" href="{{ route('landing') }}">PayyFor</a>
        <nav><a href="#services">Services</a><a href="#how">How it works</a><a href="#suppliers">Suppliers</a><a href="#faq">FAQ</a></nav>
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
            <span class="tag">Meta · TikTok · Google · USA ACH</span>
            <h1>Fund your ad accounts <em>without the hassle</em></h1>
            <p>Tell us the ad account and the amount. We add the funds, and you see every top-up, bill and invoice in your own account.</p>
            <div class="cta"><a class="btn big" href="{{ $start }}">{{ $account ? 'Open my account' : 'Get started' }}</a><a class="btn big ghost" href="#services">See services</a></div>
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

<section id="services" class="wrap">
    <h2>What we fund</h2>
    <p class="lead">One place for all your advertising money.</p>
    <div class="cards">
        <article><span class="dot meta">M</span><h3>Meta ads</h3><p>Add funds to the ad accounts you run for Facebook and Instagram.</p></article>
        <article><span class="dot tiktok">T</span><h3>TikTok ads</h3><p>Top up your TikTok Ads Manager accounts for your video campaigns.</p></article>
        <article><span class="dot google">G</span><h3>Google ads</h3><p>Funding for Google Ads accounts: Search, YouTube and Display campaigns.</p></article>
        <article><span class="dot ach">$</span><h3>USA ACH fund</h3><p>Funding by US ACH bank transfer for accounts that need a United States bank payment.</p></article>
    </div>
</section>

<section id="how" class="band">
    <div class="wrap">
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
    <h2>Everything you can see in your account</h2>
    <div class="cards three">
        <article><h3>📊 Clear due</h3><p>One total for all your ad accounts: billed, paid and still due.</p></article>
        <article><h3>🧾 Invoices</h3><p>A printable invoice for every top-up and every payment.</p></article>
        <article><h3>📱 Phone app</h3><p>Add PayyFor to your home screen and check it from anywhere.</p><a href="{{ url('app') }}">Install app →</a></article>
    </div>
</section>

<section id="suppliers" class="wrap">
    <div class="supplier">
        <div>
            <h2>For suppliers</h2>
            <p>Sign in to see your sales, card funding and ACH funding, with what has been paid and what is due in USDT.</p>
            <div class="chips"><span>🛒 Sales</span><span>💳 Card fund</span><span>🏦 ACH fund</span></div>
        </div>
        <a class="btn big light" href="{{ route('vendor.login') }}">Supplier login</a>
    </div>
</section>

<section id="faq" class="wrap faq">
    <h2>Questions</h2>
    <details><summary>Do I need an account before asking for funds?</summary><p>Yes. Create one here, or ask us and we will email your login.</p></details>
    <details><summary>I received a password by email. What now?</summary><p>Sign in with it. You will be asked to set your own password before anything else.</p></details>
    <details><summary>How do I pay?</summary><p>Your account shows our payment details for your bill. Upload the payment screenshot and we confirm it.</p></details>
    <details><summary>Can I talk to someone?</summary><p>Yes. Once signed in, use the live chat.</p></details>
</section>

<footer>
    <div class="wrap">
        <b class="logo">PayyFor</b>
        <p>Meta, TikTok and Google are trademarks of their owners. PayyFor is an independent funding service and is not affiliated with them.</p>
        <p><a href="{{ route('login') }}">Customer login</a> · <a href="{{ route('register') }}">Create account</a> · <a href="{{ route('vendor.login') }}">Supplier login</a></p>
    </div>
</footer>
</body>
</html>
