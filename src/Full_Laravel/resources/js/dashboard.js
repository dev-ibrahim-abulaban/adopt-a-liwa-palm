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

/*
 * Filter menus at the end of the search bar (<x-dash.filter>), like the home
 * map's status menu: choosing sets the hidden input and sends the search, or,
 * on a live search, fires "change" on that input.
 */
export function initBarMenus(root = document) {
    const menus = [...root.querySelectorAll('[data-bar-menu]')];
    const close = (menu) => {
        menu.querySelector('[data-bar-list]').hidden = true;
        menu.querySelector('[data-bar-toggle]').setAttribute('aria-expanded', 'false');
    };
    menus.forEach((menu) => {
        const toggle = menu.querySelector('[data-bar-toggle]');
        const list = menu.querySelector('[data-bar-list]');
        const input = menu.querySelector('[data-bar-value]');
        const options = () => [...list.querySelectorAll('[role="option"]')];
        const open = () => {
            menus.filter((m) => m !== menu).forEach(close);
            list.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            (options().find((o) => o.getAttribute('aria-selected') === 'true') || options()[0]).focus();
        };
        const choose = (option) => {
            input.value = option.dataset.value;
            options().forEach((o) => o.setAttribute('aria-selected', String(o === option)));
            const dot = toggle.querySelector('[data-bar-dot]');
            if (dot) dot.style.background = option.dataset.color;
            const count = option.querySelector('[data-bar-count]');
            toggle.querySelector('[data-bar-label]').textContent = option.dataset.label + (count ? ` · ${count.textContent}` : '');
            close(menu);
            toggle.focus();
            input.dispatchEvent(new Event('change', { bubbles: true }));
            if (menu.hasAttribute('data-submit')) input.form?.requestSubmit();
        };
        toggle.addEventListener('click', () => (list.hidden ? open() : close(menu)));
        list.addEventListener('click', (e) => {
            const option = e.target.closest('[role="option"]');
            if (option) choose(option);
        });
        list.addEventListener('keydown', (e) => {
            const all = options();
            const i = all.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                all[Math.min(all.length - 1, i + 1)].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                all[Math.max(0, i - 1)].focus();
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (i >= 0) choose(all[i]);
            } else if (e.key === 'Escape') {
                close(menu);
                toggle.focus();
            }
        });
    });
    document.addEventListener('click', (e) => {
        menus.forEach((menu) => {
            if (!menu.contains(e.target)) close(menu);
        });
    });
}
