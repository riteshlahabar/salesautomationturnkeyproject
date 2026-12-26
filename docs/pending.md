# Pending work

Updated: 26/12/2026. Details: module files

| Module | Phase | Status | What is left |
|---|---|---|---|
| [access](modules/access.md) | 1 | done | - |
| [catalogue](modules/catalogue.md) | 1 | done | enter the real services and components |
| [audit](modules/audit.md) | 1-4 | done | - |
| [shared](modules/shared.md) | 1 | done | admin design: go live |
| [leads](modules/leads.md) | 2 | done | - |
| [research](modules/research.md) | 2 | done | real API try, competitors (waits for a yes) |
| [solution-pricing](modules/solution-pricing.md) | 3 | built | confirm cost values, real API try |
| [demo](modules/demo.md) | 3 | built | real API try, automatic browser tests, separate host |
| [proposal](modules/proposal.md) | 3 | built | portal wording, price rule, real API try |
| [intentscore](modules/intentscore.md) | 4 | in progress | core done; token, cron, queue worker on live |
| [dashboard](modules/dashboard.md) | 5 | built | pilot |
| [deployment](modules/deployment.md) | before pilot | live 25/12/2026 | rollback, restore test, backup copy off the server |
| [outreach](modules/outreach.md) | 6 | later | email, official WhatsApp |
| [monitoring](modules/monitoring.md) | 6 | later | watch clients for changes |

## Waiting for the user
- [x] Claude API key and limit in the server `.env`: checked 26/12/2026, credit not tried yet
- [ ] Next: upload 2 businesses, see the cost
- [ ] Confirm: the user approves each pilot proposal
- [ ] Correct PostgreSQL password: the saved one is refused on this PC
- [ ] IntentScore live update: token and cPanel command
- [ ] Confirm the cost values used for prices
- [ ] May a business be deleted when only its own research uses it?
- [ ] The audit log shows cost changes to every role with the Audit log menu. Hide them?
- [ ] The portal page always says "Website Essentials / Plus" with fixed website items: change it for CRM, apps?
- [ ] Confirm the two prices: Essentials = main price, Plus = main + all optional modules
- [ ] May the AI read websites of competitors?
- [ ] Services list
