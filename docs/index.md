# Project notes

| File | What is in it |
|---|---|
| [plan.md](plan.md) | Decisions and phases; wins over the PDF |
| [pending.md](pending.md) | What is left, and what waits for the user |
| [agents.md](agents.md) | Which agent is doing which work |
| [phase-1.md](phase-1.md) | Scope and status of Phase 1 |
| [deploy-steps.md](deploy-steps.md) | Install, update, go back, backup: exact steps |
| [pilot.md](pilot.md) | Test results, cost estimate, known limits |
| [how-i-work.md](how-i-work.md) | How the user wants work done |
| [contracts.md](contracts.md) | How the modules connect |

## Modules
| File | What is in it |
|---|---|
| [access](modules/access.md) | Login, users, roles |
| [catalogue](modules/catalogue.md) | Services, components, minimum prices |
| [audit](modules/audit.md) | Audit log, AI and sales history |
| [shared](modules/shared.md) | Excel import/export, date and money formats, admin design |
| [leads](modules/leads.md) | Excel upload, validation, duplicates |
| [research](modules/research.md) | AI research, competitors, scoring |
| [solution-pricing](modules/solution-pricing.md) | Solution, cost, price |
| [demo](modules/demo.md) | HTML demo, testing, repair |
| [proposal](modules/proposal.md) | Content, confidentiality, versions, approval |
| [intentscore](modules/intentscore.md) | Private API, publish, link, visits |
| [dashboard](modules/dashboard.md) | Numbers, briefing, pilot |
| [deployment](modules/deployment.md) | Server files, queue worker, HTTPS, backups, health check |
| [outreach](modules/outreach.md) | Later: email, official WhatsApp |
| [monitoring](modules/monitoring.md) | Later: watch clients for changes |

Status: `[x]` done, `[~]` in progress, `[ ]` pending. "Later" items have no box.
IDs like OPP-016 are task numbers in the PDF.

## Rules
- After every change, update the module file, `pending.md` and `agents.md` in the same commit.
- Mark `[x]` only when it is built and tested.
- One topic per file, under 2 KB each. List new files here.
