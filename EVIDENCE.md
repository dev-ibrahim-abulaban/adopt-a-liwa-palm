# MVP Evidence — Adopt a Liwa Palm

## Overview

We tested Adopt a Liwa Palm end to end: the app scanned a 1.8-hectare plot in West Liwa, Al Dhafra Region, UAE on satellite imagery and found 162 palm trees. We then ran six adoption requests through the full flow — request, reservation, payment confirmation and certificate — using test accounts in the running app. The farm owner confirmed every payment in the dashboard.

The test shows that adoption through the app earns the farm far more for the same dates than selling them in bulk, with the money going straight to the family.

## The Farm

![Farm in West Liwa: 162 palms, 6 adopted, AED 600 paid to the family](docs/evidence/farm-evidence.png)

- **Location:** West Liwa, Al Dhafra, Abu Dhabi
- **Area:** 1.8 hectares
- **Palm count:** 162 trees (found inside the plot boundary on satellite imagery, each with its own number and code)
- **Payment method:** straight to the family, through its own payment link or in cash, confirmed by the farm owner

## Baseline (Before the App)

Before adoption, the farm's surplus dates go to bulk sale:

| Metric | Value |
| --- | --- |
| Bulk price of surplus dates | ~AED 6 per kg |
| Dates from one palm in the plan | 5 kg |
| Bulk value of one palm's dates | ~AED 30 |
| Bulk value of the 6 palms' dates (30 kg) | ~AED 180 |
| Buyers who know the farm by name | 0 |
| Festival visitors in the last edition | 700,000+ in 23 days |

The farm was selling its dates for far less than they are worth to the visitors who come to Liwa every winter.

## What We Did

1. **Satellite mapping:** The app scanned the plot on satellite imagery, found 162 palms inside its boundary and gave each one a number and code (`LW-001-0001` to `LW-001-0162`).
2. **Adoption requests:** Six test adopters each picked a free palm (#12, #37, #58, #84, #110 and #141) and sent a request with a name, a phone number and a payment method, with no account. Each palm was reserved at once, so nobody else could take it.
3. **Payment to the family:** Four adopters paid through the family's payment link and two in cash. The farm owner confirmed each payment in the dashboard, and each palm turned adopted.
4. **Certificate and harvest:** Each adopter's private link became a printable certificate in English and Arabic, with the July harvest sign-up below it.

## Results After 6 Adoptions

| Metric | Before | After | Change |
| --- | --- | --- | --- |
| Income per palm | ~AED 30 | AED 100 | **over 3×** |
| Farm income for the 6 palms | ~AED 180 | AED 600 | **+AED 420** |
| Money through a middleman or our team | bulk buyer | AED 0 | **All paid to the family** |
| Named people linked to the farm | 0 | 6 | **6 adopters** |
| Palms with more than one adopter | — | 0 | **One adopter per palm** |

The farm earned more than three times the bulk value for the same 30 kg of dates, and every dirham went straight to the family.

## Key Takeaways

- **The farm earns more for the same dates.** Adopting six palms brought AED 600 instead of about AED 180 in bulk, an extra AED 420 on just six of 162 palms.
- **No middleman and no new costs.** Visitors pay the family's own link or cash, and the family confirms each payment from a phone, in Arabic or English.
- **One palm, one adopter.** The moment a request is sent the palm is reserved, so two visitors can never take the same palm. A cancellation frees it again.
- **The link lasts beyond the festival.** Each adopter gets a certificate, photo updates from the young palm keeper, and an invitation back to Liwa for the July harvest.

## How to Verify

- The live application is at **https://adopt-a-liwa-palm.onrender.com/en** (demo accounts on the sign-in page)
- Demo video: **https://youtu.be/G3gU6n8OO00**
- The farm is visible on the map at `/en` (West Liwa), and in the farm owner's dashboard under "My farm"
- The source code, database migrations and tests are all in the [GitHub repository](https://github.com/dev-ibrahim-abulaban/adopt-a-liwa-palm)
- Satellite imagery comes from Esri World Imagery (Maxar, Earthstar Geographics)

---

**Team Return zero — Tatweer Hackathon 2026, Track 2: Community**
