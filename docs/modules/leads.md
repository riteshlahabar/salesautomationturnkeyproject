# Leads

Businesses come from an Excel upload. Phase 2, being built.

## Business record
- [ ] Business, contact and address tables (DB-002 to DB-004)
- [ ] Unique business ID (DB-013)
- [ ] List, add, edit (DB-014), with paging and filters (DB-019)
- [ ] Lifecycle status of each business (DB-017)

## Excel upload
- [ ] Columns: business name*, contact person, mobile*, email, website, business type,
  address, area/locality, city/village*, landmark, district, state, pincode
- [ ] Safe file upload check (PDF 27)
- [ ] Keep the source and date of each record (DB-005, DB-015)

## Validation
- [ ] Required columns: business name, mobile, city/village
- [ ] Clean the values to one format (DISC-014, DISC-015)

## Duplicates
- [ ] Match by website domain (DB-020)
- [ ] Match by phone (DB-021)
- [ ] Match by name and address (DB-022)
- [ ] Confidence for each match (DB-024)
- [ ] Low confidence: no automatic merge, send to review (DB-025)
- [ ] Keep every source of a merged business (DB-026)

## Later
- Automatic discovery: source connectors, schedules, limits (DISC-001 to DISC-006,
  DISC-016 to DISC-021)
- Google Places / Maps (DISC-008), Meta Ads, Instagram, Facebook (DISC-007, 009, 010)
- Website and search discovery, extra sources (DISC-011 to DISC-013)
- Match by social profile (DB-023)
