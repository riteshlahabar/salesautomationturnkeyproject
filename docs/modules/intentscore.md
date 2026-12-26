# IntentScore

The existing Laravel app stays the proposal and tracking portal. We join it with our own
private API. Phase 4. Core built and tested, no screens.
`intentscore:pull` runs every 5 minutes; it needs cron and a queue worker. A test copy and the live
app must not share one portal: both would use `proposal-1`.

## Check the existing app
- [ ] Laravel version, packages, database (PORT-001, PORT-002)
- [ ] Links, section tracking, intent score, meetings (PORT-003 to PORT-006)
- [ ] List of APIs it has and lacks (PORT-007)

## Private API
- [x] API contract (PORT-008): `docs/private-api.md` in the IntentScore repo
- [x] Secure API login (PORT-009)
- [x] Safe retry, no duplicate proposals (PORT-017)
- [x] Live and connected on 26/12/2026; first real sending not tried yet
- API prices are whole rupees; this app stores paise, so convert. The event cursor is text.

## Publish and link
- [x] Register the client (PORT-010)
- [x] Publish the proposal and its files (PORT-011, PORT-012)
- [x] Get the personal link and save it (PORT-013)

## Engagement events
- [x] Receive events and score updates (PORT-014, PORT-015)
- [x] Receive meeting bookings (PORT-016)
- [x] Visits, repeat visits, time per section, button clicks (SALE-001 to SALE-004)
- [x] Meetings and high-interest signs (SALE-005, SALE-006)
- [x] Link each event to the right proposal version (SALE-007)

## Pending, no phase set in the plan
- [ ] Single login for both apps (PORT-018 to PORT-020)
- [ ] Move IntentScore to the new server, only after checks and a backup test (PDF 18.5)
