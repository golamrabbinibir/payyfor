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
    document.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('tr[data-href]')) location.href = event.target.dataset.href;
    });
    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('cancel', () => { if (dialog.dataset.back) location.href = dialog.dataset.back; });
        if (dialog.hasAttribute('data-show')) dialog.showModal();
    });
})();
</script>
