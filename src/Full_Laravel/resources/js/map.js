import L from 'leaflet';

/*
 * The Liwa map. Reads its data from the element's data-map attribute:
 * palms (coloured by status), farms (labels and zoomed-out pins) and
 * labels in the page language. data-mode is "home" (tap a palm to open the
 * side card) or "mini" (dashboards: tap opens a small popup).
 */

const PALM_ZOOM = 15;
const MINI_PALM_ZOOM = 14;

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
    const { palms, farms, statuses, text: t } = data;
    const rtl = document.documentElement.dir === 'rtl';

    const layers = tiles(data.imagery);
    const map = L.map(el, {
        layers: [layers.satellite],
        maxZoom: MAX_ZOOM,
        zoomControl: false,
        scrollWheelZoom: mode === 'home',
        attributionControl: true,
    });
    L.control.zoom({ position: rtl ? 'bottomleft' : 'bottomright' }).addTo(map);
    L.control.layers({ Satellite: layers.satellite, Map: layers.streets }, null, { position: rtl ? 'bottomleft' : 'bottomright' }).addTo(map);

    const farmsById = Object.fromEntries(farms.map((f) => [f.id, f]));
    const palmLayer = L.layerGroup();
    const pinLayer = L.layerGroup();
    const markers = [];

    farms.forEach((farm) => {
        L.marker([farm.lat, farm.lng], { icon: farmPin(farm, statuses, t), title: farm.name, keyboard: true })
            .on('click', () => map.flyTo([farm.lat, farm.lng], 17, { duration: 0.8 }))
            .bindTooltip(`${escapeHtml(farm.name)} · ${Object.values(farm.counts).reduce((a, b) => a + b, 0)} ${escapeHtml(t.palms)}`, { direction: 'top', offset: [0, -18] })
            .addTo(pinLayer);
    });

    palms.forEach((palm) => {
        const color = statuses[palm.s].color;
        const marker = L.circleMarker([palm.lat, palm.lng], {
            radius: 6,
            color,
            weight: 2.5,
            fillColor: color,
            fillOpacity: 0.35,
        });
        const label = `${palm.c || `${t.palm} ${palm.n}`} · ${palm.v}`;
        marker.bindTooltip(palm.mine ? `★ ${escapeHtml(label)} · ${escapeHtml(t.mine)}` : escapeHtml(label), { direction: 'top', offset: [0, -6] });
        if (mode === 'home') {
            marker.on('click', () => openCard(palm));
        } else {
            marker.bindPopup(`<strong>${escapeHtml(label)}</strong><br>${escapeHtml(farmsById[palm.f]?.name ?? '')}<br>
                <span style="color:${color};font-weight:600">${escapeHtml(statuses[palm.s].label)}</span><br>
                <a href="${palm.url}">${escapeHtml(t.open)}</a>`);
        }
        const ring = palm.mine
            ? L.circleMarker([palm.lat, palm.lng], { radius: 12, color: '#ffffff', weight: 3, dashArray: '4 3', fill: false, interactive: false }).addTo(palmLayer)
            : null;
        markers.push({ palm, marker, ring });
        marker.addTo(palmLayer);
    });

    // Each farm's boundary, as drawn by its owner and scanned from the satellite.
    farms.filter((f) => Array.isArray(f.b) && f.b.length > 2).forEach((farm) => {
        L.polygon(farm.b, { color: '#ffffff', weight: 2, dashArray: '6 6', fill: false, interactive: false }).addTo(palmLayer);
    });

    // A palm ring is as wide as its crown on the ground, so it sits on the tree.
    const resize = () => {
        const zoom = map.getZoom();
        markers.forEach(({ palm, marker, ring, dim }) => {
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
        });
    };
    map.on('zoomend', resize);

    // Farm labels show next to the palms once zoomed in.
    farms.forEach((farm) => {
        const top = Array.isArray(farm.b) && farm.b.length ? Math.max(...farm.b.map((p) => p[0])) : farm.lat;
        L.tooltip({ permanent: true, direction: 'top', className: 'farm-label', offset: [0, -4] })
            .setLatLng([top, farm.lng])
            .setContent(`${escapeHtml(farm.name)}${farm.sample ? ` · ${escapeHtml(t.sample)}` : ''}`)
            .addTo(palmLayer);
    });

    const palmZoom = mode === 'home' ? PALM_ZOOM : MINI_PALM_ZOOM;
    const sync = () => {
        const close = map.getZoom() >= palmZoom;
        if (close) {
            map.removeLayer(pinLayer);
            palmLayer.addTo(map);
        } else {
            map.removeLayer(palmLayer);
            pinLayer.addTo(map);
        }
    };
    map.on('zoomend', sync);

    const mine = palms.filter((p) => p.mine);
    const focus = (mine.length ? mine : palms).map((p) => [p.lat, p.lng]);
    const outline = farms.flatMap((f) => (Array.isArray(f.b) ? f.b : []));
    if (data.focusBoundary && outline.length) {
        map.fitBounds(outline, { padding: [20, 20], maxZoom: 19 });
    } else if (focus.length) {
        map.fitBounds(focus, { padding: [40, 40], maxZoom: mode === 'home' ? 13 : 19 });
    } else if (farms.length) {
        map.fitBounds(farms.map((f) => [f.lat, f.lng]), { padding: [60, 60], maxZoom: 13 });
    } else {
        map.setView([23.12, 53.78], 11);
    }
    sync();
    resize();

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
        card.querySelector('[data-card-title]').textContent = `${t.palm} ${palm.n}`;
        card.querySelector('[data-card-code]').textContent = palm.c || '';
        card.querySelector('[data-card-farm]').textContent = farm?.name ?? '';
        card.querySelector('[data-card-variety]').textContent = palm.v;
        card.querySelector('[data-card-sample]').hidden = !farm?.sample;
        card.querySelector('[data-card-badge]').innerHTML = `<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background:${status.color}22;color:${status.color}">
            <span class="size-2 rounded-full" style="background:${status.color}"></span>${escapeHtml(status.label)}</span>`;
        card.querySelector('[data-card-link]').href = palm.url;
        const adopt = card.querySelector('[data-card-adopt]');
        adopt.href = `${palm.url}#adopt`;
        adopt.hidden = palm.s !== 'available';
        card.hidden = false;
        map.flyTo([palm.lat, palm.lng], Math.max(map.getZoom(), 18), { duration: 0.6 });
    }

    card.querySelector('[data-card-close]').addEventListener('click', () => (card.hidden = true));

    const apply = () => {
        const q = (searchInput.value || '').trim().toLowerCase();
        const shown = [];
        markers.forEach((entry) => {
            const { palm } = entry;
            const farm = farmsById[palm.f]?.name ?? '';
            const matches = (activeFilter === 'all' || palm.s === activeFilter)
                && (!q || `${palm.v} ${t.palm} ${palm.n} ${palm.c || ''} ${farm}`.toLowerCase().includes(q));
            entry.dim = !matches;
            if (matches) {
                shown.push([palm.lat, palm.lng]);
            }
        });
        empty.hidden = shown.length > 0;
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

    let timer;
    const search = () => {
        const shown = apply();
        if (searchInput.value.trim() && shown.length) {
            map.fitBounds(shown, { padding: [60, 60], maxZoom: 18 });
        }
    };
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });

    return map;
}

