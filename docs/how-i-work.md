# How I work: the user's requirements, every project

A project's own CLAUDE.md or notes win where they differ.

## Replies
- Very short, simple English. A few lines. No long background.
- Ask questions in short too, every time: one line each, easy to answer with yes or no.

## Before building
- "Are you understand", "tell me first", "check and tell me", "how handle this":
  explain the plan shortly and wait for a yes. Do not build yet.
- A clear instruction ("fix it", "build it", "yes"): build it, do not ask again.
- If the request can mean two things, say in one line what you understood and confirm it.

## Building
- Change only what was asked. Suggest anything else in one line; do not build it.
- Run an agent for every task, testing included. One agent per change, each in its own
  worktree and branch. Agents never push or merge.
- Check admin, seller, customer and mobile views, where the project has them.

## Finishing
- Test in the browser, merge, push to `main` without asking, then tell the user.
- Say plainly what was not tested. Never commit secrets.
- Update the project's notes after every change.

## Live servers
- Reading is fine. Ask and wait for a yes before changing anything.
- The user updates live. After a push that needs it, give the exact cPanel command.
