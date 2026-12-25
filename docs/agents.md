# Which agent is doing which work

Checked: 25/12/2026 01:53 PM. "Written" is not counted as done until it is tested and merged.

## Running now
Folders: `.claude/worktrees/<name>`, branches: `build/<name>`.

| Agent | Name | Work |
|---|---|---|
| Lead screens | `leads-screens` | business list, Excel upload, review, research view |
| Solution screens | `solution-screens` | solutions, price change, cost settings |
| HTML demo | `demo` | [demo](modules/demo.md): make, check, repair |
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

## Next
Screens for the demo,
[dashboard](modules/dashboard.md), [deployment](modules/deployment.md).
