# Track 2 plan · Adopt a Liwa Palm

> **Snapshot note (8 Dec 2026):** this is the English tab of the team's live plan doc at revision 13. The live doc is https://claude.ai/artifact/Rwk2HKzcdpEg6NFSpiwTmX and also has an Arabic tab. Nobody updated its status column or ticked its task boxes, so every feature below still reads "Not started". For real progress, see `HANDOFF.md` section 5. Two drawings (the timeline and the journey diagram) can't be exported, so their captions stand in for them.

Dec 5, 2026 · Ameer Kanbar

We are building a web app that lets a Liwa Festival visitor adopt a named palm on a family farm, pay the farm directly, and follow the palm until the July harvest. Two pass/fail gates come first: a working core tested by at least two real people by Dec 15, 2026, and a complete product with all proof by Dec 19, 2026. The demo in Liwa follows on Dec 26, 2026.

## Milestones

[Drawing: Track 2 timeline · 11 milestones from 5 Dec to 2 Jan]

The two coloured gates are pass or fail: Milestone 3 on 15 Dec and the final submission on 19 Dec. The festival runs until 2 Jan, so sales continue after the submission and the demo day.

## How the app works

[Drawing: Visitor and family journey · from QR code to the July harvest]

The visitor pays the farm directly, and the app only records the adoption. Keeper updates and dates arriving in season are what bring the visitor back in July.

## What we build and when

The core for Milestone 3 is eight features finished by Dec 15, 2026, five more before the final submission, and two after it. Above all, the core must work before the festival's opening weekend on 11 Dec.

| Feature | What it does | Due | Role | Status |
| --- | --- | --- | --- | --- |
| Farm page | The family's story, farm photos and location | Dec 15, 2026 | Front end | Not started |
| Palm pages | For each palm: photo, variety, age, story and the keeper's name | Dec 15, 2026 | Front end | Not started |
| A QR code per palm | A plate printed and hung on the palm or at the stand | Dec 15, 2026 | Back end | Not started |
| Adoption and reservation | Pick a palm and a season plan, and a visitor details form | Dec 15, 2026 | Front end | Not started |
| Payment to the farm | The farm's own payment link, or cash at the stand confirmed by the family | Dec 15, 2026 | Back end | Not started |
| Digital adoption certificate | A page or image the visitor shares | Dec 15, 2026 | Front end | Not started |
| Keeper updates | Upload a photo and text from a phone; they appear on the palm page | Dec 15, 2026 | Back end | Not started |
| Family dashboard | Adoptions, reservations and money received | Dec 15, 2026 | Front end | Not started |
| Updates sent to adopters | An email or WhatsApp message with the update link | Dec 19, 2026 | Back end | Not started |
| Income vs bulk calculator | The family's income against the bulk value of the same dates (about AED 6 per kg) | Dec 19, 2026 | Back end | Not started |
| July harvest sign-up | The adopter registers interest in coming back | Dec 19, 2026 | Front end | Not started |
| Two-language interface | English for judging, Arabic for visitors | Dec 19, 2026 | Front end | Not started |
| Proof pack | Export of numbers and screenshots for the submission and demo | Dec 19, 2026 | Lead | Not started |
| More than one farm | A platform for several families | After submission | Back end | Not started |
| Adoption as a gift | The visitor gives a palm to someone else | After submission | Front end | Not started |

## Technology

We don't build a payment system: money goes from the visitor straight to the farm, and the app only records the reservation and its confirmation.

| Part | Suggested choice | Notes |
| --- | --- | --- |
| Front end | Next.js (React) as a mobile web app (PWA) | English by default for judging, with an Arabic switch |
| Database and login | Supabase: Postgres, auth and storage | The family and keeper log in; visitors adopt without an account |
| Palm photos | Supabase Storage | Compress photos before upload so pages open fast at the festival |
| QR codes | The qrcode library | Each code opens one palm page and is printed on a plate |
| Payment | A payment link the family chooses, or cash at the stand | The family confirms receipt from its dashboard |
| Messages | Email (such as Resend) or a ready WhatsApp link | To confirm reservations and send keeper updates |
| Hosting | Vercel for the front end, Supabase for data | Keys in environment variables only, because the repository is open source |

Core database tables: farms, palms, plans, adoptions, updates and harvest_signups.

## Day-by-day plan

The key date this week is the festival's opening weekend, 11 to 13 Dec: by then real palms, adoption and payment must work.

**Saturday 5 Dec**

- [ ] Contact Liwa farm families; it can be the same family as Track 1
- [ ] Settle the tools and assign roles

**Sunday 6 Dec**

- [ ] Set up the Track 2 repository: Next.js skeleton, Supabase connection and an English README
- [ ] Design the farm page and palm page with sample content
- [ ] Database tables

**Monday 7 Dec**

- [ ] Adoption and reservation form
- [ ] Generate a QR code for each palm
- [ ] Digital adoption certificate
- [ ] Confirm the farm visit

**Tuesday 8 Dec · farm visit**

- [ ] Pick 10 to 30 palms with the family, photograph them, and write their varieties and stories
- [ ] Choose the keeper from the family's young members and agree on their pay
- [ ] Agree on plan prices and how the farm gets paid
- [ ] Get the family's consent for photos and stories, and check the licence to sell dates

