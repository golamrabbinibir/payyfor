{{-- A long list marked data-short starts with 3 rows; "All" opens the rest. A data-full row is never folded away. --}}
<script>
(() => {
    const lists = [...document.querySelectorAll('[data-short]')].map(box => {
        const items = () => [...box.querySelectorAll(box.classList.contains('table') ? 'tbody > tr' : ':scope > .billrow, :scope > .tx, :scope > .payline, :scope > .made')];
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'light morebtn';
        box.after(button);
        const pager = button.nextElementSibling?.classList.contains('pages') ? button.nextElementSibling : null;
        let open = false;
        const draw = () => {
            let seen = 0, over = 0, total = 0;
            items().forEach(item => {
                let hide = false;
                // A search hides rows itself; only what it leaves counts. A ticked row always stays in sight.
                if (!item.hidden) {
                    total++;
                    if (++seen > 3 && !('full' in item.dataset) && !item.querySelector('input[type=checkbox]:checked')) { over++; hide = !open; }
                }
                item.classList.toggle('short-hide', hide);
            });
            button.hidden = !over;
            button.textContent = open ? 'Show less' : `All (${total})`;
            if (pager) pager.hidden = !open && over > 0;
        };
        button.addEventListener('click', () => { open = !open; draw(); });
        box.addEventListener('change', draw);
        draw();
        return draw;
    });
    const all = () => lists.forEach(draw => draw());
    document.addEventListener('bills-filtered', all);
    document.addEventListener('DOMContentLoaded', all);
})();
</script>
