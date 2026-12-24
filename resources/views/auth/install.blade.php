@extends('auth.layout')
@section('title', 'Install app')
@section('badge', $badge)
@section('content')
<div class="appicon"><img src="{{ \App\Support\Brand::url('appicon') ?? asset("app-$pwa-192.png") }}" alt="" width="84" height="84"></div>
<h1>{{ $name }}</h1>
<p class="intro">Put the app on your home screen and open it like any other app.</p>
<button type="button" class="go" id="install">Install app</button>
<p class="msg ok" id="done" hidden>Installed. Open it from your home screen.</p>
<div id="steps">
    <h3>Android (Chrome)</h3>
    <ol><li>Tap the <b>⋮</b> menu at the top right.</li><li>Tap <b>Add to Home screen</b> or <b>Install app</b>.</li><li>Tap <b>Install</b>.</li></ol>
    <h3>iPhone (Safari)</h3>
    <ol><li>Tap the <b>Share</b> button.</li><li>Tap <b>Add to Home Screen</b>, then <b>Add</b>.</li></ol>
</div>
<a class="link" href="{{ url($start) }}">Open {{ $name }} in the browser</a>
<script>
document.getElementById('install').addEventListener('click', async () => {
    if (!window.installPrompt) { document.getElementById('steps').classList.add('flash'); return; }
    window.installPrompt.prompt();
    await window.installPrompt.userChoice;
    window.installPrompt = null;
});
window.addEventListener('appinstalled', () => { document.getElementById('done').hidden = false; });
</script>
@endsection
