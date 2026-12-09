/*
 * "My farm": the farm on a full map, with a panel of its palms. Tapping a
 * palm on the map or in the list opens its card above the list; every
 * action in the card is sent with fetch and the card reloads in place.
 * The URL hash (#palm-12) follows the open card, so the browser's back
 * button closes it instead of leaving the page.
 */
export function initFarmMap(root) {
    const mapEl = root.querySelector('[data-map]');
    const api = mapEl.palmMap;
    const t = JSON.parse(root.dataset.text);
    const colors = JSON.parse(root.dataset.colors);
    const panel = root.querySelector('[data-farm-panel]');
    const scroller = root.querySelector('[data-panel-scroll]');
    const card = root.querySelector('[data-card]');
    const slot = card.querySelector('[data-card-slot]');
    const flash = card.querySelector('[data-card-flash]');
    const hint = root.querySelector('[data-card-hint]');
    const search = root.querySelector('[data-search-input]');
    const statusFilter = root.querySelector('[data-bar-menu] [data-bar-value]');
    const statusMenu = statusFilter.closest('[data-bar-menu]');
    const count = root.querySelector('[data-palm-count]');
    const empty = root.querySelector('[data-list-empty]');
    const rows = [...root.querySelectorAll('[data-palm-row]')];
    const byId = new Map(rows.map((row) => [Number(row.dataset.id), row]));
    const byNumber = new Map(rows.map((row) => [row.dataset.n, row]));
    let current = null;

    const say = (text, ok = true) => {
        flash.hidden = !text;
        flash.textContent = text || '';
        flash.className = `mb-3 rounded-xl px-3 py-2 text-sm font-medium ${ok ? 'bg-adopted-soft text-adopted' : 'bg-harvest-soft text-harvest'}`;
    };

    // The list row follows the palm: status dot and adopter.
    const paintRow = (row, status, adopter) => {
        row.dataset.s = status;
        row.querySelector('[data-row-dot]').style.background = colors[status];
        if (adopter !== undefined) {
            row.querySelector('[data-row-adopter]').textContent = adopter || '—';
            row.dataset.q = `${row.dataset.base} ${adopter}`.toLowerCase();
        }
    };

    const load = async () => {
        const row = byId.get(current);
        // Keep the same sections open after a reload.
        const open = [...slot.querySelectorAll('details')].map((d) => d.open);
        const response = await fetch(row.dataset.url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok) {
            say(t.error, false);
            return;
        }
        slot.innerHTML = await response.text();
        if (open.length) {
            slot.querySelectorAll('details').forEach((d, i) => {
                if (open[i] !== undefined) d.open = open[i];
            });
        }
        const body = slot.querySelector('[data-palm-card-body]');
        paintRow(row, body.dataset.palmStatus, body.dataset.adopter);
        api?.setStatus(current, body.dataset.palmStatus);
        apply();
    };

    // One history entry for the open card: swapping palms replaces it, so
    // Back (the button or the browser's) always returns to the list.
    const open = async (id, push = true) => {
        const row = byId.get(Number(id));
        if (!row) return;
        const swapping = current !== null && history.state?.palm;
        current = Number(id);
        rows.forEach((r) => r.setAttribute('aria-current', String(r === row)));
        card.hidden = false;
        hint.hidden = true;
        panel.dataset.open = 'true';
        say('');
        slot.innerHTML = `<p class="py-6 text-center text-sm text-muted">${t.loading}</p>`;
        scroller.scrollTop = 0;
        if (push) history[swapping ? 'replaceState' : 'pushState']({ palm: row.dataset.n }, '', `#palm-${row.dataset.n}`);
        api?.select(current);
        await load();
    };

    const close = () => {
        current = null;
        rows.forEach((r) => r.setAttribute('aria-current', 'false'));
        card.hidden = true;
        hint.hidden = false;
        panel.dataset.open = 'false';
        slot.innerHTML = '';
        api?.clear();
    };

    const fromHash = () => {
        const n = (location.hash.match(/^#palm-(\d+)$/) || [])[1];
        const row = n && byNumber.get(n);
        row ? open(row.dataset.id, false) : close();
    };

    card.querySelector('[data-card-back]').addEventListener('click', () => {
        if (history.state?.palm) {
            history.back();
        } else {
            history.replaceState(null, '', location.pathname + location.search);
            close();
        }
    });
    // Phones: the handle on the sheet makes it smaller or bigger, to see more of the map.
    root.querySelector('[data-sheet-toggle]').addEventListener('click', () => {
        panel.dataset.open = panel.dataset.open === 'true' ? 'false' : 'true';
    });
    window.addEventListener('popstate', fromHash);
    mapEl.addEventListener('palm-select', (e) => {
        if (e.detail !== current) open(e.detail);
    });
    rows.forEach((row) => row.addEventListener('click', () => open(row.dataset.id)));

    // Search and status filter, on the list and the map.
    function apply() {
        const q = search.value.trim().toLowerCase();
        const status = statusFilter.value;
        const ids = new Set();
        rows.forEach((row) => {
            const show = (!status || row.dataset.s === status) && (!q || row.dataset.q.includes(q));
            row.hidden = !show;
            if (show) ids.add(Number(row.dataset.id));
        });
        // The status filter counts follow changes made in the cards.
        statusMenu.querySelectorAll('[role="option"]').forEach((option) => {
            const n = option.dataset.value ? rows.filter((r) => r.dataset.s === option.dataset.value).length : rows.length;
            option.querySelector('[data-bar-count]').textContent = n;
            if (option.getAttribute('aria-selected') === 'true') {
                statusMenu.querySelector('[data-bar-label]').textContent = `${option.dataset.label} · ${n}`;
            }
        });
        count.textContent = t.shown.replace(':shown', ids.size).replace(':total', rows.length);
        empty.hidden = ids.size > 0;
        api?.filter(q || status ? ids : null);
    }
    search.addEventListener('input', apply);
    statusFilter.addEventListener('change', apply);

    // Card actions. initConfirm (a capture listener) has already asked when a form needs it.
    slot.addEventListener('change', (e) => {
        const form = e.target.closest('form[data-autosend]');
        if (form) form.requestSubmit();
    });
    slot.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-card-form]');
        if (!form || e.defaultPrevented) return;
        e.preventDefault();
        form.querySelectorAll('[data-field-error]').forEach((p) => p.remove());
        const buttons = [...form.querySelectorAll('button')];
        buttons.forEach((b) => (b.disabled = true));
        let response;
        try {
            response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
        } catch {
            response = null;
        }
        buttons.forEach((b) => (b.disabled = false));
        if (response?.status === 422) {
            const { errors = {}, message } = await response.json();
            Object.entries(errors).forEach(([name, messages]) => {
                const input = form.elements[name];
                const field = input?.closest?.('div') ?? input;
                if (!field) return;
                const p = document.createElement('p');
                p.dataset.fieldError = '';
                p.className = 'mt-1 text-sm text-red-700';
                p.textContent = messages[0];
                field.append(p);
            });
            say(Object.values(errors)[0]?.[0] || message || t.error, false);
            return;
        }
        if (!response?.ok) {
            say(t.error, false);
            return;
        }
        const json = await response.json();
        if (json.palm) {
            api?.setStatus(json.palm.id, json.palm.s);
        }
        await load();
        say(typeof json.message === 'string' ? json.message : '');
    });

    // "Give this palm to someone": find an adopter account, or write a new person.
    let personTimer;
    const escapeHtml = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const pick = (picker, person) => {
        const form = picker.closest('form');
        form.querySelector('[data-person-id]').value = person ? person.id : '';
        picker.querySelector('[data-person-chosen]').hidden = !person;
        picker.querySelector('[data-person-name]').textContent = person ? `${person.name} · ${person.email || person.phone || ''}` : '';
        picker.querySelector('[data-person-search]').closest('div').hidden = Boolean(person);
        picker.querySelector('[data-person-results]').innerHTML = '';
        // A chosen account fills the name and contact; the new-person fields are not sent.
        const fresh = form.querySelector('[data-new-person]');
        fresh.disabled = Boolean(person);
        fresh.hidden = Boolean(person);
        if (!person) picker.querySelector('[data-person-search]').focus();
    };
    slot.addEventListener('input', (e) => {
        const input = e.target.closest('[data-person-search]');
        if (!input) return;
        const picker = input.closest('[data-person-picker]');
        const results = picker.querySelector('[data-person-results]');
        clearTimeout(personTimer);
        personTimer = setTimeout(async () => {
            const q = input.value.trim();
            if (q.length < 2) {
                results.innerHTML = '';
                return;
            }
            const url = new URL(picker.dataset.url, location.origin);
            url.searchParams.set('q', q);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const people = response.ok ? (await response.json()).people : [];
            if (q !== input.value.trim()) return;
            results.innerHTML = people.length
                ? people.map((p, i) => `<li><button type="button" data-person-result="${i}" class="w-full rounded-lg bg-white px-3 py-2 text-start text-sm ring-1 ring-line hover:ring-adopted">
                    <span class="font-semibold">${escapeHtml(p.name)}</span> <span class="text-xs text-muted" dir="ltr">${escapeHtml(p.email || p.phone || '')}</span></button></li>`).join('')
                : `<li class="px-1 text-xs text-muted">${escapeHtml(picker.dataset.none)}</li>`;
            results.people = people;
        }, 250);
    });
    slot.addEventListener('click', (e) => {
        const result = e.target.closest('[data-person-result]');
        if (result) {
            const picker = result.closest('[data-person-picker]');
            pick(picker, picker.querySelector('[data-person-results]').people[Number(result.dataset.personResult)]);
        } else if (e.target.closest('[data-person-clear]')) {
            pick(e.target.closest('[data-person-picker]'), null);
        }
    });
    slot.addEventListener('change', (e) => {
        const plan = e.target.closest('[data-plan-select]');
        if (plan) plan.form.querySelector('[data-plan-amount]').value = plan.selectedOptions[0].dataset.price;
    });

    // Print one palm's QR code.
    slot.addEventListener('click', (e) => {
        const button = e.target.closest('[data-qr-print]');
        if (!button) return;
        const img = slot.querySelector('[data-qr-image]');
        const win = window.open('', '_blank', 'width=480,height=600');
        if (!win) return;
        const doc = win.document;
        doc.title = button.dataset.qrTitle;
        doc.body.style.cssText = 'font-family:sans-serif;text-align:center;padding:24px';
        const picture = doc.createElement('img');
        picture.src = img.src;
        picture.style.width = '300px';
        const caption = doc.createElement('p');
        caption.textContent = button.dataset.qrTitle;
        caption.style.fontSize = '20px';
        doc.body.append(picture, caption);
        picture.onload = () => win.print();
    });

    apply();
    fromHash();
}