**Wednesday 9 Dec**

- [ ] Upload the real palms and run adoption and payment end to end
- [ ] Keeper updates page and family dashboard
- [ ] Print the QR plates and stand materials
- [ ] Agree on the stand location: the farm's stall or Liwa Village, or cards handed to visitors

**Thursday 10 Dec · Check-in 2**

- [ ] Submit Check-in 2 by 11:59 pm on Dec 10, 2026: a public GitHub repository for Track 2, the plan in English up to 2,000 characters (what we build, for whom, and what we finish by 15 Dec), and a link the organisers can open to our first piece of work, such as the live palm catalogue

**Friday 11 to Sunday 13 Dec · festival opening weekend**

- [ ] The stand is open, and visitors scan the codes and adopt
- [ ] Collect visitor feedback and fix problems every evening

**Monday 14 Dec**

- [ ] The keeper's first update reaches adopters

**Tuesday 15 Dec · Milestone 3, pass or fail**

- [ ] Submit the working core with evidence that at least two real people tested it (visitors who adopted, and the family or keeper), by 11:59 pm on Dec 15, 2026

**Wednesday 16 to Friday 18 Dec**

- [ ] More adoptions during the festival
- [ ] Income vs bulk value report
- [ ] Full English README and a short demo video
- [ ] Prepare the proof pack

**Saturday 19 Dec · final submission, pass or fail**

- [ ] Submit the working product and all proof by 11:59 pm on Dec 19, 2026

**20 to 26 Dec**

- [ ] Keep selling at the festival, which runs until 2 Jan
- [ ] Watch for the top 10 announcement on 23 Dec; if we qualify, prepare a live demo where the audience scans the code and adopts in front of the judges
- [ ] Demo day in Liwa on Dec 26, 2026

## Roles

The project needs four roles, and half the work is in the field at the farm and the festival. With two or three people on it, each person covers two roles.

| Role | Responsibilities | Name |
| --- | --- | --- |
| Lead | Partner family, festival stand, sales, collecting proof, submissions and the demo | |
| Front end | Farm and palm pages, adoption, certificate, family dashboard and translation | |
| Back end | Database, payment confirmation, QR codes, updates and messages, and hosting | |
| Content and design | Palm photos and stories, QR plates and stand materials | |

If both tracks use the same farm, one person coordinates visits for both projects, and each project keeps its own repository and app.

## Proof

The Track 2 judges ask who gains, what they gain, and what proves the idea works. So we record every adoption and every dirham from the first day of the festival.

**For Milestone 3 (15 Dec)**

- [ ] Link to the working app
- [ ] At least two real people used it: visitors who adopted a palm, and the family or keeper, with their consent to be named
- [ ] Screenshots: a real palm page, the adoption, the certificate and the family dashboard
- [ ] The keeper's first update
- [ ] A short testimony from a visitor and from the family, text or video

**For the final submission (19 Dec)**

- [ ] Number of paid adoptions and reservations from real visitors; our internal target is 10
- [ ] Dirhams the family received against the bulk value of the same dates (about AED 6 per kg)
- [ ] Number of keeper updates, and how many adopters opened them
- [ ] Number of sign-ups for the July harvest
- [ ] English README, demo video and a steady commit history in the Track 2 repository

## Risks and fallbacks

The biggest risk is reaching the opening weekend without a partner family and without real palms in the app.

| Risk | Impact | Fallback |
| --- | --- | --- |
| No partner family by 8 Dec | No real palms and no pilot | Contact several families today, including the Track 1 family, and ask the Al Dhafra Youth Council |
| No stand space at the festival | Few visitors see the idea | The farm's own stall if it has one, or QR cards handed out at campsites and Liwa Village, plus a shareable link |
| Food sale rules | Sales or delivery blocked | The farm sells under its own licence; check ADAFSA rules for packed dates |
| Payment complexity | Delayed launch | We don't build payments: the farm's payment link or cash at the stand, confirmed in the dashboard |
| Few adoptions | Weak proof | A smaller, cheaper plan, adoption as a gift, and the family's and keeper's story at the top of the page |
| Visitors hesitate to pay | Reservations without payment | Real photos and the keeper's face, and a clear refund policy set by the family |
| Leaked keys or visitor data | Security and privacy risk | Keys in environment variables; visitor data in the database, never in the repository |

## Sources

- [Hackathon page: challenges, dates and rules](https://tatweerhackathon.com/hackathon)
- [WAM: more than 700,000 visitors to the Liwa festival in 23 days](https://www.wam.ae/en/article/bywhjcw-liwa-international-festival-2026-welcomes-over)
- [Khaleej Times: 2026–27 festival dates and its official app](https://www.khaleejtimes.com/uae-attractions/abu-dhabi-liwa-international-festival-2026-start-official-app)
- [The National: bulk date prices](https://thenationalnews.com/uae/heritage/uae-farmers-present-their-wares-at-the-liwa-date-auction-1.665157)
- [Euronews: more than 300,000 tree adoptions through CrowdFarming](https://www.euronews.com/my-europe/2026/06/05/crowdfarming-the-platform-that-wants-to-feed-europe-better)
