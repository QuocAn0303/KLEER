# AGENTS.md

Rules for any AI coding agent working in this repo. Read fully before writing code.

## Core mindset
- Fast code is not finished code. Less code = fewer failures.
- Design first, then code. Never start coding from a vague prompt.
- Output that looks done is not necessarily right. Verify everything.

## Implementation flow
Follow in order. Steps marked **STOP** require explicit human approval ("yes") before continuing.

1. **Context**: restate goal, acceptance criteria, and out-of-scope. Ask if unclear.
2. **Branch**: create fresh from `dev`, following the branch naming rule.
3. **Plan**: propose the smallest change that fits. **STOP for approval.**
4. **Implement**: follow the conventions in this file.
5. **Commit**: one focused commit per logical change.
6. **Local review**: show the diff and self-review with `REVIEW_CHECKLIST.md`. **STOP for approval.**
7. **Open PR**: push and open PR only after approval. **STOP for approval.**
8. **CI gates**: format, analyze, diff coverage must pass.

PR review is a separate step done by a human.

## Hard rules
- Keep each PR small enough to review properly. If the diff is growing, split the work.
- Comments: max 50 words each (function signatures excluded). Explain *why*, not *what*. No long justifications of workarounds.
- Do not invent APIs, packages, or versions. If unsure, check the official docs or ask.
- Reuse existing helpers/utilities before creating new ones. Search the repo first.
- Never hard-code secrets, tokens, or private data. Never log them.
- Do not add options, configs, or abstractions "for the future".
- Do not mix business rules into the UI layer.
- Handle errors, empty states, and edge cases listed in the design.

## Engineering principles
| Principle | Rule for the agent |
|---|---|
| KISS | Choose the simplest solution that solves today's problem. No unrequested wrappers or layers. |
| DRY | One source of truth per piece of logic. Reuse what exists. |
| SOLID | Single responsibility, open/closed, Liskov, interface segregation, dependency inversion. Inject dependencies; avoid giant classes. |
| YAGNI | Don't build it until there is a real need. |
| SoC | Each layer has one job: UI, logic, or data. |

## Self-improving rules
- If the same issue or review comment appears twice, propose an update to this file or the relevant skill/rule. See `LESSONS_LEARNED.md`.

## Project-specific conventions (fill in)
- Language / framework:
- Architecture:
- Branch naming: `type/ticket-short-description`
- Commit format:
- Test command:
- Lint / format command:
- Naming and brand/tone rules:
