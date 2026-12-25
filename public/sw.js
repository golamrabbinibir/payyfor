// Only the offline notice is kept on the phone. Account pages and figures always come from the server.
const CACHE = 'payyfor-v1';

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE).then(cache => cache.add('/offline.html')).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys()
        .then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key))))
        .then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    if (event.request.mode !== 'navigate') return;
    event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
});

self.addEventListener('push', event => {
    let note = {};
    try { note = event.data.json(); } catch (e) {}
    event.waitUntil(self.registration.showNotification(note.title || 'PayyFor', {
        body: note.body || '', icon: '/icon-192.png', badge: '/icon-192.png', data: { url: note.url || '/home' },
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/home', self.location.origin);
    if (url.origin !== self.location.origin) return;
    event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then(open => {
        const same = open.find(page => page.url === url.href);
        return same ? same.focus() : clients.openWindow(url.href);
    }));
});
