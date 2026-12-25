# How the modules connect

Modules talk only through these. Do not change one without updating this file.

| Owner | Contract | Used by |
|---|---|---|
| Leads | `businesses` table, `Business` model | Research, Pricing, Proposal |
| Leads | event `BusinessAdded` (after commit) | Research |
| Ai | `AiClient::structured()`, monthly limit, usage log | Research, Pricing, Demo, Proposal |
| Research | event `OpportunityQualified` with business id | Pricing |
| Demo | `DemoChecker::check(string $html): DemoReport` | Demo, Proposal |
| IntentScore | `/api/v1` with its own token | Proposal, Dashboard |

- A module adds its own migrations; it never edits another module's table.
- Tests use a fake `AiClient`; they never call the paid API.
- Access rights use the menu list in the Access module.
