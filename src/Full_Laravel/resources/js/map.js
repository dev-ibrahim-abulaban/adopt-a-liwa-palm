import L from 'leaflet';

/*
 * The Liwa map. Reads its data from the element's data-map attribute:
 * palms (coloured by status), farms (labels and zoomed-out pins) and
 * labels in the page language. data-mode is "home" (tap a palm to open the
 * side card), "farm" (the owner's "My farm" page: tapping a palm sends a
 * palm-select event, and el.palmMap selects, recolours and filters palms) or
 * "mini" (dashboards: tap opens a small popup).
 */

const PALM_ZOOM = 15;
const MINI_PALM_ZOOM = 14;
// Home map: farm pins when zoomed out, palms (loaded as you move) from zoom 16.
const LAZY_PALM_ZOOM = 16;

const MAX_ZOOM = 21;

export const tiles = (imagery = {}) => ({
    satellite: L.tileLayer(imagery.url || 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: MAX_ZOOM,
        maxNativeZoom: imagery.maxNative || 19,
        attribution: imagery.attribution || 'Imagery &copy; Esri',
    }),
    streets: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: MAX_ZOOM,
        maxNativeZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }),
});

// Ground metres per screen pixel, to draw a palm the size of its crown.
const metresPerPixel = (lat, zoom) => (156543.03392 * Math.cos((lat * Math.PI) / 180)) / 2 ** zoom;

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function farmPin(farm, statuses, t) {
    const total = Object.values(farm.counts).reduce((a, b) => a + b, 0);
    // A ring split by status, like a small pie, with the palm count inside.
    let offset = 0;
    const segments = Object.entries(farm.counts)
        .filter(([, n]) => n > 0)
        .map(([status, n]) => {
            const length = (n / total) * 100;
            const seg = `<circle r="15.9" cx="20" cy="20" fill="none" stroke="${statuses[status].color}" stroke-width="5"
                stroke-dasharray="${length} ${100 - length}" stroke-dashoffset="${25 - offset}"/>`;
            offset += length;
            return seg;
        })
        .join('');

    return L.divIcon({
        className: 'farm-pin',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        html: `<svg viewBox="0 0 40 40" width="40" height="40" aria-hidden="true">
            <circle r="18" cx="20" cy="20" fill="#fff"/>${segments}
            <text x="20" y="24.5" text-anchor="middle" font-size="12" font-weight="700" fill="#1F2A1E">${total}</text></svg>`,
    });
}

