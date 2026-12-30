# Technical Report — LabReserve

**Project:** LabReserve — University Equipment Reservation & Lending System  
**Course:** Web Application Security Mini-Project — USTHB (2026–2027)  
**Team:** `[TO BE COMPLETED — 6 members]`  
**Length target:** Designed to fit well within 8 pages when exported to PDF.

---

## 1. Introduction and Objectives

University laboratories lend shared equipment (Arduino kits, oscilloscopes, Raspberry Pi kits, training routers) that is often tracked manually on paper or through informal messages. That leads to double bookings, unclear ownership, overdue returns, and lost maintenance status.

**LabReserve** centralizes reservation requests, approvals, checkouts, returns, and inventory tracking across two planned phases:
1. A **PHP / MySQL monolithic application** split into two logical modules (Phase 1 — **implemented in this repository**).
2. A **distributed REST architecture** with two independent services and JWT validation (Phase 3 — **`[NOT IMPLEMENTED]`**).

---

## 2. Architectural Choices and Justification

### Technology Stack
- **PHP 8.1+ without a framework** (syntax-checked on PHP 8.3.33): keeps every security-critical layer transparent (prepared statements, sessions, CSRF, RBAC) with zero hidden abstractions.
- **MySQL 8 (InnoDB, `utf8mb4_unicode_ci`)**: supports ACID transactions, row-level locking, foreign keys, and `CHECK` constraints (available since MySQL 8.0.16).
- **Vanilla HTML / CSS / JS**: lightweight, accessible, responsive UI with light/dark theme switching and no heavy frontend dependencies.

### Two-Module Boundary
- **Module A (`includes/reservations.php`)**: reservation lifecycle (`PENDING`, `APPROVED`, `REJECTED`, `CANCELLED`, `CHECKED_OUT`, `RETURNED`, `OVERDUE`) and `loans`.
- **Module B (`includes/equipment.php`)**: laboratories, physical equipment, condition, and date-range availability checks.

Module A never assumes an item is free on its own: it always calls Module B (`equipment_find()`, `equipment_assert_free()`). This makes the later Phase 3 split straightforward.

---

## 3. Monolithic Architecture (Implemented)

- `public/`: HTTP entry points (`login.php`, `logout.php`, `index.php`, `catalogue.php`, `equipment.php`, `manage.php`, `inventory.php`, `users.php`) and static assets (`assets/`).
- `includes/`: shared bootstrap/security helpers (`app.php`), layout (`layout.php`), Module A (`reservations.php`), and Module B (`equipment.php`).
- `database/`: relational schema (`monolith-schema.sql`) and CLI seed script (`seed.php`).

### Database Schema (8 Tables)
1. `users` — accounts, password hashes, role (`student`, `manager`, `admin`), `is_active`.
2. `laboratories` — unique lab name, location, description.
3. `equipment` — unique `asset_code`, lab reference, **operational status only** (`ACTIVE`, `MAINTENANCE`, `RETIRED`), and `item_condition` (`GOOD`, `FAIR`, `DAMAGED`).
4. `reservations` — requester, asset, UTC range (`end_at > start_at`), purpose, status, reviewer fields (`reviewed_by`, `reviewed_at`).
5. `loans` — 1:1 unique link to `reservations`, storing handover/return staff, timestamps, return condition, and notes.
6. `security_events` — audit trail and login-throttling counter.
7. `news` — announcements displayed in the dashboard slider (added via `database/update-v2.sql` and included in `monolith-schema.sql`).
8. `issue_reports` — student-submitted equipment issue reports (`OPEN`/`RESOLVED`) managed by staff on `manage.php`.

### Key Decisions: Separating Status & CSP-Safe UI Enhancements
Rather than storing derived values (`RESERVED`, `BORROWED`) inside `equipment.status` — which can drift out of sync with `reservations` — `equipment.status` only tracks operational state (`ACTIVE`, `MAINTENANCE`, `RETIRED`). Display availability (`AVAILABLE`, `RESERVED`, `BORROWED`) is **computed dynamically** from `reservations`. The v2 UI additions (`includes/extras.php`: news slider and top-5 SVG bar charts for most rented material and most active labs) use SVG `<rect width="...%">` attributes instead of inline `style=""` attributes so the strict CSP header remains intact.

### Concurrency and Overlap Prevention
MySQL does not support PostgreSQL-style `EXCLUDE USING gist` range constraints. To prevent double bookings under concurrent approvals, `includes/reservations.php:26,38-39` starts a transaction and locks the parent `equipment` row first (`SELECT ... FOR UPDATE`), then locks the `reservations` row, using the half-open overlap test `start_at < :end AND end_at > :start`.

---

## 4. Transition to the Distributed Architecture (`[NOT IMPLEMENTED]`)

Phase 3 is not yet implemented in this repository. The planned split follows the existing Module A / Module B boundary:
- **Service A (Reservation & Lending):** will own `users`, `reservations`, `loans`, and its own `security_events`.
- **Service B (Equipment & Inventory):** will own `laboratories`, `equipment`, its own `security_events`, and a new `equipment_holds` table to store time-bounded holds atomically.

Cross-database foreign keys are removed: `reservations.equipment_id` becomes a logical ID validated against Service B's REST API.

---

## 5. Inter-Service Communication and Data Consistency (Phase 3 Target)

