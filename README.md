# LabReserve — University Equipment Reservation & Lending System

University mini-project (Web Application Security — USTHB, 2026–2027).

> **Current repository status:** **Phase 1 (PHP / MySQL monolith)** is implemented, including the v2 additions (news slider, student issue reporting, SVG usage charts, and refreshed light/dark UI). **Phase 3 (distributed REST services + JWT)**, the deliberately vulnerable demo copy (`security/vulnerable-lab/`), automated tests, backup/restore scripts, and Apache/Nginx + HTTPS deployment configs are still **`[NOT IMPLEMENTED]`**.

---

## 1. Problem Statement & Goals

University laboratories lend shared equipment (Arduino kits, oscilloscopes, Raspberry Pi kits, training routers). Tracking loans on paper or through informal messages makes it difficult to know what is available, who holds an item, when it is due back, and whether it is damaged.

**LabReserve** centralizes reservation requests, approvals, checkouts, returns, issue reports, announcements, and inventory tracking with server-side role-based access control.

---

## 2. Team & Division of Work

| Member | Full Name | Primary Responsibility |
| --- | --- | --- |
| 1 | `[TO BE COMPLETED]` | Team lead & integration |
| 2 | `[TO BE COMPLETED]` | Module A backend (reservations & loans) |
| 3 | `[TO BE COMPLETED]` | Module B backend (equipment & inventory) |
| 4 | `[TO BE COMPLETED]` | Frontend (HTML/CSS/JS, UI polish) |
| 5 | `[TO BE COMPLETED]` | Security & QA |
| 6 | `[TO BE COMPLETED]` | Distributed architecture & deployment |

---

## 3. Application Modules

The monolith separates domain logic inside `includes/`:

- **Module A — Reservations & Lending** (`includes/reservations.php`, `public/index.php`, `public/manage.php`):
  - Student reservation requests (max 7 days, UTC timestamps).
  - Staff approval, rejection, cancellation, checkout, and return.
  - Manages `reservations` and `loans`.
- **Module B — Equipment & Inventory** (`includes/equipment.php`, `public/catalogue.php`, `public/equipment.php`, `public/inventory.php`):
  - Searchable/filterable catalogue (keyword, category, lab, computed status).
  - Equipment CRUD and laboratory creation.
  - Date-range availability checks (single source of truth).
- **UI Extras — News, Issue Reports & Usage Charts** (`includes/extras.php`):
  - **News slider:** displays up to 5 latest `news` posts and 5 newest non-retired equipment items, with Previous / Next / Pause controls and 5-second auto-advance (respects `prefers-reduced-motion`).
  - **Usage charts:** two top-5 horizontal SVG bar charts (`Most rented material` and `Most active labs`), built with SVG width attributes to comply with the strict CSP (no inline `style=""`).
  - **Issue reporting:** students can report damaged/faulty equipment (`equipment.php?id=...#report`); staff can resolve open reports on `manage.php`.

---

## 4. User Roles & Permissions

All authorization checks are enforced on the server (`require_login()`, `require_role()`, ownership checks in `public/index.php`, `public/equipment.php`, and `includes/reservations.php`).

| Action | Student (`student`) | Manager (`manager`) | Admin (`admin`) |
| --- | :---: | :---: | :---: |
| Sign in / sign out | Yes | Yes | Yes |
| Landing page after login | `index.php` | `manage.php` | `manage.php` |
| Access `index.php` (My reservations) | Yes | No (`403`) | No (`403`) |
| Browse equipment catalogue | Yes (hides `RETIRED`) | Yes | Yes |
| View equipment details | Yes (`404` if `RETIRED`) | Yes | Yes |
| Create reservation requests | Yes | No (`403`) | No (`403`) |
| Cancel own `PENDING` request | Yes | No | No |
| Cancel `APPROVED` booking | No | Yes | Yes |
| Report an equipment issue | Yes | No (`403`) | No (`403`) |
| View & resolve issue reports | No (`403`) | Yes | Yes |
| Manage news slider (`catalogue.php`) | No (`403`) | Yes | No (`403`) |
| View all requests & history (`manage.php`) | No (`403`) | Yes | Yes |
| Approve / reject / checkout / return | No (`403`) | Yes | Yes |
| Add / edit equipment & add labs | No (`403`) | Yes | Yes |
| Manage accounts & roles (`users.php`) | No (`403`) | No (`403`) | Yes |
| View recent security events (`users.php`) | No (`403`) | No (`403`) | Yes |

