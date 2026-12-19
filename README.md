# Adopt a Liwa Palm

Adopt a named date palm on a family farm in Liwa, follow it through the year, and come back for the July harvest.

**Tatweer Hackathon 2026 · Track 2: Community · Team Return zero**

- **Live:** https://adopt-a-liwa-palm.onrender.com/en
- **Demo video:** https://youtu.be/G3gU6n8OO00
- **Evidence:** [EVIDENCE.md](EVIDENCE.md)

## The idea

A Liwa Festival visitor adopts a named palm on a family farm, pays the farm directly (by payment link or in cash), and receives the palm's dates through the year with photo updates from a young family member (the "palm keeper"). The visitor is invited back for the July harvest. The family earns well above the bulk price, the keeper gets a paid role, and visitors get a reason to return to Al Dhafra.

We build no payment system: visitors pay through the farm's own payment link or in cash, and the family confirms each payment.

## Submission stages

### Check-in 2 — 10 Dec

- Repository and project plan
- Palm catalogue and farm pages with English and Arabic support
- Live link to the first piece of work

### Milestone 3 — 15 Dec

- Adoption requests with instant palm reservation
- Payment confirmation by the farm owner
- Adoption certificates (printable, bilingual)
- Satellite palm scanning (detects palms on imagery, maps each one)
- Family dashboard (adoptions, payments, income totals)
- Bilingual interface (English `/en`, Arabic `/ar` with RTL)
- Demo video of the complete adoption flow

### Final — 19 Dec

- Full end-to-end adoption flow tested on a 162-palm plot
- Keeper updates, harvest sign-ups, adopter–farm chat
- QR codes per palm, WhatsApp integration
- Multi-farm support with satellite plot detection and owner claiming
- Deployed on Render with demo data seeding
- Repository cleaned up: single Laravel codebase

## Tech stack

- **Laravel 13** (Blade), PHP 8.4
- **SQLite** (Postgres-ready)
- **Leaflet** + Esri World Imagery satellite tiles
- **Vite** + Tailwind CSS 4
- Deployed on **Render** (Docker)

## Repository layout

```
src/              Laravel app (run commands from here)
docs/evidence/    Evidence screenshots
docs/demo/        Demo video and poster
render.yaml       Render deploy blueprint
EVIDENCE.md       MVP evidence
```

## Run locally

```bash
cd src
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open http://localhost:8000/en (or `/ar`).

Demo accounts are shown on the sign-in page when `DEMO_DATA=true` (the default in development).

## Deploy on Render

Import the repository into Render as a Blueprint (`render.yaml`). It builds from `src/` using the included Dockerfile and seeds demo data automatically.

## Licence

MIT. See `LICENSE`.
