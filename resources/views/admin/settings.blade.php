@extends('layouts.app')
@section('title', 'Settings')
@section('section', 'Account')
@section('content')
<div class="head"><div><h1>Settings</h1><p class="muted">Email server, top bar messages, app, logos and icons.</p></div><div class="buttons"><a class="btn outline" href="{{ route('admin.website') }}#clients">Website clients &amp; logos</a> <a class="btn outline" href="{{ route('profile.edit') }}">Back to profile</a></div></div>
@php $saved = fn (string $key, string $default = '') => old($key, \App\Support\Setting::get($key, $default)); @endphp
<section class="card block" id="email">
    <h2 class="first">Email sender</h2>
    <p><a class="btn outline" href="{{ route('admin.settings.design') }}">Email design: see all emails</a></p>
    <p class="muted">Login details and notices are sent from this address. Use the SMTP details of your mailbox (cPanel &rarr; Email Accounts &rarr; Connect Devices).</p>
    <form method="post" action="{{ route('admin.settings.mail') }}" class="stack">
        @csrf
        <div class="pair">
            <label>From name<input name="mail_from_name" maxlength="100" value="{{ $saved('mail_from_name', config('app.name')) }}" required></label>
            <label>From email address<input type="email" name="mail_from_address" value="{{ $saved('mail_from_address') }}" required></label>
        </div>
        <label>Support / reply-to email (optional)<input type="email" name="mail_reply_to" value="{{ $saved('mail_reply_to') }}"></label>
        <div class="trip">
            <label>SMTP host<input name="mail_host" value="{{ $saved('mail_host') }}" required></label>
            <label>Port<input type="number" name="mail_port" value="{{ $saved('mail_port', '587') }}" required></label>
            <label>Security<select name="mail_security">
                <option value="tls" @selected($saved('mail_security', 'tls') === 'tls')>TLS (587)</option>
                <option value="ssl" @selected($saved('mail_security') === 'ssl')>SSL (465)</option>
            </select></label>
        </div>
        <div class="pair">
            <label>SMTP username<input name="mail_username" value="{{ $saved('mail_username') }}" autocomplete="off" required></label>
            <label>SMTP password<input type="password" name="mail_password" autocomplete="new-password" placeholder="{{ \App\Support\Setting::get('mail_password') ? '•••••••• (saved — leave empty to keep)' : '' }}"></label>
        </div>
        <button>Save email settings</button>
    </form>
    <form method="post" action="{{ route('admin.settings.mail.test') }}">@csrf<button class="outline">Send test email to me</button></form>
    <p class="muted">Save first, then send the test. The password is stored encrypted and is never shown again.</p>
</section>
<section class="card block">
    <h2 class="first">Top bar messages</h2>
    <p class="muted">Short notices customers see at the top of every page, one after another. Up to 5, 90 characters each.</p>
    <form method="post" action="{{ route('admin.settings.messages') }}" class="stack">
        @csrf
        @php $tops = \App\Support\Setting::topMessages(); @endphp
        @for ($i = 0; $i < 5; $i++)
            <input name="messages[]" maxlength="90" value="{{ $tops[$i] ?? '' }}" placeholder="Message {{ $i + 1 }}" aria-label="Message {{ $i + 1 }}">
        @endfor
        <button>Save messages</button>
    </form>
</section>
<section class="card block">
    <h2 class="first">Install the team app</h2>
    <p class="muted">PayyFor Admin installs as its own app on a laptop or phone, separate from the customer app.</p>
    <a class="btn" href="{{ url('admin/app') }}">Install PayyFor Admin</a>
</section>
<div class="brandgrid">
    @foreach ($kinds as $kind => [$label, $about])
        @php $current = \App\Support\Brand::url($kind); @endphp
        <section class="card">
            <h2 class="first">{{ $label }}</h2>
            <p class="muted">{{ $about }}</p>
            <div class="brandbox">@if ($current)<img src="{{ $current }}" alt="{{ $label }}">@else<span class="muted">Standard one in use</span>@endif</div>
            <form method="post" action="{{ route('admin.settings.store', $kind) }}" enctype="multipart/form-data">
                @csrf
                <input type="file" name="picture" accept="{{ $kind === 'appicon' ? 'image/png' : 'image/png,image/jpeg,image/webp' }}" required>
                <button>Upload</button>
            </form>
            @if (\App\Support\Brand::file($kind))
                <form method="post" action="{{ route('admin.settings.destroy', $kind) }}">@csrf @method('delete')<button class="linkbtn">Remove</button></form>
            @endif
        </section>
    @endforeach
</div>
@endsection
