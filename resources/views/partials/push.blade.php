{{-- Asks a customer or supplier once to allow phone notifications, and keeps the phone's address up to date. --}}
@php $pushKey = strtr(\App\Support\WebPush::b64(\App\Support\Push::keys()[1]), '-_', '+/') . '='; @endphp
<div class="pushbar" hidden>
    <div><b>Turn on notifications</b><small>Get new top-ups and bills on this phone, even when the app is closed.</small></div>
    <button type="button" class="accent">Allow</button>
</div>
<script>
(() => {
    const bar = document.querySelector('.pushbar');
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent), installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification) {
        // An iPhone only offers notifications to the installed app.
        if (ios && !installed) {
            bar.querySelector('small').textContent = 'On iPhone, first add this app to the Home Screen, then open it from there.';
            bar.querySelector('button').hidden = true;
            bar.hidden = false;
        }
        return;
    }
    const key = Uint8Array.from(atob(@json($pushKey)), c => c.charCodeAt(0));
    const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) });
    const subscribe = async () => {
        const registration = await navigator.serviceWorker.ready;
        const current = await registration.pushManager.getSubscription() || await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
        const response = await post(@json(route('push.subscribe')), current.toJSON());
        if (!response.ok) throw new Error('not saved');
    };
    if (Notification.permission === 'granted') { subscribe().catch(() => { bar.hidden = false; }); return; }
    if (Notification.permission === 'denied') return;
    bar.hidden = false;
    bar.querySelector('button').addEventListener('click', async () => {
        try {
            if (await Notification.requestPermission() !== 'granted') { bar.hidden = true; return; }
            await subscribe();
            await post(@json(route('push.test')), {});
            bar.hidden = true;
        } catch (e) {
            bar.querySelector('small').textContent = 'Could not turn notifications on. Please try again.';
        }
    });
})();
</script>
