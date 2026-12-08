# Handoff: Adopt a Liwa Palm (Tatweer Hackathon 2026, Track 2)

Status as of **Tuesday 8 Dec 2026**. This is for the Claude session that picks up the project. Read all of it before changing anything.

## 1. Start here (first 10 minutes)
1. Ask your user which language they want explanations in. The team talks in Arabic (Levantine). Code, the README, UI string files and every hackathon submission stay in **English**.
2. Ask the open questions in section 8. Above all: **is the partner farm family confirmed, and did the 8 Dec farm visit happen?**
3. Run the app (section 6) and compare section 5 with the code. Then propose the next steps from section 7.

This package holds:
- `adopt-a-liwa-palm/`: the app (Next.js plus a Supabase schema)
- `handoff/`: this file, the team's plan, the plan page with screen mockups, the Check-in 1 texts and the official hackathon rules

Keep `handoff/` out of the public repository. It holds internal team notes.

## 2. The project in five lines
- **Idea:** a Liwa Festival visitor adopts a named date palm on a family farm in Liwa (Al Dhafra, Abu Dhabi) and pays the farm directly. A young family member, the "palm keeper", sends photo updates through the year. The visitor receives the palm's dates and is invited back for the July harvest.
- **Who gains:** the family earns well above the bulk price for the same dates (about AED 6/kg, per [The National](https://thenationalnews.com/uae/heritage/uae-farmers-present-their-wares-at-the-liwa-date-auction-1.665157)). The keeper gets a paid role, and visitors get a reason to come back.
- **Why now:** the Liwa International Festival runs **11 Dec 2026 – 2 Jan 2027**. The last edition drew 700,000+ visitors in 23 days ([WAM](https://www.wam.ae/en/article/bywhjcw-liwa-international-festival-2026-welcomes-over)). That makes it the pilot ground.
- **Proof target (internal):** at least **10 paid adoptions or reservations from real festival visitors**, plus the family's income against the bulk value of the same dates, keeper updates sent and opened, and July harvest sign-ups.
- **Track 2 judges ask:** who in Al Dhafra gains, what they gain, and proof it works.

## 3. Hard rules (breaking these can eliminate the team)
Full text: `handoff/hackathon-official-info.md`.
- **All code is written during the hackathon (from 1 Dec). No pre-built solutions.** The hackathon says teams use a provided Git repository, and **commit history may be reviewed**. Commit small, honest steps from now on.
- **Everything submitted is in English.** Arabic is an extra language in the app, never the only one.
- **Submissions are open-sourced**, so the repository will be public. Never commit keys, passwords or visitor data.
- **Deadlines are 23:59 UAE time, submitted on the team dashboard:**

  | Date | Milestone | Pass/fail? |
  |---|---|---|
  | 10 Dec | Check-in 2: plan and first piece of work | No |
  | **15 Dec** | **Milestone 3: working core tested with at least 2 real people** | **Yes** |
  | **19 Dec** | **Final: working MVP and all proof** | **Yes** |
  | 23 Dec | Top 10 announced | — |
  | 26 Dec | Track 2 demo day in Liwa (Wedding Hall, Mezaira'a) | — |

- **Team wording rules for anything submitted:**
  - Never describe our data or sources as "free" (nor "no-cost" or "open data").
  - Submission texts run about 1,000–1,200 characters, built on 3–4 sourced facts.
  - Keep the plan at concept level, with no exact prices, palm counts or numeric targets.
  - The team lead keeps the Track 1 and Track 2 texts in the same structure, so send drafts to them before submitting.

## 4. Decisions already made (don't reopen them without the team)
- **Stack:**
  - Next.js 16.5 (App Router, `cacheComponents: true`) and Tailwind 4
  - **Supabase** for Postgres, auth and storage
  - **Vercel** for hosting
  - On 7 Dec the team chose this stack over an alternative backend (Sprintfy), so don't suggest switching.
- **Languages:** English at `/en` (the default, for judging) and Arabic at `/ar` (right to left). Every string lives in `src/i18n/en.ts` and `src/i18n/ar.ts`.
- **Accounts:** visitors never make an account. Family, keeper and team accounts are created by hand, and public sign-ups are off.
- **No payment system.** The visitor pays the farm through the family's own payment link, or in cash. The family confirms each payment in its dashboard, and the team never holds money.
- **Data access:**
  - Visitors can read the catalogue (farms, palms, active plans, updates).
  - Visitors can only *insert* a pending adoption request or a harvest sign-up. Never `.select()` after `.insert()`, because visitors can't read adoptions.
- **One family farm** for the pilot. Track 1 (a separate app and repo by the same team) may use the same family. Don't touch Track 1.
- **Sample content** stays clearly labelled "Sample" until the real palms arrive. Nothing may look like a real farm or family before then.

## 5. Where things stand (plan vs actual, 8 Dec)
The team's plan doc (`handoff/plan-doc-snapshot-2026-12-08.md`) shows **every feature "Not started" and no task ticked**. Nobody updated it, so trust this table and the code instead.

| Feature | Plan due | Actual on 8 Dec |
|---|---|---|
| Farm page (home: story, how it works, palm grid) | 15 Dec | **Built**, with sample content |
| Palm pages `/[lang]/palms/[id]` | 15 Dec | **Built**, with 6 sample palms. The Adopt button is shown but disabled |
| Two-language interface | 19 Dec | **Built** (EN plus AR, right to left) |
| Database schema (7 tables plus row-level security) | — | **Written**, and tested once locally (PGlite) but with no test files in the repo. **Not applied anywhere**: there is no Supabase project yet |
| Adoption and reservation form | 15 Dec | Not started |
| Payment to the farm (link or cash, then family confirms) | 15 Dec | Not started |
| QR code per palm | 15 Dec | Not started (the `qrcode` package isn't installed) |
| Digital adoption certificate | 15 Dec | Not started |
| Keeper updates (photo plus note from a phone) | 15 Dec | Not started (the `updates` table exists) |
| Family dashboard (requests, confirmations, money) | 15 Dec | Not started |
| Palms and plans admin | 15 Dec | Not started. Use the Supabase dashboard at first |
| Updates sent to adopters | 19 Dec | Not started |
| Income vs bulk calculator | 19 Dec | Not started |
| July harvest sign-up | 19 Dec | Table exists, no UI |
| Proof pack (numbers, screenshots, testimony) | 19 Dec | Not started |
| More than one farm; adoption as a gift | Later | Not started (`gift_for` column exists) |

**Infrastructure:**
- **No git history** yet: nothing has been committed.
- **No remote repo, no Supabase project, no Vercel deploy and no `.env.local`.**
- Lint and type-check pass, as of 8 Dec.

**Field work (unknown to the sender of this package, so ask):**
- whether the partner family is confirmed
- the 8 Dec farm visit: 10–30 palms photographed with their varieties and stories, the keeper chosen and their pay agreed, plan prices and payment method agreed, consent for photos and stories, and the licence to sell dates
- where visitors will meet the project during the festival

## 6. Code map and how to run
```bash
cd adopt-a-liwa-palm
npm install
npm run dev        # http://localhost:3000/en and /ar
npm run lint
npx next typegen   # first time in a fresh copy: generates the PageProps / LayoutProps route types
npx tsc --noEmit
```
A fresh copy fails `tsc` until the route types exist. `next dev`, `next build` and `next typegen` all generate them. This was checked on 8 Dec in a clean copy: install, build, typegen, tsc and lint all pass.
- **Read `AGENTS.md` first.** This Next.js version differs from your training data, so read `node_modules/next/dist/docs/` before writing Next code.
  - Cache Components are on, so data reads need the Suspense / `use cache` patterns from those docs.
  - The palm page reads its params inside `<Suspense>` and uses `next/root-params`.
- `next.config.ts`: Cache Components, partial prefetching, a Tailwind 4 loader for Turbopack, and a redirect from `/` to `/en`.
- `src/app/[lang]/page.tsx`: the home page (hero, "How it works" in three steps, palm grid).
- `src/app/[lang]/palms/[id]/page.tsx`: the palm page (variety, story, farm, keeper, disabled Adopt button, "what you get" list).
- `src/data/sample.ts`: 6 sample palms (Khalas, Lulu, Khenaizi, Fard, Barhi, Dabbas). Replace these with Supabase reads.
- `src/i18n/`: `en.ts` defines the `Dictionary` type and `ar.ts` must match it. `dictionaries.ts` has `hasLocale` and `isRtl`.
- `src/lib/supabase.ts`: a browser-safe client that is `null` until `NEXT_PUBLIC_SUPABASE_URL` and `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY` are set. It takes the publishable key only.
- `supabase/migrations/20261207120000_init.sql`: the tables below, with row-level security (RLS) and an `is_team_member()` helper.

  | Table | What it holds |
  |---|---|
  | `team_members` | role `team`, `family` or `keeper` |
  | `farms` | includes `payment_link` |
  | `palms` | `status`: available, reserved or adopted |
  | `plans` | `price_aed`, `dates_kg` |
  | `adoptions` | visitor contact, `payment_method` (link or cash), `payment_status` (pending, confirmed or cancelled), `amount_aed`, `gift_for` |
  | `updates` | keeper posts |
  | `harvest_signups` | July harvest sign-ups |

- `README.md`: the English README, including the Supabase setup steps.

## 7. Suggested next steps, in order
1. **Git, today.**
   - Ask which repo to use. The hackathon dashboard may already provide one; otherwise the team creates one. It will be public.
   - Run `git init` and make a first commit of the current state, then keep committing in small steps.
   - Set the commit email to the person's GitHub noreply address, so no personal email is published.
   - Push only after the team approves the repo.
2. **Supabase project** (owned by a team member; separate from Track 1's project).
   - Turn off public sign-ups and run the migration.
   - Create a public `palm-photos` bucket, **plus storage policies so team members can upload.** The migration doesn't add any yet.
   - Create the family, keeper and team accounts and add them to `team_members`.
   - Put the URL and publishable key in `.env.local`.
3. **Adoption request** from the palm page, with no account.
   - The visitor picks a plan and gives a name, a phone or email, the payment method and an optional gift name.
   - Insert a pending adoption, then show the farm's payment link or the cash instructions.
   - **Decide how to stop two visitors reserving the same palm.** For example, use a `security definer` function that inserts the request and marks the palm `reserved` in one transaction. The family's confirmation then marks it `adopted`, and a cancellation frees it.
4. **Family dashboard** (sign-in).
   - List the requests and let the family confirm payment: set `payment_status`, `amount_aed`, `confirmed_at` and the palm's status.
   - Show running totals of AED received against the bulk value (kg × about AED 6).
5. **QR codes.**
   - Make one code per palm pointing to the deployed palm page, plus a printable sheet for the plates.
   - Decide the language in the link: Arabic suits most visitors, while judges use `/en`.
6. **Certificate page.** Visitors can't read adoptions, so give each adoption a random public token. Add a function that returns only safe fields (first name, palm, season) once payment is confirmed.
7. **Keeper updates.** The keeper signs in, takes a photo, which is shrunk on the phone before upload, adds a short note, and the post appears on the palm page.
8. **Deploy to Vercel** with the two `NEXT_PUBLIC_*` variables.
9. **Check-in 2 (10 Dec).** The team's plan names three things for it:
   - a repo link
   - the plan in English, up to 2,000 characters: what we build, for whom, and what is finished by 15 Dec
   - a live link to the first piece of work, such as the palm catalogue

   Confirm the exact fields on the dashboard.
10. **Festival pilot and Milestone 3.**
    - 11–13 Dec: the opening weekend. Visitors scan and adopt; fix problems each evening.
    - 14 Dec: the keeper's first update reaches adopters.
    - **15 Dec: Milestone 3.** At least 2 real people (visitors who adopted, plus the family or keeper) with their consent, screenshots, the first keeper update and a short testimony.
11. **By 19 Dec:**
    - updates sent to adopters (a WhatsApp click-to-chat link from the dashboard needs no API approval; email needs a provider key kept server-side)
    - the income vs bulk report
    - the harvest sign-up form
    - the proof pack
    - the full README and a short demo video

**Testing:** add a few database tests before going live: visitors can't read adoptions, visitors can't insert a confirmed adoption, team members can confirm. Then test the real flow on a phone.

## 8. Open questions for the team
1. Partner family: confirmed? Did the 8 Dec visit happen? What was agreed on palms, keeper, prices, payment link or cash, consent and the licence?
2. Where do visitors meet us during the festival: the family's stall, Liwa Village, or QR cards at campsites? Festival vendors apply through the official festival app with an Emirates ID and business details.
3. Which Git repository should we use (hackathon-provided or our own), and who owns it?
4. Who creates and owns the Supabase and Vercel projects?
5. Who takes each role: lead, front end, back end, content and design? The plan's roles table has no names yet.
6. Default language for the QR links?

## 9. Files and links
- `handoff/plan-doc-snapshot-2026-12-08.md`: the team's plan, exported on 8 Dec. The live doc is https://claude.ai/artifact/Rwk2HKzcdpEg6NFSpiwTmX and only opens if its owner shares it with you.
- `handoff/plan-page-with-mockups.html`: open it in a browser. It has phone and dashboard mockups, the feature table, the tech and the dates (Arabic by default, with an English switch).
- `handoff/checkin1-texts.md`: the Check-in 1 texts with sources. The medium version (1,136 characters) was submitted on 5 Dec.
- `handoff/hackathon-official-info.md`: the official rules, schedule and track descriptions.