/*
 * Farm sign-up: the owner taps the corners of their farm on the satellite
 * map. The corners go into a hidden input as [[lat, lng], ...].
 */
export function initDraw(el) {
    const input = document.querySelector(el.dataset.drawInput);
    const imagery = JSON.parse(el.dataset.imagery || '{}');
    const layers = tiles(imagery);
    const rtl = document.documentElement.dir === 'rtl';
    const map = L.map(el, { layers: [layers.satellite], maxZoom: MAX_ZOOM, zoomControl: false }).setView([23.12, 53.78], 12);
    L.control.zoom({ position: rtl ? 'bottomleft' : 'bottomright' }).addTo(map);

    let points = [];
    try {
        points = JSON.parse(input.value || '[]');
    } catch {
        points = [];
    }
    const shape = L.polygon([], { color: '#E0A526', weight: 3, fillOpacity: 0.15 }).addTo(map);
    const corners = L.layerGroup().addTo(map);
    const status = el.parentElement.querySelector('[data-draw-status]');

    const redraw = () => {
        shape.setLatLngs(points);
        corners.clearLayers();
        points.forEach((p) => L.circleMarker(p, { radius: 5, color: '#fff', weight: 2, fillColor: '#E0A526', fillOpacity: 1 }).addTo(corners));
        input.value = points.length ? JSON.stringify(points.map(([a, b]) => [+a.toFixed(7), +b.toFixed(7)])) : '';
        if (status) {
            status.textContent = status.dataset.template.replace(':count', points.length);
        }
    };

    map.on('click', (e) => {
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

    if (points.length) {
        map.fitBounds(points, { padding: [30, 30] });
    }
    redraw();
}
