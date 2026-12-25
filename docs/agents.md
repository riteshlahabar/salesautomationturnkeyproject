# Which agent is doing which work

Checked: 25/12/2026 02:50 PM. "Written" is not counted as done until it is tested and merged.

## Running now
Folders: `.claude/worktrees/<name>`, branches: `build/<name>`.

| Agent | Name | Work |
|---|---|---|
| Sales results | `sales-results` | [dashboard](modules/dashboard.md): proposal values, daily target, won/lost, timeline |
| Demo look | `demo-look` | [demo](modules/demo.md): PRO-002, PRO-003, QA-010, QA-011 |
| Full flow test | `full-flow` | [dashboard](modules/dashboard.md): PILOT-001 to PILOT-017, with a fake AI and portal |
| Deployment files | `deployment` | [deployment](modules/deployment.md): scripts, backup, health check, steps |

If they stop, continue in the same branch and folder. Never delete a folder with unsaved work.

## Finished
| Agent | Status |
|---|---|
| Docs | merged |
| IntentScore API (portal side) | merged and pushed, live update by the user |
| Leads core | merged and pushed |
| AI research core | merged and pushed |
| Phase 1 | merged and pushed |
| Solution and price core | merged and pushed |
| IntentScore link core | merged and pushed |
| Lead and research screens | merged and pushed |
| HTML demo core | merged and pushed |
| Solution screens | merged and pushed |
| Demo screens | merged and pushed |
| Dashboard | merged and pushed |
| Proposal, approval, sending | merged and pushed |
| Lead ids and status | merged and pushed |
| Audit history | merged and pushed |

## Next
Test everything together, then [deployment](modules/deployment.md) and the pilot.
