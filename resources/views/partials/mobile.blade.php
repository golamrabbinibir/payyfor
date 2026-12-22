<script>
(() => {
    // Column names for the stacked rows on phones.
    document.querySelectorAll('.table table').forEach(table => {
        const names = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell, i) => {
            if (cell.colSpan > 1 || cell.classList.contains('who')) return;
            if (names[i]) cell.dataset.label = names[i];
            const wrap = document.createElement('div');
            wrap.className = 'cell';
            wrap.append(...cell.childNodes);
            cell.append(wrap);
        }));
    });
    const menu = document.querySelector('.menu');
    if (!menu) return;
    const toggle = open => { document.body.classList.toggle('nav-open', open); menu.setAttribute('aria-expanded', open); };
    menu.addEventListener('click', () => toggle(true));
    document.querySelector('.shade').addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', event => { if (event.key === 'Escape') toggle(false); });
})();
</script>
