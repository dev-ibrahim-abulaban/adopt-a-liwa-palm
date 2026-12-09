# Adopt a Liwa Palm

Tatweer Hackathon 2026, Track 2. One `main` branch holds everything; feature branches only change files inside this layout.

## Repository layout

- `src/web/`: the Next.js app (run `npm` commands from here). Its own rules: @src/web/AGENTS.md
- `src/backend/supabase/`: Supabase database migrations.
- `src/Full_Laravel/`: the same app in Laravel 13 (Blade dashboard), with its own SQLite/Postgres schema. Its own rules: @src/Full_Laravel/CLAUDE.md
- `docs/`: public project docs.
- `docs/internal/`: internal team notes and the handoff. Start with @docs/internal/HANDOFF.md. Remove this folder before the repository is made public.

## Project rules (Tatweer Hackathon 2026)

- All code is written during the hackathon, in this repository. Commit small steps often with clear messages.
- Everything submitted is in English: README, UI text and docs. Arabic is an extra language in the app, never the only one.
- The repository will be public and open source. Never commit keys or secrets; they go in `src/web/.env.local`, Vercel and GitHub secrets.
- Every user-facing string lives in `src/web/src/i18n/en.ts` and `src/web/src/i18n/ar.ts`. Check pages at `/en` and `/ar` (right to left).
