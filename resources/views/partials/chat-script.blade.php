<script>
(() => {
    const token = document.querySelector('meta[name=csrf-token]').content;
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' };
    const get = async url => { const r = await fetch(url, { headers }); return r.ok ? r.json() : null; };

    const panel = document.querySelector('.chatpanel'), fab = document.querySelector('.chatfab');
    document.querySelectorAll('.chatbox').forEach(box => {
        const log = box.querySelector('.chatlog'), form = box.querySelector('form'), url = box.dataset.url;
        let last = 0, busy = false;
        const visible = () => !panel || !panel.hidden;
        const load = async () => {
            if (busy || document.hidden) return;
            busy = true;
            try {
                const data = await get(`${url}?after=${last}${panel && visible() ? '&open=1' : ''}`);
                if (!data) return;
                if (!visible()) { // closed widget: only show how many are waiting
                    const badge = fab.querySelector('b');
                    badge.textContent = data.unread; badge.hidden = !data.unread;
                    return;
                }
                data.messages.forEach(m => {
                    log.querySelector('.chatempty')?.remove();
                    const item = document.createElement('div'), text = document.createElement('p'), time = document.createElement('small');
                    item.className = m.mine ? 'bubble mine' : 'bubble';
                    text.textContent = m.body; time.textContent = m.time;
                    item.append(text, time); log.append(item);
                    last = m.id;
                });
                if (data.messages.length) log.scrollTop = log.scrollHeight;
            } finally { busy = false; }
        };
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const input = form.elements.body, button = form.querySelector('button');
            if (!input.value.trim()) return;
            button.disabled = true;
            const response = await fetch(url, { method: 'POST', headers, body: new FormData(form) }).catch(() => null);
            button.disabled = false;
            if (!response || !response.ok) return alert('The message was not sent. Refresh the page and try again.');
            input.value = '';
            load();
        });
        if (fab) {
            fab.addEventListener('click', () => { panel.hidden = false; fab.hidden = true; fab.querySelector('b').hidden = true; load(); form.elements.body.focus(); });
            panel.querySelector('.chatclose').addEventListener('click', () => { panel.hidden = true; fab.hidden = false; });
        }
        load();
        let tick = 0;
        setInterval(() => { if (visible() || ++tick % 5 === 0) load(); }, 4000);
    });

    const badge = document.querySelector('.navbadge');
    if (badge) setInterval(async () => {
        if (document.hidden) return;
        const data = await get(badge.dataset.url);
        if (data) { badge.textContent = data.unread; badge.hidden = !data.unread; }
    }, 10000);
})();
</script>
