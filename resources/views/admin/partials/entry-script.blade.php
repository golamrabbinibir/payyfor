<datalist id="accountList">@foreach ($accounts->keys() as $key)<option value="{{ $key }}"></option>@endforeach</datalist>
<datalist id="cardList">@foreach ($usedCards->keys() as $number)<option value="{{ $number }}"></option>@endforeach</datalist>
<script>
(() => {
    const accounts = @json($accounts), totals = @json($accountTotals), cards = @json($usedCards);
    const chip = (label, value) => {
        const box = document.createElement('div'), small = document.createElement('small'), b = document.createElement('b');
        small.textContent = label; b.textContent = value || '—'; box.append(small, b); return box;
    };

    document.querySelectorAll('form.fund').forEach(form => {
        const el = name => form.elements[name], one = s => form.querySelector(s);
        const showAccount = () => {
            const chips = one('.chips.account'), client = el('client_id').selectedOptions[0];
            const text = el('account').value.trim(), id = accounts[text]?.ad_account_id ?? text.slice(0, 40);
            chips.hidden = text === ''; one('.info.empty').hidden = text !== '';
            chips.replaceChildren(chip('Ad account', accounts[text]?.ad_account_name ?? text), chip('Client name', client?.dataset.name),
                chip('Total added to this account', totals[id] ?? '$0.00'));
        };
        const showCard = () => {
            const number = el('card_number').value.replace(/[\s-]/g, ''), used = cards[number], box = one('.cardinfo');
            box.hidden = number.length < 13;
            const type = number[0] === '4' ? 'Visa' : /^(5[1-5]|2[2-7])/.test(number) ? 'Mastercard' : /^3[47]/.test(number) ? 'Amex' : 'Card';
            box.replaceChildren(chip('Card type', type), chip('Last 4', number.slice(-4)),
                chip('Used before', used ? `${used.count} time(s) · ${used.dollars}` : 'New card'));
            if (used && !el('vendor_id').value) el('vendor_id').value = used.vendor;
        };
        const showCost = () => {
            const dollars = parseFloat(el('dollars').value), rate = parseFloat(el('usdt_rate').value), taka = parseFloat(el('usdt_bdt').value), box = one('.calc');
            const money = n => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const charged = el('has_fee').checked, percent = charged ? parseFloat(el('fee_percent').value) || 0 : 0;
            one('.feebox').hidden = !charged;
            el('fee_percent').required = charged;
            box.hidden = !(dollars > 0 && rate > 0);
            const funds = Math.round(dollars * rate * 100) / 100, fee = Math.round(dollars * percent) / 100;
            const feeUsdt = Math.round(fee * rate * 100) / 100;
            const usdt = Math.round((funds + feeUsdt) * 100) / 100;
            box.textContent = `Supplier bill: $${money(dollars)} × ${rate} = ${money(funds)} USDT`
                + (fee > 0 ? ` + ${percent}% fee $${money(fee)} × ${rate} = ${money(feeUsdt)} → total ${money(usdt)} USDT` : '')
                + (taka > 0 ? ` · your cost ৳${money(usdt * taka)}` : '');
        };

        el('account').addEventListener('input', () => {
            const found = accounts[el('account').value.trim()];
            if (found) el('client_id').value = found.client_id;
            showAccount();
        });
        el('client_id').addEventListener('change', showAccount);
        el('card_number').addEventListener('input', showCard);
        el('dollars').addEventListener('input', showCost);
        el('usdt_rate').addEventListener('input', showCost);
        el('usdt_bdt').addEventListener('input', showCost);
        el('has_fee').addEventListener('change', showCost);
        el('fee_percent').addEventListener('input', showCost);
        showAccount(); showCard(); showCost();
    });

    const vendorForm = document.getElementById('vendorForm');
    vendorForm.addEventListener('submit', async event => {
        const parent = document.querySelector('dialog[open] form.fund');
        if (!parent) return; // Opened from the page itself: submit normally.
        event.preventDefault();
        const error = vendorForm.querySelector('.formerror');
        const response = await fetch(vendorForm.action, { method: 'POST', body: new FormData(vendorForm), headers: { Accept: 'application/json' } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) { error.hidden = false; error.textContent = data.message || 'The supplier could not be saved.'; return; }
        document.querySelectorAll('select.vendor').forEach(select => select.add(new Option(data.name, data.id)));
        parent.elements.vendor_id.value = data.id;
        vendorForm.reset(); error.hidden = true;
        vendorForm.closest('dialog').close();
        alert(data.message);
    });
})();
</script>
