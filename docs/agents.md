# Which agent is doing which work

Checked: 25/12/2026 01:33 PM. "Written" is not counted as done until it is tested and merged.

## Running now
Folders: `.claude/worktrees/<name>`, branches: `build/<name>`.

| Agent | Name | Work |
|---|---|---|
| Lead screens | `leads-screens` | business list, Excel upload, review, research view |
| Solution and price | `solution` | [solution-pricing](modules/solution-pricing.md): core, no screens |
| HTML demo | `demo` | [demo](modules/demo.md): make, check, repair |
| IntentScore link | `intentscore` | [intentscore](modules/intentscore.md): send proposal, read visits |

If they stop, continue in the same branch and folder. Never delete a folder with unsaved work.

## Finished
| Agent | Status |
|---|---|
| Docs | merged |
| IntentScore API (portal side) | merged and pushed, live update by the user |
| Leads core | merged and pushed |
| AI research core | tested; merges together with Phase 1 |
| Phase 1 | tested; browser check running, then merge |

## Next
[Proposal](modules/proposal.md) and approval, screens for solution, price and demo,
[dashboard](modules/dashboard.md), [deployment](modules/deployment.md).