---

## 5. Database Entities & Relationships

Defined in `database/monolith-schema.sql` (InnoDB, `utf8mb4_unicode_ci`, 8 tables; existing v1 databases can add `news` and `issue_reports` via `database/update-v2.sql`):

| Table | Purpose | Key Relationships |
| --- | --- | --- |
| `users` | Accounts, password hashes, role, `is_active` | 1:N to `reservations` (requester & `reviewed_by`), `loans` (`checked_out_by` & `returned_to`), `issue_reports`, optional 1:N to `security_events` |
| `laboratories` | Physical university labs | 1:N to `equipment` |
| `equipment` | Individual assets (`asset_code` unique), operational `status` (`ACTIVE`, `MAINTENANCE`, `RETIRED`), `item_condition` (`GOOD`, `FAIR`, `DAMAGED`) | N:1 to `laboratories`, 1:N to `reservations` and `issue_reports` |
| `reservations` | Booking requests, UTC dates (`end_at > start_at`), lifecycle status, reviewer fields | N:1 to `users` & `equipment`, optional N:1 to `users` (`reviewed_by`), 1:0..1 to `loans` |
| `loans` | Physical handover and return records | 1:1 unique to `reservations`, N:1 to `users` (`checked_out_by`), optional N:1 to `users` (`returned_to`) |
| `security_events` | Audit trail and login throttling store | Optional N:1 to `users` (`ON DELETE SET NULL`) |
| `news` | Announcements shown in the dashboard slider | Standalone |
| `issue_reports` | Student-submitted equipment issue reports (`OPEN`/`RESOLVED`) | N:1 to `equipment` and `users` |

**Design note:** Operational status (`equipment.status`) is kept separate from date-based availability (`AVAILABLE`, `RESERVED`, `BORROWED`), which is computed dynamically from `reservations`.

---

## 6. Architectures

### Monolithic Architecture (Implemented — Phase 1)
A single PHP application serves the browser UI, runs Modules A, B, and UI extras, and connects to one MySQL database (`labreserve`):

```text
Browser ──► public/*.php ──► includes/app.php (PDO, session, CSRF, headers)
                         ├──► includes/reservations.php (Module A)
                         ├──► includes/equipment.php (Module B)
                         └──► includes/extras.php (news slider, SVG charts)
                                    │
                                    ▼
                             MySQL : labreserve
```

### Distributed Architecture (Planned — Phase 3: `[NOT IMPLEMENTED]`)
Per `LabReserve_Complete_Implementation_Guide.pdf` (pp. 6–7), the system is planned to split into two independent REST services with separate databases:
- **Service A (Reservations & Lending):** owns `users`, `reservations`, `loans`, `security_events`.
- **Service B (Equipment & Inventory):** owns `laboratories`, `equipment`, future `equipment_holds`, `security_events`.
- Authenticated REST JSON calls with **JWT** (signature, `exp`, `aud`, `iss`, roles/scopes) and outage handling (HTTP `503` + compensating release).

---

## 7. Technologies Used

- **Backend:** PHP 8.1+ without frameworks (syntax-checked on PHP 8.3.33), `pdo_mysql`.
- **Database:** MySQL 8 (local version checked: 8.0.46) or MariaDB, InnoDB.
- **Frontend:** HTML5, CSS3 (`public/assets/style.css` — blue/white light theme, black/gold dark theme, sticky glassmorphic pill navbar, sliding active pill, scroll-snap slider, animated SVG bar charts, `prefers-reduced-motion` support), vanilla JavaScript (`public/assets/theme.js`).
- **Dev server:** PHP built-in server (`php -S`) or Apache / XAMPP.

---

## 8. Security Protections

| Risk | Protection in Current Code |
| --- | --- |
| SQL Injection | Native PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) via `q()` in `includes/app.php` |
| XSS | HTML output encoding via `e()` (`htmlspecialchars`, UTF-8) + strict `Content-Security-Policy` header |
| CSRF | Session token (`random_bytes(32)`) checked with `hash_equals()` on every `POST`, plus `SameSite=Lax` cookies |
| Broken Access Control / IDOR | Server-side `require_role()`, student-only reservation/report guards, ownership checks on cancellation |
| Password Storage | `password_hash()` / `password_verify()` with a precomputed static dummy hash for unknown emails |
| Brute Force | Throttling in `public/login.php`: 5 fails per `(ip, email)` or 20 fails per `ip` within 15 minutes |
| Session Security | `use_strict_mode=1`, `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, ID regeneration on login, 30m idle / 8h max lifetime |
| HTTP Headers | `CSP`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store` |
| Error Handling | `display_errors=0`, server-side `error_log()`, generic user error messages |
| Concurrency | InnoDB transactions locking `equipment` first, then `reservations` (`FOR UPDATE`) |

