# Adopt a Liwa Palm

Tatweer Hackathon 2026, Track 2. One `main` branch holds everything; feature branches only change files inside this layout.

## Repository layout

- `src/`: the Laravel 13 app (Blade dashboard, SQLite). Run `php` and `npm` commands from here. Its own rules: @src/CLAUDE.md
- `docs/`: public project docs.

## Project rules (Tatweer Hackathon 2026)

- All code is written during the hackathon, in this repository. Commit small steps often with clear messages.
- Everything submitted is in English: README, UI text and docs. Arabic is an extra language in the app, never the only one.
- The repository will be public and open source. Never commit keys or secrets; they go in `src/.env` and environment variables.
- Every user-facing string lives in `src/lang/en/site.php` and `src/lang/ar/site.php`. Check pages at `/en` and `/ar` (right to left).
