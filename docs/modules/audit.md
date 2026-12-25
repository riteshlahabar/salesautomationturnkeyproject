# Audit

A record of what people and the AI did.

## Audit log (Phase 1, done)
- [x] Audit table (DB-012)
- [x] Read-only screen: time, user, action, record, old and new values, IP
- [x] Login and access events (CORE-022)

## AI history (Phase 2)
- [x] Each AI run: agent, model, prompt version (DB-011, GOV-001 to GOV-003)
- [x] Tokens, cost and time taken (GOV-004, GOV-005)
- [x] Status, failures and retries (GOV-006, GOV-007)
- [x] Research evidence history (GOV-008)
- [x] Score changes (GOV-009)

## Sales history (Phases 3 and 4)
- [x] Solution versions and price calculations (GOV-010, GOV-011)
- [x] Demo and proposal versions (GOV-012, GOV-013)
- [x] The user's price decisions (GOV-015)
- [x] Proposal publishing events (GOV-014)

## Protection
- [x] Finished history refuses changes and deletes (`KeepsHistory`); each AI-made version has a
  "Made by AI" entry with its AI run
- [x] No passwords, tokens or keys in the audit log or log files (GOV-018)
- [x] Data retention (GOV-019): `audit:clean-up`, daily 02:30 IST, `--dry-run`. Periods in `.env`;
  empty = keep forever (default). Prices, versions, evidence and approvals are never deleted

## Later
- Outreach events (GOV-014), with [outreach.md](outreach.md)
