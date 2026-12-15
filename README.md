# Adopt a Liwa Palm

Adopt a named date palm on a family farm in Liwa, follow it through the year, and come back for the July harvest.

**Tatweer Hackathon 2026 · Track 2: Community · Team Return zero**

**Demo video:** [watch the 2-minute walkthrough of the working core](docs/demo/README.md)

## The problem

- Liwa's date-farm families are reported to sell surplus dried dates in bulk for about AED 6 per kg ([The National](https://thenationalnews.com/uae/heritage/uae-farmers-present-their-wares-at-the-liwa-date-auction-1.665157)).
- The last Liwa festival drew more than 700,000 visitors in 23 days ([WAM](https://www.wam.ae/en/article/bywhjcw-liwa-international-festival-2026-welcomes-over)), yet Al Dhafra recorded only about 148,000 hotel guests in all of 2025 ([WAM](https://www.wam.ae/en/article/bzkwbps-dct-abu-dhabi-posts-record-performance-across)). Visitors who taste a family's dates have no easy way to buy from them again.
- The model works abroad: CrowdFarming has more than 300,000 tree adoptions in Europe ([Euronews](https://www.euronews.com/my-europe/2026/06/05/crowdfarming-the-platform-that-wants-to-feed-europe-better)).

## What we are building

A visitor adopts a named palm, pays the farm directly, receives the palm's dates through the year with photo updates from a young family member who keeps the palm, and is invited back for the July harvest. The family earns well above the bulk price, and the keeper gets a paid role.

| Part | Status |
| --- | --- |
| Farm page and palm catalogue, palm pages, English and Arabic | Works with sample content |
| Database schema with Row Level Security | Ready to run in Supabase |
| Real palms, photos and the family's story | After the farm visit |
| Adoption request, payment confirmation by the family, QR code per palm | Next, before the festival's opening weekend |
| Keeper updates, adoption certificate, income vs bulk value, July harvest sign-up | Before 19 Dec |

We build no payment system: visitors pay through the farm's own payment link or in cash, and the family confirms each payment.

## Repository layout

```
src/web/           Next.js app
src/Full_Laravel/  Laravel + Filament version (see its README)
src/backend/       Supabase migrations
docs/              Project docs
```

## How it works

- **App** (`src/web/`): Next.js 16, English at `/en` and Arabic at `/ar`. Sample content lives in `src/web/src/data/sample.ts` until the database is connected.
- **Laravel version** (`src/Full_Laravel/`): the same app in Laravel 13 with a Filament 5 admin panel for the family, keeper and team. See [its README](src/Full_Laravel/README.md).
- **Database** (`src/backend/supabase/migrations/`): Supabase Postgres. Visitors can read the catalogue and send an adoption request or a harvest sign-up, but can't read anyone's details. Only the family, the keeper and our team, listed in `team_members`, can see adoptions, confirm payments and post updates.

## Run it locally

```bash
cd src/web
npm install
npm run dev
```

Open http://localhost:3000/en (or `/ar`).

## Connect Supabase

1. Create a Supabase project.
2. In **Authentication → Sign In / Providers**, turn off **Allow new users to sign up**. Family, keeper and team accounts are created by hand.
3. In the **SQL editor**, run `src/backend/supabase/migrations/20261207120000_init.sql`.
4. Create each account in **Authentication → Users**, then add its user id to `team_members` with the role `family`, `keeper` or `team`.
5. Create a public Storage bucket called `palm-photos` for palm photos.
6. In `src/web/`, copy `.env.example` to `.env.local` and fill in the project URL and publishable key.

When a visitor sends an adoption request, insert it without reading it back (no `.select()` after `.insert()`), because visitors can't read adoptions.

Never commit a real key: the repository is public.

## Deploy

Import the repository into Vercel, set **Root Directory** to `src/web`, add the `NEXT_PUBLIC_*` variables from `.env.example`, and deploy.

## Licence

MIT. See `LICENSE`.