export function initMap(el) {
    const data = JSON.parse(el.dataset.map);
    const mode = el.dataset.mode || 'home';
    const { farms, statuses, text: t } = data;
    // The home map gets no palms in the page: it loads the ones in view from palmsUrl.
    const lazy = Boolean(data.palmsUrl);
    const rtl = document.documentElement.dir === 'rtl';

    const layers = tiles(data.imagery);
    const map = L.map(el, {
        layers: [layers.satellite],
        maxZoom: MAX_ZOOM,
        zoomControl: false,
        scrollWheelZoom: mode === 'home' || mode === 'farm',
        attributionControl: true,
    });
    // The map box can change size with the page layout: keep the tiles filling it.
    new ResizeObserver(() => map.invalidateSize()).observe(el);
    // On "My farm" the palm panel covers the bottom on phones, so the controls go to the top.
    const corner = `${mode === 'farm' ? 'top' : 'bottom'}${rtl ? 'left' : 'right'}`;
    L.control.zoom({ position: corner }).addTo(map);
    L.control.layers({ Satellite: layers.satellite, Map: layers.streets }, null, { position: corner }).addTo(map);

    const farmsById = Object.fromEntries(farms.map((f) => [f.id, f]));
    const total = (farm) => Object.values(farm.counts).reduce((a, b) => a + b, 0);
    const palmLayer = L.layerGroup();
    const pinLayer = L.layerGroup();
    const outlineLayer = L.layerGroup();
    const labelLayer = L.layerGroup();
    const markers = [];
    const markersById = new Map();

    // Pins for farms with an owner; plots found by satellite show as outlines with their number.
    farms.filter((f) => !f.plot || f.open).forEach((farm) => {
        L.marker([farm.lat, farm.lng], { icon: farmPin(farm, statuses, t), title: farm.name, keyboard: true })
            .on('click', () => map.flyTo([farm.lat, farm.lng], 17, { duration: 0.8 }))
            .bindTooltip(`${escapeHtml(farm.name)} · ${total(farm)} ${escapeHtml(t.palms)}`, { direction: 'top', offset: [0, -18] })
            .addTo(pinLayer);
    });

    // Dashboard maps: each farm's boundary and name. The home map shows only the palms (and pins when zoomed out).
    if (!lazy) {
        farms.filter((f) => Array.isArray(f.b) && f.b.length > 2).forEach((farm) => {
            L.polygon(farm.b, { color: '#ffffff', weight: 2, dashArray: '6 6', fill: false, interactive: false }).addTo(outlineLayer);
            const top = Math.max(...farm.b.map((p) => p[0]));
            L.tooltip({ permanent: true, direction: 'top', className: 'farm-label', offset: [0, -4] })
                .setLatLng([top, farm.lng])
                .setContent(`${escapeHtml(farm.name)}${farm.sample ? ` · ${escapeHtml(t.sample)}` : ''}`)
                .addTo(labelLayer);
        });
    }

    // A palm ring is as wide as its crown on the ground, so it sits on the tree.
    const style = (entry, zoom) => {
        const { palm, marker, ring, dim } = entry;
        const px = (palm.r || 7) / 2 / metresPerPixel(palm.lat, zoom);
        const radius = Math.max(4, Math.min(60, px));
        const solid = px < 6;
        marker.setRadius(radius);
        marker.setStyle({
            weight: solid ? 1.5 : 3,
            color: solid ? '#ffffff' : statuses[palm.s].color,
            opacity: dim ? 0.15 : 1,
            fillOpacity: (solid ? 1 : 0.18) * (dim ? 0.15 : 1),
        });
        ring?.setRadius(radius + 5);
    };
    // The palm chosen on "My farm": a bright ring around it.
    const selected = L.circleMarker([0, 0], { radius: 12, color: '#FACC15', weight: 4, fill: false, interactive: false });
    let selectedEntry = null;
    const resize = () => {
        const zoom = map.getZoom();
        markers.forEach((entry) => style(entry, zoom));
        if (selectedEntry) {
            selected.setRadius(Math.max(10, selectedEntry.marker.getRadius() + 5));
        }
    };

    let matches = () => true;
    function addPalm(palm) {
        if (markersById.has(palm.id)) {
            return markersById.get(palm.id);
        }
        const color = statuses[palm.s].color;
        const marker = L.circleMarker([palm.lat, palm.lng], { radius: 6, color, weight: 2.5, fillColor: color, fillOpacity: 0.35 });
        const label = `${palm.c || `${t.palm} ${palm.n}`} · ${palm.v}`;
        marker.bindTooltip(palm.mine ? `★ ${escapeHtml(label)} · ${escapeHtml(t.mine)}` : escapeHtml(label), { direction: 'top', offset: [0, -6] });
        if (mode === 'home') {
            marker.on('click', () => openCard(palm));
        } else if (mode === 'farm') {
            marker.on('click', () => el.dispatchEvent(new CustomEvent('palm-select', { detail: palm.id })));
        } else {
            marker.bindPopup(`<strong>${escapeHtml(label)}</strong><br>${escapeHtml(farmsById[palm.f]?.name ?? '')}<br>
                <span style="color:${color};font-weight:600">${escapeHtml(statuses[palm.s].label)}</span><br>
                <a href="${palm.url}">${escapeHtml(t.open)}</a>`);
        }
        const ring = palm.mine
            ? L.circleMarker([palm.lat, palm.lng], { radius: 12, color: '#ffffff', weight: 3, dashArray: '4 3', fill: false, interactive: false }).addTo(palmLayer)
            : null;
        const entry = { palm, marker, ring, dim: !matches(palm) };
        markers.push(entry);
        markersById.set(palm.id, entry);
        marker.addTo(palmLayer);
        style(entry, map.getZoom() ?? 13);
        return entry;
    }
    data.palms.forEach(addPalm);

    // Lazy loading: the palms in view (and a margin), once zoomed in close enough.
    let loaded = null;
    let request = 0;
    const fetchPalms = async (params) => {
        const url = new URL(data.palmsUrl, window.location.origin);
        Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        return response.ok ? (await response.json()).palms : [];
    };
    const loadInView = async () => {
        if (!lazy || map.getZoom() < LAZY_PALM_ZOOM) {
            return;
        }
        const view = map.getBounds();
        if (loaded && loaded.contains(view)) {
            return;
        }
        const wanted = view.pad(0.5);
        const id = ++request;
        const palms = await fetchPalms({
            bbox: [wanted.getSouth(), wanted.getWest(), wanted.getNorth(), wanted.getEast()].map((n) => n.toFixed(5)).join(','),
        });
        if (id !== request) {
            return;
        }
        palms.forEach(addPalm);
        loaded = wanted;
    };

    const palmZoom = lazy ? LAZY_PALM_ZOOM : mode === 'home' ? PALM_ZOOM : MINI_PALM_ZOOM;
    const show = (layer, on) => (on ? layer.addTo(map) : map.removeLayer(layer));
    const sync = () => {
        const zoom = map.getZoom();
        if (lazy) {
            show(pinLayer, zoom < LAZY_PALM_ZOOM);
        } else {
            show(pinLayer, zoom < palmZoom);
            show(outlineLayer, zoom >= palmZoom);
            show(labelLayer, zoom >= palmZoom);
        }
        show(palmLayer, zoom >= palmZoom);
        resize();
    };
    map.on('zoomend', sync);
    map.on('moveend', loadInView);

    // "My farm": room for the palm panel (beside the map on wide screens, under it on phones).
    const panelPadding = () => {
        if (mode !== 'farm') {
            return {};
        }
        if (window.innerWidth >= 1024) {
            return rtl ? { paddingTopLeft: [20, 20], paddingBottomRight: [440, 20] } : { paddingTopLeft: [440, 20], paddingBottomRight: [20, 20] };
        }
        return { paddingTopLeft: [20, 20], paddingBottomRight: [20, Math.round(el.clientHeight * 0.45)] };
    };

    const mine = data.palms.filter((p) => p.mine);
    const focus = (mine.length ? mine : data.palms).map((p) => [p.lat, p.lng]);
    const outline = farms.flatMap((f) => (Array.isArray(f.b) ? f.b : []));
    if (data.focusBoundary && outline.length) {
        map.fitBounds(outline, { padding: [20, 20], maxZoom: 19, ...panelPadding() });
    } else if (focus.length) {
        map.fitBounds(focus, { padding: [40, 40], maxZoom: mode === 'home' ? 13 : 19 });
    } else if (farms.length) {
        map.fitBounds(farms.map((f) => [f.lat, f.lng]), { padding: [60, 60], maxZoom: 13 });
    } else {
        map.setView([23.12, 53.78], 11);
    }
    sync();

    // An adopter's map: show only their own palms, or every palm of the farm (their own keep the ring).
    const mineToggle = mode === 'mini' && mine.length ? el.closest('section')?.querySelector('[data-mine-toggle]') : null;
    if (mineToggle) {
        const KEY = 'liwa.mapMineOnly';
        const setMineOnly = (only, fit) => {
            markers.forEach((entry) => {
                const visible = !only || entry.palm.mine;
                [entry.marker, entry.ring].filter(Boolean).forEach((layer) => (visible ? layer.addTo(palmLayer) : palmLayer.removeLayer(layer)));
            });
            mineToggle.querySelectorAll('[data-mine-only]').forEach((button) => {
                button.setAttribute('aria-pressed', String((button.dataset.mineOnly === '1') === only));
            });
            // "My palms only" flies back to them; "All palms" keeps the view.
            if (fit && only) {
                map.flyToBounds(focus, { padding: [40, 40], maxZoom: 19, duration: 0.6 });
            }
        };
        mineToggle.hidden = false;
        mineToggle.addEventListener('click', (event) => {
            const button = event.target.closest('[data-mine-only]');
            if (!button) {
                return;
            }
            const only = button.dataset.mineOnly === '1';
            localStorage.setItem(KEY, only ? '1' : '0');
            setMineOnly(only, true);
        });
        setMineOnly(localStorage.getItem(KEY) !== '0', false);
    }

    if (mode === 'farm') {
        // Centre a palm in the part of the map the panel does not cover.
        const flyToPalm = (palm) => {
            const zoom = Math.max(map.getZoom(), 19);
            const wide = window.innerWidth >= 1024;
            const shift = wide ? L.point(rtl ? 210 : -210, 0) : L.point(0, el.clientHeight * 0.38);
            const center = map.unproject(map.project([palm.lat, palm.lng], zoom).add(shift), zoom);
            map.flyTo(center, zoom, { duration: 0.6 });
        };
        el.palmMap = {
            select(id) {
                selectedEntry = markersById.get(id) ?? null;
                if (!selectedEntry) {
                    map.removeLayer(selected);
                    return;
                }
                selected.setLatLng([selectedEntry.palm.lat, selectedEntry.palm.lng]).addTo(map);
                resize();
                flyToPalm(selectedEntry.palm);
            },
            clear() {
                selectedEntry = null;
                map.removeLayer(selected);
            },
            setStatus(id, status) {
                const entry = markersById.get(id);
                if (entry && statuses[status]) {
                    entry.palm.s = status;
                    entry.marker.setStyle({ fillColor: statuses[status].color });
                    style(entry, map.getZoom());
                }
            },
            // Fades every palm not in ids (a Set), or shows all with null.
            filter(ids) {
                matches = ids ? (palm) => ids.has(palm.id) : () => true;
                markers.forEach((entry) => (entry.dim = !matches(entry.palm)));
                resize();
            },
        };
        return map;
    }

    // Home page: search, filters and the palm card.
    if (mode !== 'home') {
        return map;
    }

    const section = el.closest('section');
    const card = section.querySelector('[data-palm-card]');
    const searchInput = section.querySelector('[data-map-search]');
    const empty = section.querySelector('[data-map-empty]');
    let activeFilter = 'all';

    function openCard(palm) {
        const farm = farmsById[palm.f];
        const status = statuses[palm.s];
        const open = farm?.open !== false;
        card.querySelector('[data-card-title]').textContent = `${t.palm} ${palm.n}`;
        card.querySelector('[data-card-code]').textContent = palm.c || '';
        card.querySelector('[data-card-farm]').textContent = farm?.name ?? '';
        card.querySelector('[data-card-variety]').textContent = palm.v;
        card.querySelector('[data-card-sample]').hidden = !farm?.sample;
        card.querySelector('[data-card-badge]').innerHTML = open
            ? `<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background:${status.color}22;color:${status.color}">
                <span class="size-2 rounded-full" style="background:${status.color}"></span>${escapeHtml(status.label)}</span>`
            : `<span class="inline-flex rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">${escapeHtml(t.unclaimed)}</span>`;
        const note = card.querySelector('[data-card-note]');
        if (note) {
            note.hidden = open;
            note.textContent = open ? '' : t.unclaimedNote;
        }
        card.querySelector('[data-card-link]').href = palm.url;
        const adopt = card.querySelector('[data-card-adopt]');
        adopt.href = `${palm.url}#adopt`;
        adopt.hidden = !open || palm.s !== 'available';
        card.hidden = false;
        map.flyTo([palm.lat, palm.lng], Math.max(map.getZoom(), 18), { duration: 0.6 });
    }

    card.querySelector('[data-card-close]').addEventListener('click', () => (card.hidden = true));

    const query = () => (searchInput.value || '').trim().toLowerCase();
    const textOf = (palm) => {
        const farm = farmsById[palm.f];
        return `${palm.v} ${t.palm} ${palm.n} ${palm.c || ''} ${farm?.name ?? ''}`.toLowerCase();
    };
    matches = (palm) => {
        const q = query();
        return (activeFilter === 'all' || palm.s === activeFilter) && (!q || textOf(palm).includes(q));
    };

    const apply = () => {
        const shown = [];
        markers.forEach((entry) => {
            entry.dim = !matches(entry.palm);
            if (!entry.dim) {
                shown.push([entry.palm.lat, entry.palm.lng]);
            }
        });
        resize();
        return shown;
    };

    // Status filter: a dropdown at the end of the search bar, with each status's colour.
    const menu = section.querySelector('[data-status-menu]');
    const toggle = menu.querySelector('[data-status-toggle]');
    const list = menu.querySelector('[data-status-list]');
    const options = [...list.querySelectorAll('[data-filter]')];
    const openMenu = (open) => {
        list.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            (options.find((o) => o.getAttribute('aria-selected') === 'true') || options[0]).focus();
        }
    };
    const choose = (option) => {
        activeFilter = option.dataset.filter;
        options.forEach((o) => o.setAttribute('aria-selected', String(o === option)));
        toggle.querySelector('[data-status-dot]').style.background = option.dataset.color;
        toggle.querySelector('[data-status-label]').textContent =
            `${option.querySelector('[data-option-label]').textContent} · ${option.querySelector('[data-option-count]').textContent}`;
        openMenu(false);
        toggle.focus();
        empty.hidden = true;
        apply();
        if (map.getZoom() < palmZoom) {
            map.setZoom(palmZoom);
        }
    };
    toggle.addEventListener('click', () => openMenu(list.hidden));
    options.forEach((option) => option.addEventListener('click', () => choose(option)));
    list.addEventListener('keydown', (event) => {
        const i = options.indexOf(document.activeElement);
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            options[Math.min(options.length - 1, i + 1)].focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            options[Math.max(0, i - 1)].focus();
        } else if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            if (i >= 0) choose(options[i]);
        } else if (event.key === 'Escape') {
            openMenu(false);
            toggle.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) openMenu(false);
    });

    // Search: a farm name flies to that farm; anything else
    // (a palm code, a variety) is looked up on the server when the palms are not loaded yet.
    let timer;
    const search = async () => {
        const q = query();
        let shown = apply();
        if (!q) {
            empty.hidden = true;
            return;
        }
        const named = farms.filter((f) => f.name.toLowerCase().includes(q));
        if (named.length) {
            const points = named.flatMap((f) => (Array.isArray(f.b) && f.b.length ? f.b : [[f.lat, f.lng]]));
            empty.hidden = true;
            map.fitBounds(points, { padding: [60, 60], maxZoom: 18 });
            return;
        }
        if (lazy) {
            (await fetchPalms({ q })).forEach(addPalm);
            if (q !== query()) {
                return;
            }
            shown = apply();
        }
        empty.hidden = shown.length > 0;
        if (shown.length) {
            map.fitBounds(shown, { padding: [60, 60], maxZoom: 18 });
        }
    };
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });

    return map;
}