*Full analysis in [submission/security-notebook.md](submission/security-notebook.md).*

---

## 9. Installation & Launch (Clean Environment)

### Prerequisites
- PHP 8.1+ with `pdo_mysql`
- MySQL 8 or MariaDB

### Fresh Install
1. Create the database and user in MySQL:
   ```sql
   CREATE DATABASE labreserve CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'labreserve'@'localhost' IDENTIFIED BY 'change-me';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, INDEX, REFERENCES ON labreserve.* TO 'labreserve'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. Import the full schema (includes all 8 tables):
   ```bash
   mysql -u labreserve -p labreserve < database/monolith-schema.sql
   ```
   *(If upgrading an existing v1 database that only has the original 6 tables, run `mysql -u labreserve -p labreserve < database/update-v2.sql` instead.)*
3. Copy the config template and set your local password (never commit `config.php`):
   ```bash
   cp config.example.php config.php
   ```
4. Seed fictional demo data:
   ```bash
   php database/seed.php
   ```
5. Start the application:
   ```bash
   php -S localhost:8000 -t public
   ```
   Open `http://localhost:8000`. With Apache/XAMPP, point `DocumentRoot` to `public/` only.
6. *Least privilege after setup:* revoke DDL rights so the app user only has `SELECT, INSERT, UPDATE, DELETE`.

### Distributed Architecture (Phase 3)
`[NOT IMPLEMENTED]`

---

## 10. Fictional Demo Accounts

Created by `database/seed.php` (shared demo password: `Demo#Pass2026`, **fictional data only**):

| Email | Name | Role |
| --- | --- | --- |
| `amina@demo.test` | Amina Student | `student` |
| `yacine@demo.test` | Yacine Student | `student` |
| `meriem@demo.test` | Meriem Manager | `manager` |
| `adel@demo.test` | Adel Admin | `admin` |

---

## 11. Business Rules

- Maximum loan duration: **7 days**.
- Stored in **UTC**, displayed in **`Africa/Algiers`**.
- Only `APPROVED`, `CHECKED_OUT`, and `OVERDUE` bookings block dates; currently borrowed items accept no new requests.
- Students cancel only their own `PENDING` requests; staff can cancel `APPROVED` bookings.
- Checkout opens 15 minutes before `start_at` and stays open until `end_at`.
- Damaged returns automatically set `status='MAINTENANCE'` and `item_condition='DAMAGED'`.
- `OVERDUE` status updates on the next page load (`includes/app.php:76`).

---

## 12. Tests

- **Syntax check:** `php -l` passed on all PHP files (including `includes/extras.php`).
- **RBAC live tests:** Verified student/manager/admin login redirects, `403` blocks on `index.php` (for staff), `403` blocks on `manage.php` (for students), and `403` blocks on manual reservation `POST`s (for staff).
- **Still to test `[TO BE TESTED]`:** Full news CRUD flow, issue report & resolution flow, overlap/concurrency tests, XSS/SQLi/CSRF runtime checks, and backup/restore verification.

---

## 13. Backup & Restore

Automated backup scripts are not yet included, and restoration has not yet been tested (`[TO BE TESTED]`):

```bash
# Logical backup (store outside web root)
mysqldump -u labreserve -p --single-transaction --routines --triggers labreserve > backup_labreserve.sql

# Test restore into a separate database
mysql -u labreserve -p -e "CREATE DATABASE labreserve_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u labreserve -p labreserve_restore < backup_labreserve.sql
```

---

## 14. Submission Documentation

- [submission/rapport.md](submission/rapport.md) — Technical report (≤ 8 pages exported)
- [submission/security-notebook.md](submission/security-notebook.md) — Security notebook
- [submission/development-log.md](submission/development-log.md) — Development log
- [submission/demo-plan.md](submission/demo-plan.md) — Video plan (≤ 5 min) & live demo checklist
- [submission/prompts.md](submission/prompts.md) — Session prompt log
