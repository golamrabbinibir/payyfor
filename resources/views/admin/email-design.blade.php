@extends('layouts.app')
@section('title', 'Email design')
@section('section', 'Settings')
@section('content')
<div class="head">
    <div><h1>Email design</h1><p class="muted">Every email the site sends, with sample details. "Send to me" sends the sample to your own address only.</p></div>
    <div class="buttons"><a class="btn outline" href="{{ route('admin.settings') }}">‹ Settings</a></div>
</div>
<div class="mailgrid">
    @foreach ($mails as $key => $mail)
    <section class="card">
        <div class="mailhead">
            <div><b>{{ $loop->iteration }}. {{ $mail['name'] }}</b><small class="muted">Subject: {{ $mail['subject'] }}</small></div>
            <form method="post" action="{{ route('admin.settings.design.send', $key) }}">@csrf<button class="light">Send to me</button></form>
        </div>
        <iframe title="{{ $mail['name'] }}" srcdoc="{{ $mail['html'] }}" sandbox loading="lazy"></iframe>
    </section>
    @endforeach
</div>
@endsection
