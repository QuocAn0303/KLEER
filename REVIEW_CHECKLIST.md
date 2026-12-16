# Review Checklist for AI Output

AI output looks done before it is right. Common traps:
- **Hallucinated APIs**: methods, packages, or versions that don't exist
- **Confident but wrong**: compiles but breaks the business rule
- **Ignores your standards**: architecture, naming, tone
- **Missing edge cases**: skips errors, empty states, security, secrets

## Three questions

### 1. Is it true?
- [ ] I ran it
- [ ] Checked against official docs
- [ ] Every package, method, and version actually exists

### 2. Is it ours?
- [ ] Matches company architecture
- [ ] Follows conventions
- [ ] Matches brand and tone

### 3. Is it safe to ship?
- [ ] Tests pass
- [ ] Edge cases covered
- [ ] No secrets or private data leaked

## Principle review
| Principle | What AI tends to do | What to check |
|---|---|---|
| KISS | Adds wrappers and layers nobody asked for | Is this the simplest version that works? |
| DRY | Re-creates helpers that already exist | Did it reuse what we already have? |
| SOLID | Hard-codes dependencies, grows giant classes | Does each class have one reason to change? |
| YAGNI | Builds options and configs "for the future" | Do we need this today? |
| SoC | Mixes business rules into the UI layer | Is each layer doing only its own job? |

## Other checks
- [ ] Every comment reviewed (max 50 words, no over-explained workarounds)
- [ ] PR is small enough to review properly
- [ ] CI gates pass: format, analyze, diff coverage

## Rule
Same review comment twice? Make it a rule for the agent (add to `AGENTS.md`).
