# Which agent is doing which work

Checked: 25/12/2026 02:02 PM. "Written" is not counted as done until it is tested and merged.

## Running now
Folders: `.claude/worktrees/<name>`, branches: `build/<name>`.

| Agent | Name | Work |
|---|---|---|
| Solution screens | `solution-screens` | solutions, price change, cost settings |
| Demo screens | `demo-screens` | list, view, preview, make again |
| Dashboard | `dashboard` | [dashboard](modules/dashboard.md): numbers, alerts, briefing |
| Proposal | `proposal` | [proposal](modules/proposal.md): content, versions, approval, sending |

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

## Next
Test everything together, then [deployment](modules/deployment.md) and the pilot.
