# Adopt a Liwa Palm: Laravel + Filament version

The same app as `src/web`, built with Laravel 13 and a Filament 5 admin panel. A Liwa Festival visitor adopts a named date palm on a family farm in Liwa and pays the farm directly. A young family member, the palm keeper, posts photo updates, and the visitor is invited back for the July harvest.

## What it does

**Public site** at `/en` (default) and `/ar` (right to left). Visitors never make an account.

- Home: the farm, how it works, the palm grid, the latest keeper updates, July harvest sign-up.
- Palm page `/{en|ar}/palms/{slug}`: story, keeper, updates, and the adoption request form (plan, name, phone or email, optional gift name, payment by the family's link or in cash).
- Request page `/{en|ar}/adoptions/{token}`: payment steps while pending, then a printable certificate once the family confirms. The token is random; the page shows a first name only.

**Admin panel** at `/admin`, for accounts with a role:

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
php artisan migrate --seed      # SQLite by default; sample farm, 6 palms, one plan
php artisan storage:link        # serves uploaded photos
php artisan serve               # http://127.0.0.1:8000/en and /ar, admin at /admin
```

Locally the seeder also makes demo accounts `team@example.test`, `family@example.test` and `keeper@example.test` (password `password`). Real accounts:

```bash
php artisan app:create-user
```

## Test

```bash
php artisan test
```

The feature tests cover both languages, the adoption request, the double-booking guard, validation, the certificate, cancelling, harvest sign-ups, admin roles, confirming payment from the admin table and keeper updates.

## Where things are

- `app/Models`: Farm, Palm, Plan, Adoption, PalmUpdate, HarvestSignup. Text columns come in `_en` / `_ar` pairs; `tr('name')` picks the current language.
- `app/Actions`: RequestAdoption, ConfirmPayment, CancelAdoption.
- `app/Filament`: admin resources, the income widget and role limits.
- `lang/en/site.php`, `lang/ar/site.php`: every public string, in both languages.
- `resources/views/site`: public pages.
- `database/seeders/SampleFarmSeeder.php`: sample content until the real palms arrive.

Never commit `.env` or keys.
