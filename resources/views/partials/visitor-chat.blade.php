{{-- Round live chat button on the website. People with an account are taken to their own chat. --}}
@if ($account)
<a class="livebtn" href="{{ route('home') }}" aria-label="Live chat" title="Live chat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-12.3 7.4L3 21l2.1-5.7A8.4 8.4 0 1121 11.5z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/></svg></a>
@else
<button type="button" class="livebtn" data-chat aria-label="Live chat" title="Live chat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-12.3 7.4L3 21l2.1-5.7A8.4 8.4 0 1121 11.5z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/></svg></button>
<div class="livebox" hidden data-url="{{ route('visitor.chat') }}">
    <div class="livehead">
        <span class="liveface" aria-hidden="true">P</span>
        <div><b>PayyFor Support</b><small>Live chat</small></div>
        <button type="button" class="liveclose" aria-label="Close">✕</button>
    </div>
    <div class="livelog" aria-live="polite"><p class="livehello">Hello 👋 How can we help you today?</p></div>
    <div class="livequick">
        @foreach (['What is today\'s rate?', 'I want to add ad account funds', 'International website payment'] as $ask)
            <button type="button">{{ $ask }}</button>
        @endforeach
    </div>
    <form>
        <div class="liveline"><input name="body" maxlength="2000" placeholder="Type your message…" autocomplete="off" required><button aria-label="Send"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l16-8-6 16-3-6z"/></svg></button></div>
        <p class="liveerr" hidden>The message was not sent. Refresh the page and try again.</p>
    </form>
</div>
<script>
(() => {
    const box = document.querySelector('.livebox'), fab = document.querySelector('.livebtn'), log = box.querySelector('.livelog'), form = box.querySelector('form');
    const url = box.dataset.url, headers = { Accept: 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' };
    const quick = box.querySelector('.livequick');
    quick.querySelectorAll('button').forEach(b => b.addEventListener('click', () => { form.elements.body.value = b.textContent; form.requestSubmit(); }));
    let last = 0, busy = false, timer = null;
    const load = async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const r = await fetch(`${url}?after=${last}`, { headers });
            if (!r.ok) return;
            const data = await r.json();
            data.messages.forEach(m => {
                const item = document.createElement('div'), text = document.createElement('p'), time = document.createElement('small');
                item.className = m.mine ? 'bubble mine' : 'bubble';
                text.textContent = m.body; time.textContent = m.time;
                item.append(text, time); log.append(item);
                last = m.id;
            });
            if (data.messages.length) quick.hidden = true;
            if (data.messages.length) log.scrollTop = log.scrollHeight;
        } finally { busy = false; }
    };
    const open = () => { box.hidden = false; fab.hidden = true; load(); form.elements.body.focus(); timer ??= setInterval(load, 4000); };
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
        load();
    });
})();
</script>
@endif
