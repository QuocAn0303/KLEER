# Lessons Learned (living rule log)

When an issue happens more than once, add a rule here and copy it into `AGENTS.md` or the relevant skill.

| # | Lesson | Problem | Rule / recovery |
|---|---|---|---|
| 01 | Design the whole flow before you prompt | Gaps in the design become gaps in the code | Design full flow, list every edge case + expected output, give design to agent before code, split into smaller work |
| 02 | AI over-explains workarounds in comments | Long comments buried the code | Review every comment before merging. Comments max 50 words, excluding function signatures |
| 03 | (add yours) | | |
| 04 | Fast code is not finished code | More generated code = higher chance something fails | Keep each PR small enough to review. If an issue repeats, update the skill or rule |

## New entries
Date | What happened | Rule added
--- | --- | ---