/*
 * Farm sign-up: the owner picks their plot (found by satellite) by number or
 * by tapping it, or taps the corners of their farm on the satellite map.
 * The plot number goes into its own input; corners go into a hidden input
 * as [[lat, lng], ...]. Choosing one clears the other.
 */
export function initDraw(el) {
    // Without a corners input, the map only picks plots (the plot claim in the dashboard).
    const input = el.dataset.drawInput ? document.querySelector(el.dataset.drawInput) : null;
    const plotInput = el.dataset.plotInputFor ? document.querySelector(el.dataset.plotInputFor) : null;
    const plots = JSON.parse(el.dataset.plots || '[]');
    const imagery = JSON.parse(el.dataset.imagery || '{}');
    const layers = tiles(imagery);
    const rtl = document.documentElement.dir === 'rtl';
    const map = L.map(el, { layers: [layers.satellite], maxZoom: MAX_ZOOM, zoomControl: false }).setView([23.12, 53.78], 12);
    L.control.zoom({ position: rtl ? 'bottomleft' : 'bottomright' }).addTo(map);

    let points = [];
    try {
        points = JSON.parse(input?.value || '[]');
    } catch {
        points = [];
    }
    const shape = L.polygon([], { color: '#E0A526', weight: 3, fillOpacity: 0.15 }).addTo(map);
    const corners = L.layerGroup().addTo(map);
    const status = el.parentElement.querySelector('[data-draw-status]');
    const plotStatus = document.querySelector('[data-plot-status]');

    // The plots, each with its number; the chosen one is filled in amber.
    const plotStyle = { color: '#ffffff', weight: 1.5, fillColor: '#ffffff', fillOpacity: 0.06 };
    const picked = { color: '#E0A526', weight: 3, fillColor: '#E0A526', fillOpacity: 0.25 };
    const plotLabels = L.layerGroup();
    const byNumber = new Map();
    let chosen = null;

    const choose = (number, fly = true) => {
        if (chosen) chosen.shape.setStyle(plotStyle);
        chosen = byNumber.get(Number(number)) || null;
        if (chosen) {
            chosen.shape.setStyle(picked);
            points = [];
            redraw();
            if (fly) map.flyToBounds(chosen.plot.b, { padding: [30, 30], maxZoom: 18, duration: 0.6 });
        }
        if (plotStatus) {
            plotStatus.textContent = chosen ? plotStatus.dataset.template.replace(':number', chosen.plot.n) : '';
        }
    };

    plots.forEach((plot) => {
        const shape = L.polygon(plot.b, plotStyle).addTo(map);
        shape.on('click', (e) => {
            // While corners are being tapped, a tap on a plot is one more corner.
            if (points.length) return;
            L.DomEvent.stop(e);
            if (plotInput) plotInput.value = plot.n;
            choose(plot.n, false);
        });
        L.tooltip({ permanent: true, direction: 'center', className: 'plot-label', interactive: false })
            .setLatLng([plot.lat, plot.lng]).setContent(String(plot.n)).addTo(plotLabels);
        byNumber.set(plot.n, { plot, shape });
    });
    const labelsFor = () => (map.getZoom() >= 15 ? plotLabels.addTo(map) : map.removeLayer(plotLabels));
    map.on('zoomend', labelsFor);

    const redraw = () => {
        shape.setLatLngs(points);
        corners.clearLayers();
        points.forEach((p) => L.circleMarker(p, { radius: 5, color: '#fff', weight: 2, fillColor: '#E0A526', fillOpacity: 1 }).addTo(corners));
        if (input) input.value = points.length ? JSON.stringify(points.map(([a, b]) => [+a.toFixed(7), +b.toFixed(7)])) : '';
        if (status) {
            status.textContent = status.dataset.template.replace(':count', points.length);
        }
    };

    map.on('click', (e) => {
        if (!input) return;
        // Drawing instead of picking a plot.
        if (chosen) {
            if (plotInput) plotInput.value = '';
            choose(null);
        }
        points.push([e.latlng.lat, e.latlng.lng]);
        redraw();
    });
    el.parentElement.querySelector('[data-draw-undo]')?.addEventListener('click', () => {
        points.pop();
        redraw();
    });
    el.parentElement.querySelector('[data-draw-clear]')?.addEventListener('click', () => {
        points = [];
        redraw();
    });
    plotInput?.addEventListener('input', () => choose(plotInput.value));

    if (points.length) {
        map.fitBounds(points, { padding: [30, 30] });
        redraw();
    } else if (plotInput?.value && byNumber.has(Number(plotInput.value))) {
        choose(plotInput.value, false);
        map.fitBounds(chosen.plot.b, { padding: [30, 30], maxZoom: 18 });
    } else if (plots.length) {
        map.fitBounds(plots.flatMap((p) => p.b), { padding: [20, 20] });
        redraw();
    } else {
        redraw();
    }
    labelsFor();
}
