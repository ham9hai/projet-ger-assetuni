# Video Plan & Live Demo Checklist — LabReserve

> **Target maximum duration: 5 min 00 s.**  
> Items marked **`[NOT IMPLEMENTED]`** or **`[TO BE TESTED]`** must be completed before recording so nothing is faked.

---

## 1. Five-Minute Video Plan

| Timestamp | Length | Section | On-screen actions | Narration (key points) |
| --- | :---: | --- | --- | --- |
| `0:00 – 0:30` | 30 s | Introduction | Title slide + `public/login.php` | Introduce LabReserve, the problem of manual lab lending, and the 6-person team (`[TO BE COMPLETED]`). |
| `0:30 – 1:35` | 65 s | Core workflow & UI | Sign in as `amina@demo.test` → show news slider & SVG usage charts → filter catalogue → request `ARD-001` & report an issue → sign in as `meriem@demo.test` → resolve issue, approve, checkout, return (`DAMAGED` or `GOOD`) | Explain separated operational status (`ACTIVE`/`MAINTENANCE`/`RETIRED`) vs. computed availability (`AVAILABLE`/`RESERVED`/`BORROWED`), the 7-day cap, CSP-safe SVG charts, and automatic maintenance on damaged return. |
| `1:35 – 2:10` | 35 s | Roles & permissions | Student opens `/manage.php` (`403`) and tries cancelling another user's `id`; sign in as `adel@demo.test` on `users.php` | Highlight server-side RBAC, ownership checks, role management, and the `security_events` table. |
| `2:10 – 2:45` | 35 s | Monolith & database | ERD diagram + quick look at `database/monolith-schema.sql` and `includes/` | Explain Module A / Module B separation, `FOR UPDATE` locking, and the MySQL Error 3823 fix (`ON UPDATE RESTRICT`). |
| `2:45 – 3:55` | 70 s | Security (before / after) | `[NOT IMPLEMENTED: build security/vulnerable-lab/]` — SQLi, XSS, CSRF, IDOR on isolated local copy, then fixed app | Show each root cause and defense: prepared statements, `e()` + CSP, CSRF `hash_equals()`, and server-side ownership checks. |
| `3:55 – 4:30` | 35 s | Distributed architecture | `[NOT IMPLEMENTED]` — Service A / Service B, REST + JWT, Service B outage returning `503` | Explain separate databases, JWT validation (`exp`, `aud`, signature), and failure handling. |
| `4:30 – 5:00` | 30 s | Deployment & backup | `[TO BE TESTED]` — server/HTTPS overview + `mysqldump` and restore into `labreserve_restore` | Close with proof that the backup was restored and checked. |

---

## 2. In-Person Demonstration Checklist

- [ ] **Application starts cleanly** (`php -S localhost:8000 -t public`, or Apache/XAMPP with `DocumentRoot` set to `public/`).
- [ ] **Database schema imported cleanly** (`database/monolith-schema.sql` runs with zero errors, including no Error 3823).
- [ ] **Fictional seed data loaded** via `php database/seed.php` (4 users, 2 labs, 5 equipment items).
- [ ] **All demo accounts work:** `amina@demo.test` (student), `yacine@demo.test` (student), `meriem@demo.test` (manager), `adel@demo.test` (admin).
- [ ] **Permissions verified:** student gets `403` on `manage.php`, `inventory.php`, `users.php`; cannot cancel another student's booking.
- [ ] **Overlap protection verified:** a second request overlapping an `APPROVED` or `CHECKED_OUT` booking is rejected.
- [ ] **Throttling & CSRF verified:** blocked after repeated wrong passwords on `login.php`; `POST` without valid CSRF token returns `403`.
- [ ] **Distributed architecture (Phase 3):** `[NOT IMPLEMENTED]` — Services A and B running, separate DBs, JWT validated, outage tested.
- [ ] **Before/after security demos:** `[NOT IMPLEMENTED]` — isolated local vulnerable copy ready (never deployed).
- [ ] **Backup created** using `mysqldump` outside the web root.
- [ ] **Backup restore verified** into a separate database (`labreserve_restore`) — do not claim success until actually tested.
- [ ] **No secrets committed** (`config.php` ignored by `.gitignore`, fictional data only).
