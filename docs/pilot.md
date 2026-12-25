# Pilot readiness (PILOT-018)

Tested 25/12/2026 from Excel upload to a booked meeting. Claude, the portal and websites were
stand-ins (`tests/Feature/FullFlow`). Real AI, real portal and the server are not tried yet.

## Results
- 100 businesses with two workers: nothing lost, asked twice or sent twice
- Worker killed during each AI task: goes on, only the interrupted question is paid again
- Monthly AI limit never passed
- 5,000 businesses: pages open in under half a second

## Estimated AI cost (not measured)
- About $0.25 to $0.30 for a qualified business, $0.06 to $0.07 for one that is not
- 10 qualified a day for 25 days: about $70 a month

## Before the start
- [ ] Database, Claude API key, monthly limit, portal token, server
- [ ] Portal page wording and the two prices decided
- [ ] Start with 2-3 businesses and a low monthly limit

## Watch in the first days
- Real cost for each business; every price, demo and text before approving
- `php artisan health:check`, failed counts on the dashboard
- "events that cannot be read" in the log

## Known limits
- [ ] A proposal deleted in the portal cannot be sent again: the message says make a new one, but a
  business has only one
- Work stopped by the AI limit is continued one by one; there is no button for all
- After a crash, a job waits up to 31 minutes
- A business switched off in the middle of its AI work still goes on