Per `LabReserve_Complete_Implementation_Guide.pdf` (pp. 6–7):
- Services communicate over authenticated REST JSON APIs using **JWT** (validating signature, `exp`, `aud`, `iss`, and roles/scopes).
- On reservation creation/approval, Service A calls Service B (`POST /api/internal/reservations/hold`).
- If Service B is unreachable, Service A returns HTTP `503` without claiming success. If local persistence in A fails after B places a hold, A triggers a compensating release (`POST /api/internal/reservations/{id}/release`).

---

## 6. Development Difficulties and Resolutions

Every issue below comes directly from the actual repository files.

### 6.1 MySQL Error 3823 (`reviewed_by` and `chk_reservations_review`)
- **What we tried to do:** enforce both referential integrity (`fk_reservations_reviewer` on `reviewed_by`) and review consistency (`CHECK ((reviewed_by IS NULL) = (reviewed_at IS NULL))`) inside `reservations`.
- **Exact error:** `ERROR 3823 (HY000)` on `reviewed_by`, involving the foreign key and the `chk_reservations_review` `CHECK` constraint.
- **Why MySQL rejected it:** in MySQL 8.0, any column referenced in a `CHECK` constraint cannot also participate in a foreign key with a modifying referential action (`ON UPDATE CASCADE` or `ON DELETE SET NULL`). Our initial draft schema used `ON UPDATE CASCADE` on the foreign keys.
- **Change made:** updated all foreign key `ON UPDATE` clauses in `database/monolith-schema.sql` (`lines 34, 54, 57, 60, 80, 83, 86, 107`) to `ON UPDATE RESTRICT` (and `ON DELETE RESTRICT`, keeping `ON DELETE SET NULL` only on `security_events.actor_user_id`, which is not in any `CHECK` constraint).
- **Verification:** inspected the final SQL schema to confirm no `CHECK`-referenced column uses `CASCADE` or `SET NULL`. *(Clean live import test on MySQL 8.0 `[TO BE TESTED]`.)*

### 6.2 Initial Schema vs. PHP Code Mismatches
- **Original problems:**
  - Two missing trailing commas in `CREATE TABLE equipment` prevented the SQL file from parsing.
  - SQL defined `equipment.status` as `ENUM('ACTIVE','MAINTENANCE','RETIRED')`, while PHP and CSS expected `AVAILABLE`, `RESERVED`, `BORROWED`, `MAINTENANCE`, `RETIRED`.
  - SQL used `item_condition` (avoiding the MySQL 8 reserved keyword `CONDITION`), while PHP queried `` `condition` `` and submitted free-text values (`'Good'`, `'Damaged'`).
- **Solution:** fixed the SQL syntax and updated `includes/equipment.php`, `includes/reservations.php`, `public/catalogue.php`, `public/equipment.php`, and `public/inventory.php` to use `item_condition` (controlled `GOOD`/`FAIR`/`DAMAGED` select) and derived `display_status` instead of `equipment_sync()`.
- **Verification:** `php -l` passed on all 14 PHP files; grep confirmed zero remaining references to `` `condition` `` or `equipment_sync`.

### 6.3 Overly Broad PDO Catch and Unvalidated User Action
- **Original problems:** `includes/app.php` caught every SQLSTATE `23000` as a duplicate-entry message, `public/login.php` recomputed a bcrypt dummy hash on every unknown email, and `public/users.php` did not strictly validate `$action`.
- **Solution:** restricted the catch to MySQL error code `1062`, used a precomputed dummy hash constant, and validated `$action` against `['create','toggle','role']`.

---

## 7. Security Considerations and Testing

Core Phase 1 defenses are built into the monolith: prepared PDO queries, HTML escaping (`e()`) + CSP, CSRF tokens (`hash_equals()`), server-side RBAC/IDOR checks, `password_hash()`/`password_verify()`, login throttling, and hardened sessions.

Detailed findings are documented in [security-notebook.md](security-notebook.md). **Note:** only static verification (`php -l` and code review) has been run so far; full dynamic tests against MySQL and before/after vulnerability demos remain **`[TO BE TESTED]`** / **`[NOT IMPLEMENTED]`**.

---

## 8. Limitations and Future Improvements

1. **Distributed Phase 3 services:** build `services/reservation-service/` and `services/equipment-service/` with REST, JWT, and `503` outage handling.
2. **Isolated vulnerable lab:** create `security/vulnerable-lab/` (local only, never deployed) for reproducible before/after demonstrations.
3. **Deployment & backup proof:** add Apache/Nginx + HTTPS (local CA) config, backup scripts, and record a real restore test.
4. **Automated tests:** add tests covering status transitions, concurrent approval locking, and access control.
5. **Minor monolith cleanups:** move the `OVERDUE` update out of every unauthenticated request (`includes/app.php:76`), add a `description` field for laboratories in `inventory.php`, and consider adding `FAIR` to `loans.return_condition`.
6. **Git repository:** initialize/connect the team Git repository to track attributable commits from all 6 members.

---

## 9. Conclusion

Phase 1 of LabReserve provides a clean, security-minded PHP/MySQL monolith with a consistent MySQL 8 schema and clear module boundaries. The key structural issues discovered during review (MySQL Error 3823, separated operational vs. availability status, and `item_condition` alignment) are fixed and syntax-verified. The next priorities before submission are live MySQL testing, a verified backup/restore test, the isolated vulnerable demo copy, and Phase 3 implementation.
