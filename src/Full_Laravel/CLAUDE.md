# src/Full_Laravel

Laravel 13 (Blade, no admin panel package) version of Adopt a Liwa Palm. Read `README.md` first.

- Run commands from this folder: `php artisan test`, `npm run build`.
- Every public string goes in both `lang/en/site.php` and `lang/ar/site.php`, with the same keys. Check pages at `/en` and `/ar` (right to left).
- Every screen that changes data is a dashboard screen: a controller in `app/Http/Controllers/Dashboard`, views in `resources/views/dashboard/manage/`, built from the `x-dash.*` components (heading, search, filter, pager, form, select, textarea, check, photo). Add its link to `App\Support\DashNav`.
- "My farm" (`/{locale}/dashboard/farm`) is one full map: `resources/js/farm.js` loads a palm's card (`dashboard/_palm-card.blade.php`) and sends its forms with fetch; the controllers answer JSON (`ManagesFarms::done`) when asked.
- Every state change goes through `app/Actions`, never direct updates in controllers, so the palm status stays in step.
- Visitors can adopt without an account; adopters may also have one (role `adopter`, their own palms and messages only). Keepers only reach keeper updates. Owners manage only their own farms (`Dashboard\ManagesFarms`); the super admin manages all.
- The dashboard (`/{locale}/dashboard`) has four views: super admin (`team`), farm owner (`family`), palm keeper (`keeper`) and adopter. Palm status changes go through `ChangePalmStatus`; chat access through `Conversation::allows`.
- Sample content stays labelled "Sample" (`farms.is_sample`) until the real palms arrive.
