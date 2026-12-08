# src/Full_Laravel

Laravel 13 + Filament 5 version of Adopt a Liwa Palm. Read `README.md` first.

- Run commands from this folder: `php artisan test`, `npm run build`.
- Every public string goes in both `lang/en/site.php` and `lang/ar/site.php`, with the same keys. Check pages at `/en` and `/ar` (right to left).
- Filament 5 docs are in `vendor/filament/*/docs`. Resources live in `app/Filament/Resources/<Name>/` with `Schemas/` and `Tables/` classes.
- Adoption state changes go through `app/Actions`, never direct updates, so the palm status stays in step.
- Visitors never get accounts. Keepers only reach keeper updates (`App\Filament\Concerns\LimitedToRoles`).
- Sample content stays labelled "Sample" (`farms.is_sample`) until the real palms arrive.
