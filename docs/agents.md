# Which agent is doing which work

Checked: 25/12/2026 01:21 PM. Finished and merged: 2 of 5 (docs, IntentScore API). Running: 3.
"Written" means the code exists but is not tested or merged, so it is not counted as done.

| Agent | Written | Pending |
|---|---|---|
| 1. Phase 1: [access](modules/access.md), [catalogue](modules/catalogue.md), [audit](modules/audit.md), [shared](modules/shared.md) | login, users, roles, services, components, prices, audit log, Excel import/export | tests, check in a running app |
| 2. [Leads](modules/leads.md) | tables, headings, validation rules, duplicate matching | import and review actions, lists, tests |
| 3. [AI research](modules/research.md) | Claude client, spending limit, research tables, most of the safe website reader | research job, report, score, tests for research |
| 4. [IntentScore API](modules/intentscore.md) | done, tested, merged and pushed | live update by the user |
| 5. Docs | done and merged | - |

## Branches
- 1: `worktree-agent-aae93438cc79979f8`
- 2: `worktree-agent-a628cbd47666b39f5`
- 3: `worktree-agent-a3d01e3b080669fa2`
- 4: `private-api` in the IntentScore repo, merged; folder deleted

Folders of 1-3: `.claude/worktrees/`. If they stop, continue in the same branch and folder.
Never delete a folder with unsaved work.

## Next, when one finishes
Test, merge, delete its folder, then start [solution-pricing](modules/solution-pricing.md),
[demo](modules/demo.md) and [proposal](modules/proposal.md).
