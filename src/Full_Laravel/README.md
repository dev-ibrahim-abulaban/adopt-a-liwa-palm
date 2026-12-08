# Adopt a Liwa Palm: Laravel + Filament version

The same app as `src/web`, built with Laravel 13 and a Filament 5 admin panel. A Liwa Festival visitor adopts a named date palm on a family farm in Liwa and pays the farm directly. A young family member, the palm keeper, posts photo updates, and the visitor is invited back for the July harvest.

## What it does

**Public site** at `/en` (default) and `/ar` (right to left). Visitors can adopt without an account.

- Home: a full-screen map of Liwa: farm pins when zoomed out and every palm coloured by status once zoomed in. Only approved farms (and the sample farms) are on it; plots without an owner are not shown (loaded for the area in view from `/{locale}/map/palms?bbox=`) (available, reserved, adopted, harvest time), search, status filters and a palm card; then how it works, palms to adopt, the latest keeper updates and the July harvest sign-up. The map uses Leaflet with Esri satellite imagery or OpenStreetMap.
- Palm page `/{en|ar}/palms/{slug}`: story, keeper, updates, and the adoption request form (plan, name, phone or email, optional gift name, payment by the family's link or in cash).
- Request page `/{en|ar}/adoptions/{token}`: payment steps while pending, then a printable certificate once the family confirms. The token is random; the page shows a first name only.

**Dashboard** at `/{en|ar}/dashboard`, after signing in at `/{en|ar}/login`. One dashboard, three views:

| Role | Sees |
|---|---|
| Super admin (`team`) | Every farm with its owner, palms, adoptions and money; the Liwa map; latest adoptions; every person |
| Farm owner (`family`) | Their farm: palms table with a status menu (adopted ↔ harvest time, available ↔ harvest time), payment requests to confirm or cancel, chat with each adopter, the farm on the map |
| Adopter (`adopter`) | Their palms with a season timeline (requested, paid, growing, harvest time, delivered), latest keeper update, certificate, the palms on the map, chat with each farm |

- Reserved and adopted follow the adoption (request, payment, cancel), so the owner can't set them by hand (`Palm::allowedStatuses()`, `app/Actions/ChangePalmStatus.php`).
- When the owner changes a palm's status, the adopter sees it in their chat.
- The chat checks for new messages every 4 seconds. Only the farm's owner and an adopter with a palm on that farm can read it (`app/Actions/Conversation.php`).
- An adopter who adopts while signed in sees the palm on their dashboard.

**Admin panel** at `/admin`, for the farm side (adopters can't open it):

| Role | Can use |
|---|---|
| `family` | Adoption requests (confirm payment, cancel, WhatsApp the visitor), keeper updates, harvest sign-ups, palms, plans, farm settings, income dashboard, QR sheet |
| `team` | The same |
| `keeper` | Keeper updates only (photo resized on the phone before upload, plus a note) |

- **Two visitors can't reserve the same palm**: the request reserves it with a conditional update inside one transaction (`app/Actions/RequestAdoption.php`). Confirming marks it adopted; cancelling frees it.
- **Income vs bulk**: the dashboard compares what the family received with the same dates' bulk value (kg × `BULK_PRICE_AED_PER_KG`, default AED 6).
- **Updates to adopters**: each update has "Send to adopters", which opens WhatsApp click-to-chat links (no API account needed).
- **QR codes**: Palms → "Print QR codes" opens a printable sheet, one code per palm, linking to `PALM_PUBLIC_URL`.
- The team never holds money: visitors pay through the family's own payment link or in cash.

All content is labelled "Sample" while the farm's `is_sample` setting is on.

## Run it

Needs PHP 8.3+, Composer and Node 20+.

```bash
cd src/Full_Laravel
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # SQLite by default; 7 sample farms with 24 palms each
php artisan storage:link        # serves uploaded photos
php artisan serve               # http://127.0.0.1:8000/en and /ar, admin at /admin
```

Locally (`APP_ENV=local`) the seeder also makes sample adoptions and a conversation, and these demo accounts, all with the password `password`. The sign-in page has a button for each.

| Account | Role |
|---|---|
| `admin@example.test` | Super admin |
| `owner@example.test` | Farm owner of "Sample family farm, Liwa" |
| `adopter@example.test` | Adopter with 3 palms on 2 farms |
| `keeper@example.test` | Palm keeper (admin panel) |

To start again from a clean demo: `php artisan migrate:fresh --seed`. Real accounts:

```bash
php artisan app:create-user
```

## Satellite palm scan

Every palm on the map comes from a scan of satellite imagery, not from manual entry. Each farm has a boundary drawn on real Liwa farmland; `php artisan palms:scan {farm?} {--zoom=}` downloads the imagery tiles inside it (cached in `storage/app/tiles`), finds each palm crown, and gives it a code such as `LW-001-0042`. A rescan keeps the code of any palm found within 3 m of where it was, and never removes a palm that has an adoption. A preview of each scan is saved in `storage/app/scans/farm-{id}.png`. `migrate:fresh --seed` runs the scan for you.

- Imagery: Esri World Imagery (no key needed), zoom 18, about 60 cm per pixel in Liwa. Esri's terms do not allow deriving data from it for production use, so before launch switch `IMAGERY_TILE_URL` to licensed imagery (for example UP42 or a drone photo of the farm).
- Tuning: the detector reads `DETECT_CROWN_M`, `DETECT_MIN_SPACING_M`, `DETECT_MIN_SCORE`, `DETECT_GREEN_WEIGHT`, `DETECT_MIN_GREEN` and `DETECT_MIN_CONTRAST` from `.env` (see `config/palm.php`). A peak must stand above the ring around it, so a dot does not land in the gap between two touching crowns. The defaults (crown 5.5 m, min score 30) were tuned on the real Esri z18 tiles of the 7 Liwa farms; dense farms with merged canopies still miss some palms, and dark walls next to greenhouses can give a few false rings.
- Farm plots: `php artisan plots:detect {--bbox=south,west,north,east} {--zoom=}` finds every farm plot in an area (default: a strip around Mezaira'a, `PLOTS_BBOX`). It finds blocks of farmland at zoom 16, splits them along the sand tracks at zoom 17, and saves each plot as a farm with a number (`farms.plot_number`), numbered north to south, then west to east. A rerun keeps every number and only adds new plots; plots over a sample or drawn farm are left out. A preview is saved in `storage/app/scans/plots.png`. `farms.municipal_number` is kept for the municipality's own numbers later.
- Then `php artisan palms:scan --all` scans every plot not scanned yet, in batches (`--fresh` scans them all again, `--limit=` stops early). It can be stopped and run again.
- A plot with no owner is not on the public map, and its palms cannot be adopted. Its outline and number show only on the owner's claim screen in the dashboard.
- Bulk use: Esri World Imagery is fine for this pilot, but its terms do not allow deriving a data set from it at scale. For all of Liwa, use licensed imagery (or the municipality's own plot map) before launch.
- A palm can only have one live adoption: a partial unique index on `adoptions.palm_id` enforces it in the database.

## Accounts and registration

- Adopters sign up at `/{locale}/register` and must be signed in to adopt.
- Farm owners create an account there, then claim their plot in the dashboard (`/{locale}/dashboard/claim`): they type its number or tap it on the map and upload proof of ownership (PDF or image, kept on the private disk, opened only by the super admin and the owner). A plot has at most one claim waiting. The super admin opens the proof and the plot on the map at `/{locale}/dashboard/requests`, then approves (the plot becomes the owner's farm, its palms go on the main map and open for adoption, and the scan runs) or rejects with a reason the owner sees.
- Each part of the dashboard is its own screen at `/{locale}/dashboard/{section}`: super admin (overview, farms, map, adoptions, people, plot requests), farm owner (overview, my farm, payment requests, messages, my plot request) and adopter (my palms, map, messages).
- Farm owners and adopters chat on `/{locale}/dashboard/messages`.

## Test

```bash
php artisan test
```

The feature tests cover both languages, the adoption request, the double-booking guard, validation, the certificate, cancelling, harvest sign-ups, admin roles, confirming payment from the admin table, keeper updates, the map, sign-in for each role, status changes and who may make them, who may read a chat, plot detection on a drawn image, stable plot numbers, the palms-by-area endpoint, claiming a plot with proof, rejecting with a reason, who may open the proof, and the dashboard screens for each role.

## Where things are

- `app/Models`: Farm, Palm, Plan, Adoption, PalmUpdate, HarvestSignup. Text columns come in `_en` / `_ar` pairs; `tr('name')` picks the current language.
- `app/Actions`: RequestAdoption, ConfirmPayment, CancelAdoption, ChangePalmStatus, SendMessage, Conversation.
- `app/Http/Controllers/Dashboard`: the dashboard, the owner's farm actions and the chat. `resources/views/dashboard`: its views.
- `resources/js/map.js`: the Liwa map. `resources/js/dashboard.js`: status menus and the chat.
- `app/Filament`: admin resources, the income widget and role limits.
- `lang/en/site.php`, `lang/ar/site.php`: every public string, in both languages.
- `resources/views/site`: public pages.
- `database/seeders/SampleFarmSeeder.php`: sample farms and palms until the real ones arrive. `DemoSeeder.php`: local demo accounts and adoptions.

Never commit `.env` or keys.
