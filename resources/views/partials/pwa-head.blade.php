<link rel="manifest" href="{{ url("manifest/app-$pwa.webmanifest") }}">
<link rel="apple-touch-icon" href="{{ \App\Support\Brand::url('appicon') ?? asset("app-$pwa-180.png") }}">
<meta name="apple-mobile-web-app-title" content="{{ ['admin' => 'PF Admin', 'client' => 'PayyFor', 'supplier' => 'PF Supplier'][$pwa] }}">
<script>
// Chrome offers the install only once, early, so it is caught here and used by the button later.
window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); window.installPrompt = event; });
if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');
</script>
