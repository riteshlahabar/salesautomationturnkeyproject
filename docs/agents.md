# Which agent is doing which work

Updated: 25/12/2026. Update this file when an agent starts, finishes or is merged.

| Agent | Modules | Status | Work so far | Branch |
|---|---|---|---|---|
| 1. Phase 1 | [access](modules/access.md), [catalogue](modules/catalogue.md), [audit](modules/audit.md), [shared](modules/shared.md) | running | half built, not tested | `worktree-agent-aae93438cc79979f8` |
| 2. Leads | [leads](modules/leads.md) | running | half built, not tested | `worktree-agent-a628cbd47666b39f5` |
| 3. AI research | [research](modules/research.md) | running | Claude client saved, research started | `worktree-agent-a3d01e3b080669fa2` |
| 4. IntentScore API | [intentscore](modules/intentscore.md) | running | written, tests not finished | `private-api` in the IntentScore repo |
| 5. Docs | CLAUDE.md, docs | merged | done | deleted |

- Folders of agents 1-3: `.claude/worktrees/`. Agent 4: `wt-private-api`, next to the IntentScore repo.
- 25/12/2026: agents 1-4 stopped when the session closed, and were started again in the same folders.
- If they stop again: continue in the same branch and folder. Never delete a folder with unsaved work.

## Next, when one finishes
Test, merge, delete its folder, then start [solution-pricing](modules/solution-pricing.md),
[demo](modules/demo.md) and [proposal](modules/proposal.md).
