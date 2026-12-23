<link rel="manifest" href="{{ asset("app-$app.webmanifest") }}">
<link rel="apple-touch-icon" href="{{ asset("app-$app-180.png") }}">
<meta name="apple-mobile-web-app-title" content="{{ ['admin' => 'PF Admin', 'client' => 'PayyFor', 'supplier' => 'PF Supplier'][$app] }}">
<script>
// Chrome offers the install only once, early, so it is caught here and used by the button later.
window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); window.installPrompt = event; });
if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');
</script>
