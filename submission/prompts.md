# Prompts Log — LabReserve

**Assistant / Model used in this session:** Gemini Helium (Medium)  
**Date:** 2026-12-28 to 2026-12-29

> **Note:** this file records the exact prompts submitted during this Antigravity session. If teammates used other prompts or LLM tools outside this session, append them in the section at the bottom before final submission (`[TO BE COMPLETED]`).

---

## Session Prompts

### Prompt 1 — Full project analysis & database design
- **Purpose:** Read the entire project, audit `database/monolith-schema.sql` against the PHP code and university PDF spec, analyze business logic (overlap prevention, concurrency, operational status vs. availability), propose an updated MySQL schema and Mermaid ERD, and list required changes without modifying any files first.
- **Outcome:** Produced a 9-phase analysis report (`labreserve_database_analysis.md`) identifying the missing commas in `equipment`, the `status` and `item_condition` vs. `` `condition` `` mismatches, missing `CHECK` constraints/indexes, and minor PHP hardening gaps.

### Prompt 2 — Approval & implementation of schema + PHP fixes
- **User input:** Approved `labreserve_database_analysis.md`.
- **Outcome:** Updated `database/monolith-schema.sql`, `includes/equipment.php`, `includes/reservations.php`, `includes/app.php`, `public/catalogue.php`, `public/equipment.php`, `public/inventory.php`, `public/login.php`, and `public/users.php`. Syntax-checked all 14 PHP files with `php -l` (0 errors) and checked for stale references.
- **Follow-up schema adjustment:** During MySQL 8.0 import, `ON UPDATE CASCADE` conflicted with `CHECK` constraints (Error 3823 involving `reviewed_by` / `fk_reservations_reviewer` / `chk_reservations_review`), so foreign keys were updated to `ON UPDATE RESTRICT` in `database/monolith-schema.sql`.

### Prompt 3 — Final submission package generation (initial French version) bg:yè
- **Purpose:** Audit the actual repository (structure, Git, SQL, seed data, auth, security, tests) and generate `README.md`, `submission/security-notebook.md`, `submission/rapport.md`, `submission/development-log.md`, and `submission/demo-plan.md` honestly without inventing missing features or test results.
- **Outcome:** Created the complete documentation set clearly marking Phase 3 REST/JWT, `security/vulnerable-lab/`, live MySQL tests, and backup/restore tests as `[NON IMPLÉMENTÉ]` / `[À TESTER]`.

### Prompt 4 — Update submission files & add prompts file
- **Exact prompt:** `remake the files in submission and add the prompts file as well`
- **Outcome:** Rewrote `submission/security-notebook.md`, `submission/rapport.md`, `submission/development-log.md`, and `submission/demo-plan.md`, and created this `submission/prompts.md` file.

### Prompt 5 — Website color suggestions
- **Purpose:** Asked to suggest some colors for the whole website.
- **Outcome:** Selected a calm light and dark color palette suitable for a university laboratory reservation system.

---

## Additional Prompts Used by the Team

- `[TO BE COMPLETED — paste any prompts and LLM names/versions used by other team members]`
