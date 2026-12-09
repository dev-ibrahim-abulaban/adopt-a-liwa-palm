/* Dashboard: status selects that save on change, and the live chat. */

export function initAutoSubmit(root = document) {
    root.querySelectorAll('select[data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => select.form.requestSubmit());
    });
}

export function initChat(el) {
    const list = el.querySelector('[data-chat-list]');
    const form = el.querySelector('[data-chat-form]');
    const input = form.querySelector('textarea, input[name="body"]');
    const empty = el.querySelector('[data-chat-empty]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let lastId = Number(el.dataset.lastId || 0);
    let busy = false;

    const scrollDown = () => (list.scrollTop = list.scrollHeight);
    const append = (message) => {
        if (message.id <= lastId) {
            return;
        }
        lastId = message.id;
        list.insertAdjacentHTML('beforeend', message.html);
        if (empty) {
            empty.hidden = true;
        }
        scrollDown();
    };

    const poll = async () => {
        if (busy || document.hidden) {
            return;
        }
        busy = true;
        try {
            const response = await fetch(`${el.dataset.url}?after=${lastId}`, { headers: { Accept: 'application/json' } });
            if (response.ok) {
                (await response.json()).messages.forEach(append);
            }
        } finally {
            busy = false;
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = input.value.trim();
        if (!body) {
            return;
        }
        input.value = '';
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ body }),
        });
        if (response.ok) {
            append((await response.json()).message);
        } else {
            input.value = body;
        }
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    scrollDown();
    setInterval(poll, 4000);
}

/* Highlights the sidebar link of the section in view. */
export function initNav() {
    const links = [...document.querySelectorAll('[data-nav-link]')];
    const sections = links.map((a) => document.getElementById(a.hash.slice(1))).filter(Boolean);
    if (!sections.length) {
        return;
    }
    const mark = (id) => links.forEach((a) => a.setAttribute("aria-current", String(a.hash === `#${id}`)));
    const observer = new IntersectionObserver((entries) => {
        const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
        if (visible.length) {
            mark(visible[0].target.id);
        }
    }, { rootMargin: '-80px 0px -55% 0px' });
    sections.forEach((s) => observer.observe(s));
}

/* Asks before a form with data-confirm (delete, cancel) is sent. */
export function initConfirm() {
    document.addEventListener('submit', (e) => {
        const message = e.target instanceof HTMLFormElement ? e.target.dataset.confirm : null;
        if (message && !window.confirm(message)) {
            e.preventDefault();
        }
    }, true);
}
