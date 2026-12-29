# Development Log — LabReserve

> **Transparency note:** there is no `.git` history in this workspace. The entries below are **reconstructed** from the actual repository code, SQL schema, and verified fixes — they are not a fabricated transcript of past conversations.

---

## Entry 1 — Why did MySQL reject `reviewed_by` with Error 3823?
*(Confirmed technical fact from the current schema)*

- **Context:** while defining `reservations` in `database/monolith-schema.sql`, we wanted both a foreign key to `users(id)` on `reviewed_by` and a `CHECK ((reviewed_by IS NULL) = (reviewed_at IS NULL))` constraint to prevent half-filled review fields.
- **Investigation:** MySQL 8.0 raises `ERROR 3823 (HY000)` when a column used inside a `CHECK` constraint belongs to a foreign key with a modifying referential action (`ON UPDATE CASCADE` or `ON DELETE SET NULL`).
- **Conclusion / Solution:** changing the foreign keys to `ON UPDATE RESTRICT` (and `ON DELETE RESTRICT`) in `database/monolith-schema.sql` lets us keep **both** the foreign key and the `CHECK` constraint.

---

## Entry 2 — How do we avoid MySQL 8's reserved keyword `CONDITION`?
*(Confirmed technical fact)*

- **Context:** the implementation guide suggested a `condition` column on `equipment`. The SQL schema used `item_condition`, while PHP queried `` `condition` ``.
- **Investigation:** `CONDITION` is a reserved keyword in MySQL 8.0, requiring backticks in every query and risking subtle syntax bugs.
- **Conclusion / Solution:** keep `item_condition ENUM('GOOD','FAIR','DAMAGED')` in MySQL and update all PHP queries and forms (`inventory.php`, `catalogue.php`, `equipment.php`, `includes/reservations.php`).

---

## Entry 3 — Should `AVAILABLE`, `RESERVED`, and `BORROWED` live in `equipment.status`?
*(Confirmed architectural decision)*

- **Context:** the original `includes/equipment.php` used `equipment_sync()` to overwrite `equipment.status` after reservation changes.
- **Investigation:** storing derived availability in `equipment.status` risks drifting out of sync with `reservations`, and in Phase 3 Service B should not rely on a stale cached string.
- **Conclusion / Solution:** store only operational status (`ACTIVE`, `MAINTENANCE`, `RETIRED`) in `equipment.status` and compute `AVAILABLE`/`RESERVED`/`BORROWED` dynamically from `reservations`.

---

## Entry 4 — What happens if two managers approve the same dates at the same time?
*(Illustrative example grounded in current code)*

- **Context:** running `SELECT COUNT(*)` followed by `UPDATE` without locking leaves a race window between two simultaneous approvals.
- **Investigation:** `includes/reservations.php:26,38-39` runs inside a transaction and always locks the parent `equipment` row (`FOR UPDATE`) before locking the `reservations` row.
- **Conclusion:** consistent lock ordering (`equipment` → `reservations`) serializes competing requests and prevents deadlocks. Live concurrency test remains `[TO BE TESTED]`.

---

## Entry 5 — Can a student cancel someone else's reservation by editing `id`?
*(Illustrative example grounded in current code)*

- **Context:** the cancel button on `public/index.php` posts a hidden `id` input that a user can alter in browser DevTools.
- **Investigation:** `public/index.php:9` runs `SELECT 1 FROM reservations WHERE id=? AND user_id=?` before calling `reservation_action()`, and `includes/reservations.php:44` checks ownership again.
- **Conclusion:** cross-user cancellation attempts are rejected (`404`/`403`) and logged in `security_events`. Runtime test remains `[TO BE TESTED]`.

---

## Entry 6 — Why does login return the same message and throttle repeated failures?
*(Confirmed technical fact)*

- **Context:** `public/login.php` should not leak which emails exist or allow brute-force password guessing.
- **Investigation:** the code always shows a generic error, locks after 5 failures per `(ip, email)` or 20 per `ip` within 15 minutes, and calls `password_verify()` against a dummy hash for unknown accounts.
- **Fix applied:** replaced runtime `password_hash('dummy', ...)` with a precomputed static dummy hash to avoid wasted CPU on every unknown email.

---

## Entry 7 — How will Service A and Service B communicate in Phase 3?
*(Reconstructed design note from the guide — `[NOT IMPLEMENTED]`)*

- **Context:** separate MySQL databases in Phase 3 forbid cross-database foreign keys or direct SQL joins.
- **Conclusion:** Service A must call Service B over authenticated REST JSON endpoints using JWT (`exp`, `aud`, `iss`, signature), return HTTP `503` if B is unavailable, and send a compensating `release` call if local saving fails after a successful `hold`.

---

## Entry 8 — How do we verify that a database backup actually restores?
*(Planned verification — `[TO BE TESTED]`)*

- **Context:** running `mysqldump` alone does not prove recoverability.
- **Procedure:** dump `labreserve` to `backup_labreserve.sql`, create a separate test database `labreserve_restore`, import the dump, compare row counts across all 6 tables, and verify the app works against it.
