# Design Template: complete BEFORE prompting the agent

> System design matters more now, not less. AI builds what you describe, so gaps in the design become gaps in the code.

## 1. Goal
What problem does this solve? Who is the user?

## 2. Acceptance criteria
- [ ]
- [ ]

## 3. Out of scope
-

## 4. Full flow (user interaction → system behaviour)
1. User does:
2. UI shows:
3. Logic runs:
4. Data read/written:
5. Result shown:

## 5. Edge cases and expected output
| Case | Expected output |
|---|---|
| Empty state | |
| Network/API error | |
| Invalid input | |
| Permission / auth failure | |
| Duplicate / concurrent action | |
| Security / secrets | |

## 6. Affected layers and files
- UI:
- Logic:
- Data:
- Existing helpers to reuse:

## 7. Task breakdown (if too large)
Break into smaller pieces, each reviewable as one small PR.
1.
2.
3.

## 8. Handoff prompt to agent
"Implement task N from this design. Follow AGENTS.md. Stop at Plan for my approval before writing code."
