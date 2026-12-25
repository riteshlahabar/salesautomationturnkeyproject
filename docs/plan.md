# Plan

Source: `../Sales Automation Turnkey .pdf` (98 pages). The points below replace the PDF where they differ.

## Decisions (25/12/2026)
- Laravel + Filament, not Next.js + FastAPI. PostgreSQL, database `auto_salesproject`.
- Businesses come from an Excel upload, not Google Places or scraping. Automatic discovery is later.
- Excel columns: business name*, contact person, mobile*, email, website, business type, address,
  area/locality, city/village*, landmark, district, state, pincode (* = required).
- AI: paid Claude API, with a monthly spending limit.
- IntentScore (existing Laravel app) stays the proposal and tracking portal; joined by our own private API.
- AI research reads each business's own website (confirmed by the user).
- The GitHub repository stays public (the user decided, knowing the minimum prices are in it).
- AI never replies to a client and never goes below a minimum price.
- `openspout` is left out in `composer.json` (`replace`): security advisory GHSA-84qc-g7hh-cwgg, and the fix
  needs PHP 8.4. Never use Filament's built-in XLSX import/export; use PhpSpreadsheet. Remove the
  `replace` line once Filament supports a fixed version.

## Phases
1. Base: login, roles, settings, audit log
2. Excel upload, duplicates, AI research, score
3. AI solution, price, HTML demo, demo testing, approval
4. IntentScore API: send proposal, get link, read visits
5. Dashboard and pilot (5-10 businesses a day)
6. Later: email, official WhatsApp, monitoring

## Not decided
- Whether the user approves every proposal in the pilot (suggested, not confirmed).
