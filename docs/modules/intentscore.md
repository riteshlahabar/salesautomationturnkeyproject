# IntentScore

The existing Laravel app stays the proposal and tracking portal. We join it with our own
private API. Phase 4, being built.

## Check the existing app
- [ ] Laravel version, packages, database (PORT-001, PORT-002)
- [ ] Links, section tracking, intent score, meetings (PORT-003 to PORT-006)
- [ ] List of APIs it has and lacks (PORT-007)

## Private API
- [x] API contract (PORT-008): `docs/private-api.md` in the IntentScore repo
- [x] Secure API login (PORT-009)
- [x] Safe retry, no duplicate proposals (PORT-017)
- [ ] Live update, and token in both `.env` files (the user)
- API prices are whole rupees; this app stores paise, so convert. The event cursor is text.

## Publish and link
- [ ] Register the client (PORT-010)
- [ ] Publish the proposal and its files (PORT-011, PORT-012)
- [ ] Get the personal link and save it (PORT-013)

## Engagement events
- [ ] Receive events and score updates (PORT-014, PORT-015)
- [ ] Receive meeting bookings (PORT-016)
- [ ] Visits, repeat visits, time per section, button clicks (SALE-001 to SALE-004)
- [ ] Meetings and high-interest signs (SALE-005, SALE-006)
- [ ] Link each event to the right proposal version (SALE-007)

## Pending, no phase set in the plan
- [ ] Single login for both apps (PORT-018 to PORT-020)
- [ ] Move IntentScore to the new server, only after checks and a backup test (PDF 18.5)
