{{-- Website live chat. Elements with data-chat open it. --}}
<button type="button" class="livebtn" data-chat><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>Live chat</button>
<div class="livebox" hidden data-url="{{ route('visitor.chat') }}">
    <div class="livehead"><div><b>PayyFor live chat</b><small>Write to us, we reply here</small></div><button type="button" class="liveclose" aria-label="Close">✕</button></div>
    <div class="livelog" aria-live="polite"><p class="livehello">Hello! How can we help you?</p></div>
    <form>
        <div class="livewho"><input name="name" maxlength="80" placeholder="Your name" autocomplete="name" required><input name="phone" maxlength="30" placeholder="Mobile (optional)" autocomplete="tel" inputmode="tel"></div>
        <div class="liveline"><input name="body" maxlength="2000" placeholder="Write a message" autocomplete="off" required><button>Send</button></div>
        <p class="liveerr" hidden>The message was not sent. Refresh the page and try again.</p>
    </form>
</div>
<script>
(() => {
    const box = document.querySelector('.livebox'), fab = document.querySelector('.livebtn'), log = box.querySelector('.livelog'), form = box.querySelector('form');
    const url = box.dataset.url, headers = { Accept: 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' };
    let last = 0, busy = false, timer = null;
    const started = yes => {
        const who = form.querySelector('.livewho');
        who.hidden = yes; who.querySelector('[name=name]').required = !yes;
    };
    const load = async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const r = await fetch(`${url}?after=${last}`, { headers });
            if (!r.ok) return;
            const data = await r.json();
            if (data.started) started(true);
            data.messages.forEach(m => {
                const item = document.createElement('div'), text = document.createElement('p'), time = document.createElement('small');
                item.className = m.mine ? 'bubble mine' : 'bubble';
                text.textContent = m.body; time.textContent = m.time;
                item.append(text, time); log.append(item);
                last = m.id;
            });
            if (data.messages.length) log.scrollTop = log.scrollHeight;
        } finally { busy = false; }
    };
    const open = () => { box.hidden = false; fab.hidden = true; load(); timer ??= setInterval(load, 4000); };
    document.querySelectorAll('[data-chat]').forEach(b => b.addEventListener('click', open));
    box.querySelector('.liveclose').addEventListener('click', () => { box.hidden = true; fab.hidden = false; clearInterval(timer); timer = null; });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button'), error = form.querySelector('.liveerr');
        if (!form.elements.body.value.trim()) return;
        button.disabled = true;
        const r = await fetch(url, { method: 'POST', headers, body: new FormData(form) }).catch(() => null);
        button.disabled = false;
        error.hidden = !!r?.ok;
        if (!r?.ok) return;
        form.elements.body.value = '';
        started(true);
        load();
    });
})();
</script>
