import L from 'leaflet';

/*
 * The Liwa map. Reads its data from the element's data-map attribute:
 * palms (coloured by status), farms (labels and zoomed-out pins) and
 * labels in the page language. data-mode is "home" (tap a palm to open the
 * side card) or "mini" (dashboards: tap opens a small popup).
 */

const PALM_ZOOM = 15;
const MINI_PALM_ZOOM = 14;

const tiles = () => ({
    satellite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Imagery &copy; Esri',
    }),
    streets: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }),
});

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

    const layers = tiles();
    const map = L.map(el, {
        layers: [layers.satellite],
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
            radius: 7,
            color: palm.mine ? '#1F2A1E' : '#ffffff',
            weight: palm.mine ? 3 : 1.5,
            fillColor: color,
            fillOpacity: 1,
        });
        const label = `${t.palm} ${palm.n} · ${palm.v}`;
        marker.bindTooltip(palm.mine ? `★ ${escapeHtml(label)} · ${escapeHtml(t.mine)}` : escapeHtml(label), { direction: 'top', offset: [0, -6] });
        if (mode === 'home') {
            marker.on('click', () => openCard(palm));
        } else {
            marker.bindPopup(`<strong>${escapeHtml(label)}</strong><br>${escapeHtml(farmsById[palm.f]?.name ?? '')}<br>
                <span style="color:${color};font-weight:600">${escapeHtml(statuses[palm.s].label)}</span><br>
                <a href="${palm.url}">${escapeHtml(t.open)}</a>`);
        }
        markers.push({ palm, marker });
        marker.addTo(palmLayer);
        if (palm.mine) {
            L.circleMarker([palm.lat, palm.lng], { radius: 13, color: '#A8432A', weight: 2.5, fill: false, interactive: false }).addTo(palmLayer);
        }
    });

    // Farm labels show next to the palms once zoomed in.
    farms.forEach((farm) => {
        L.tooltip({ permanent: true, direction: 'top', className: 'farm-label', offset: [0, -40] })
            .setLatLng([farm.lat, farm.lng])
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
    if (focus.length) {
        map.fitBounds(focus, { padding: [40, 40], maxZoom: mode === 'home' ? 16 : 18 });
    } else {
        map.setView([23.12, 53.78], 11);
    }
    sync();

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
        map.panTo([palm.lat, palm.lng]);
    }

    card.querySelector('[data-card-close]').addEventListener('click', () => (card.hidden = true));

    const apply = () => {
        const q = (searchInput.value || '').trim().toLowerCase();
        const shown = [];
        markers.forEach(({ palm, marker }) => {
            const farm = farmsById[palm.f]?.name ?? '';
            const matches = (activeFilter === 'all' || palm.s === activeFilter)
                && (!q || `${palm.v} ${t.palm} ${palm.n} ${palm.n} ${farm}`.toLowerCase().includes(q));
            marker.setStyle({ opacity: matches ? 1 : 0, fillOpacity: matches ? 1 : 0.12 });
            if (matches) {
                shown.push([palm.lat, palm.lng]);
            }
        });
        empty.hidden = shown.length > 0;
        return shown;
    };

    section.querySelectorAll('[data-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.filter;
            section.querySelectorAll('[data-filter]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
            apply();
            if (map.getZoom() < PALM_ZOOM) {
                map.setZoom(PALM_ZOOM);
            }
        });
    });

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const shown = apply();
            if (searchInput.value.trim() && shown.length) {
                map.fitBounds(shown, { padding: [60, 60], maxZoom: 18 });
            }
        }, 250);
    });

    return map;
}
