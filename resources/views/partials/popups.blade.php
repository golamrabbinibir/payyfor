<script>
(() => {
    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-open]');
        if (opener) return document.getElementById(opener.dataset.open).showModal();
        const closer = event.target.closest('[data-close]');
        if (closer) {
            const dialog = closer.closest('dialog');
            dialog.close();
            if (dialog.dataset.back) location.href = dialog.dataset.back;
            return;
        }
        const row = event.target.closest('[data-href]');
        if (row && !event.target.closest('a, button, input')) location.href = row.dataset.href;
    });
    // Open menus close when the click is somewhere else.
    document.addEventListener('click', event => {
        document.querySelectorAll('details.drop[open]').forEach(menu => { if (!menu.contains(event.target)) menu.open = false; });
    });
    // A Show button on every password box.
    document.querySelectorAll('input[type=password]').forEach(input => {
        const wrap = document.createElement('span');
        wrap.className = 'peek';
        input.before(wrap);
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Show';
        button.addEventListener('click', event => {
            event.preventDefault();
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            button.textContent = hidden ? 'Hide' : 'Show';
        });
        wrap.append(input, button);
    });
    // Top bar notices take turns.
    const topbar = document.querySelector('.topbar');
    if (topbar) {
        const messages = JSON.parse(topbar.dataset.messages);
        let at = 0;
        if (messages.length > 1) setInterval(() => { at = (at + 1) % messages.length; topbar.textContent = messages[at]; }, 5000);
    }
    document.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('tr[data-href]')) location.href = event.target.dataset.href;
    });
    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('cancel', () => { if (dialog.dataset.back) location.href = dialog.dataset.back; });
        if (dialog.hasAttribute('data-show')) dialog.showModal();
    });
})();
</script>
