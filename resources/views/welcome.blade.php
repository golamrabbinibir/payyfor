<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Meta, TikTok and Google ad account funding at a low rate, USA ACH funding and international website payments.">
    @include('partials.pwa-head', ['pwa' => 'client'])
    <title>PayyFor · Ad account funding for Meta, TikTok and Google</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@600;700;800&family=Kaushan+Script&display=swap">
    <link rel="stylesheet" href="{{ asset('site.css') }}?v=18">
    @include('partials.favicon')
</head>
<body>
@php
    use App\Support\Site;
    // The team browses the website like any visitor; their panel has its own address.
    $account = auth()->check() && ! auth()->user()->isAdmin();
    $phone = Site::text('site_phone');
    $telegram = ltrim(Site::text('site_telegram'), '@');
    $email = Site::text('site_email');
    $address = Site::text('site_address');
    $facebook = Site::text('site_facebook');
    $about = Site::text('site_about');
    $contact = $phone || $telegram || $email || $address || $facebook;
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

<section class="hero withshots">
    <div class="wrap">
        <div>
            <ul class="chips">
                @foreach (preg_split('/\s*·\s*/u', Site::text('site_badge'), -1, PREG_SPLIT_NO_EMPTY) as $chip)
                    <li class="{{ strtolower($chip) }}">{{ $chip }}</li>
                @endforeach
            </ul>
            @php
                // A leading "at a" stays in the plain text, so only the words that matter get the green label.
                preg_match('/^(at an? )?(.*)$/is', Site::text('site_highlight'), $words);
            @endphp
            <h1>{{ Site::text('site_title') }} {{ $words[1] }}<em>{{ $words[2] }}</em></h1>
            <p>{{ Site::text('site_intro') }}</p>
            <ul class="ticks"><li>Pay in BDT</li><li>Invoice for every top-up</li></ul>
        </div>
        <div class="proof">
            <span class="live">Recent ad account top-ups</span>
            <div class="shots">
                @foreach ([1 => '$300.00', 2 => '$550.00', 3 => '$590.00', 4 => '$480.00'] as $i => $amount)
                    <figure>
                        <img src="{{ asset("proof/full-$i.jpg") }}" alt="Meta success screen for {{ $amount }}" width="690" height="490" loading="lazy">
                        <figcaption><b>{{ $amount }}</b><span>Meta ad account</span></figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section id="services" class="wrap">
    <span class="over">Services</span>
    <h2>What we do</h2>
    <p class="lead">Ad account funding and international payments, at a very low rate.</p>
    <div class="cards">
        @foreach ([
            ['meta', 'M', 'Meta ad account funding', 'Add funds to your Facebook and Instagram ad accounts.'],
            ['tiktok', 'T', 'TikTok ad account funding', 'Top up your TikTok Ads Manager accounts for video campaigns.'],
            ['google', 'G', 'Google ad account funding', 'Funds for Search, YouTube and Display campaigns.'],
            ['ach', '$', 'USA ACH fund', 'US ACH bank transfer for accounts that need a United States bank payment.'],
        ] as [$dot, $letter, $title, $text])
            <article>
                <span class="dot {{ $dot }}">{{ $letter }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p>
            </article>
        @endforeach
    </div>
    <div class="intl">
        <span class="globe" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 100 18 9 9 0 000-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg></span>
        <div>
            <h3>International website payment</h3>
            <p>Stuck because a foreign website will not take your payment? Share the link with us and we pay it for you, quickly and safely.</p>
            <ul><li>Send us the website</li><li>Pay us in BDT</li><li>We complete the payment</li></ul>
        </div>
    </div>
</section>

@if ($about)
<section class="wrap about">
    <span class="over">About us</span>
    <h2>Who we are</h2>
    <p>{!! nl2br(e($about)) !!}</p>
</section>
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

<footer id="contact">
    <div class="wrap cols">
        <div>
            <b class="logo">@include('partials.logo')</b>
            <p>Ad account funding for Meta, TikTok and Google, and international website payments.</p>
        </div>
        @if ($contact)
        <div>
            <h4>Contact</h4>
            @if ($phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">@include('partials.contact-icon', ['name' => 'phone']){{ $phone }}</a>@endif
            @if ($telegram)<a href="https://t.me/{{ $telegram }}" target="_blank" rel="noopener">@include('partials.contact-icon', ['name' => 'send'])Telegram</a>@endif
            @if ($email)<a href="mailto:{{ $email }}">@include('partials.contact-icon', ['name' => 'mail']){{ $email }}</a>@endif
            @if ($facebook)<a href="{{ $facebook }}" target="_blank" rel="noopener">@include('partials.contact-icon', ['name' => 'like'])Facebook</a>@endif
            @if ($address)<span>@include('partials.contact-icon', ['name' => 'pin']){{ $address }}</span>@endif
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
@include('partials.visitor-chat')
</body>
</html>
