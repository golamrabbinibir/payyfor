{{-- Round live chat button on the website. People with an account are taken to their own chat. --}}
@if ($account)
<a class="livebtn" href="{{ route('home') }}" aria-label="Live chat" title="Live chat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-12.3 7.4L3 21l2.1-5.7A8.4 8.4 0 1121 11.5z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/></svg></a>
@else
<button type="button" class="livebtn" data-chat aria-label="Live chat" title="Live chat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-12.3 7.4L3 21l2.1-5.7A8.4 8.4 0 1121 11.5z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/></svg></button>
<div class="livebox" hidden data-url="{{ route('visitor.chat') }}">
    <div class="livehead">
        <button type="button" class="liveclose" aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <span class="liveface" aria-hidden="true">P</span>
        <div><b>PayyFor Support</b><small>Live chat</small></div>
    </div>
    <div class="livelog" aria-live="polite">
        <p class="livepill">Chat started</p>
        <div class="livemsg"><span class="liveava" aria-hidden="true">P</span><div><small>PayyFor Support</small><p class="bubble">Welcome to PayyFor live chat! 👋 How can I help you today?</p></div></div>
        <div class="livequick">
            @foreach (['What is today\'s rate?', 'I want to add ad account funds', 'International website payment'] as $ask)
                <button type="button">{{ $ask }}</button>
            @endforeach
        </div>
    </div>
    <form>
        <div class="liveemojis" hidden>
            @foreach (['😊', '👍', '🙏', '❤️', '😂', '😍', '🤔', '😢', '🎉', '✅', '💵', '💳', '🌍', '📩', '⏳', '👋'] as $emoji)
                <button type="button">{{ $emoji }}</button>
            @endforeach
        </div>
        <div class="liveline">
            <button type="button" class="liveemoji" aria-label="Emoji"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 100 18 9 9 0 000-18zM8.5 14.5c1 1.2 2.1 1.8 3.5 1.8s2.5-.6 3.5-1.8M9 9.5h.01M15 9.5h.01"/></svg></button>
            <input name="body" maxlength="2000" placeholder="Write your message.." autocomplete="off" required>
            <button class="livesend" aria-label="Send"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l16-8-6 16-3-6z"/></svg></button>
        </div>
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
                const make = (tag, cls, value) => { const el = document.createElement(tag); el.className = cls; if (value) el.textContent = value; return el; };
                const item = make('div', m.mine ? 'livemsg mine' : 'livemsg'), body = make('div', '');
                const text = make('p', 'bubble');
                // Mobile numbers in our replies open WhatsApp when tapped.
                (m.mine ? [m.body] : m.body.split(/(01\d{9})/)).forEach((part, i) => {
                    if (i % 2 === 0) return text.append(part);
                    const link = make('a', '', part);
                    link.href = `https://wa.me/88${part}`; link.target = '_blank'; link.rel = 'noopener';
                    text.append(link);
                });
                body.append(make('small', '', m.mine ? m.time : `PayyFor Support · ${m.time}`), text);
                if (!m.mine) item.append(make('span', 'liveava', 'P'));
                item.append(body); log.append(item);
                last = m.id;
            });
            if (data.messages.length) quick.hidden = true;
            if (data.messages.length) log.scrollTop = log.scrollHeight;
        } finally { busy = false; }
    };
    const input = form.elements.body, emojis = form.querySelector('.liveemojis'), phone = matchMedia('(max-width:600px)');
    // Keep the input above the phone keyboard while the chat fills the screen.
    const fit = () => {
        const view = window.visualViewport, full = view && phone.matches && !box.hidden;
        box.style.height = full ? `${view.height}px` : '';
        box.style.top = full ? `${view.offsetTop}px` : '';
        log.scrollTop = log.scrollHeight;
    };
    window.visualViewport?.addEventListener('resize', fit);
    const open = () => {
        box.hidden = false; fab.hidden = true; document.documentElement.classList.add('chatting'); fit(); load();
        if (!phone.matches) input.focus();
        timer ??= setInterval(load, 4000);
    };
    document.querySelectorAll('[data-chat]').forEach(b => b.addEventListener('click', open));
    box.querySelector('.liveclose').addEventListener('click', () => { box.hidden = true; fab.hidden = false; document.documentElement.classList.remove('chatting'); clearInterval(timer); timer = null; });
    form.querySelector('.liveemoji').addEventListener('click', () => { emojis.hidden = !emojis.hidden; });
    emojis.querySelectorAll('button').forEach(b => b.addEventListener('click', () => { input.value += b.textContent; }));
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('.livesend'), error = form.querySelector('.liveerr');
        if (!form.elements.body.value.trim()) return;
        emojis.hidden = true;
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
