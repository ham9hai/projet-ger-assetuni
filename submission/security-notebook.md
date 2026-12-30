# Security Notebook — LabReserve

This notebook documents our security analysis **based strictly on the actual source code** in this repository (`public/`, `includes/`, `database/`).

> **Important note:** there is no deliberately vulnerable copy (`security/vulnerable-lab/`) in this repository (`[NOT IMPLEMENTED]`). The before-and-after demonstrations required by the assignment must be reproduced in an isolated local folder/branch before the final presentation. We do not claim to have discovered and fixed vulnerabilities that were not present in the code we audited.

---

## 1. SQL Injection (SQLi)

1. **Vulnerability name:** SQL injection in login and equipment catalogue filtering.
2. **Risk and context:** Concatenating user inputs (`email`, search box `s`, filters `category`/`lab`/`status`) directly into SQL queries would allow attackers to bypass authentication or dump database tables.
3. **Demonstration / reproduction procedure:** `[NOT IMPLEMENTED — no vulnerable copy in repository]`. On the current code, try entering `' OR '1'='1` into `public/login.php` (email field) or `public/catalogue.php` (search field `s`).
4. **Observations and actual results:** Not executed dynamically against MySQL during this audit (`[TO BE TESTED]`). Static inspection confirms no user input is concatenated into SQL query strings.
5. **Technical analysis:** All queries go through `q()` (`includes/app.php:18`) with `PDO::ATTR_EMULATE_PREPARES => false` (`includes/app.php:14`). In `public/catalogue.php:7-10`, filter column names come from a hard-coded whitelist (`category`, `lab_id`), and `LIKE` wildcards are escaped with `addcslashes(..., '%_\\')`.
6. **Correction implemented:** Native PDO prepared statements with bound positional parameters (`?`).
7. **Justification:** Keeps SQL syntax strictly separated from user-supplied data, including dynamic search filters.
8. **Tests after correction:** `[TO BE TESTED]` — confirm `' OR '1'='1` and `%` are treated as literal text on `login.php` and `catalogue.php`.
9. **References:** OWASP SQL Injection Prevention Cheat Sheet.

---

## 2. Cross-Site Scripting (XSS)

1. **Vulnerability name:** Stored and reflected XSS in text fields (`purpose`, `name`, `description`, `s`).
2. **Risk and context:** A student submitting HTML/JavaScript in `purpose` (`public/equipment.php:24`) could execute a script in a manager's browser on `public/manage.php:16`.
3. **Demonstration / reproduction procedure:** `[NOT IMPLEMENTED — no vulnerable copy in repository]`. On the current code, submit `<script>alert(1)</script>` in `purpose` or in the `catalogue.php` search box `s`.
4. **Observations and actual results:** `[TO BE TESTED]` in a browser.
5. **Technical analysis:** Output is HTML-escaped via `e()` (`htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, `includes/app.php:19`) across all pages (`catalogue.php`, `equipment.php`, `index.php`, `manage.php`, `inventory.php`, `users.php`, `layout.php`). As defense in depth, `Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'` (`includes/app.php:63`) blocks inline scripts.
6. **Correction implemented:** Context-appropriate HTML output encoding plus strict CSP header.
7. **Justification:** Prevents browsers from interpreting user data as markup or scripts and limits impact even if an escape were ever missed.
8. **Tests after correction:** `[TO BE TESTED]` — confirm `<script>alert(1)</script>` renders as plain text with no alert popup.
9. **References:** OWASP Cross-Site Scripting Prevention Cheat Sheet.

---

## 3. Cross-Site Request Forgery (CSRF)

1. **Vulnerability name:** CSRF on state-changing actions (cancel, approve, reject, checkout, return, account changes).
2. **Risk and context:** A malicious external page could trick a signed-in manager's browser into sending a `POST` request to `manage.php` or `users.php`.
3. **Demonstration / reproduction procedure:** While authenticated, submit a `POST` request to `public/index.php` or `public/manage.php` without the `csrf` field or with an invalid value.
4. **Observations and actual results:** `[TO BE TESTED]` at runtime.
5. **Technical analysis:** `includes/app.php:72-75` generates a random session token (`bin2hex(random_bytes(32))`), embeds it in every form via `csrf()`, and validates it with `hash_equals()` on every `POST`. Session cookies set `SameSite=Lax` (`includes/app.php:61`). Invalid requests log `CSRF / DENIED` to `security_events` and return HTTP `403`.
6. **Correction implemented:** Server-verified synchronizer CSRF token + `SameSite=Lax` cookie + CSP `form-action 'self'`.
7. **Justification:** A third-party site cannot read the session token or forge a valid `POST`.
8. **Tests after correction:** `[TO BE TESTED]` — confirm HTTP `403` and a `CSRF` row in `security_events`.
9. **References:** OWASP Cross-Site Request Forgery Prevention Cheat Sheet.

---

## 4. Broken Access Control / IDOR

1. **Vulnerability name:** Privilege escalation and cross-user reservation access (IDOR).
2. **Risk and context:** A student could try opening `manage.php`, `inventory.php`, or `users.php`, or alter the hidden `id` field in the cancel form on `index.php` to cancel another student's reservation.
3. **Demonstration / reproduction procedure:**
   - Signed in as `student` (`amina@demo.test`), navigate to `/manage.php`, `/inventory.php`, and `/users.php`.
   - Signed in as `student`, send a `POST` to `/index.php` with `action=cancel` and an `id` belonging to `yacine@demo.test`.
4. **Observations and actual results:** `[TO BE TESTED]` at runtime.
5. **Technical analysis:**
   - `manage.php:5` and `inventory.php:5` call `require_role('manager', 'admin')`.
   - `users.php:5` calls `require_role('admin')`.
   - `index.php:9` explicitly checks `SELECT 1 FROM reservations WHERE id=? AND user_id=?` before calling `reservation_action()`, otherwise calls `deny(404)`.
   - `includes/reservations.php:44,48` re-checks role and ownership in the business layer.
6. **Correction implemented:** Server-side RBAC and per-object ownership checks on every endpoint and action handler.
7. **Justification:** Hiding buttons in HTML is not security; authorization must always be enforced on the server.
8. **Tests after correction:** `[TO BE TESTED]` — confirm HTTP `403`/`404` responses and `DENIED` entries in `security_events`.
9. **References:** OWASP Access Control Cheat Sheet, OWASP IDOR Prevention.

---

## 5. Authentication, Password Storage & Code-Hardening Findings

1. **Vulnerability / finding:** Minor authentication, action-validation, and error-handling weaknesses spotted during static code review.
2. **Risk and context:**
   - In the original `public/login.php:15`, `password_hash('dummy', PASSWORD_DEFAULT)` was recomputed on every unknown email attempt (unnecessary CPU load and slight timing difference).
   - In the original `public/users.php:8`, `$action` was not strictly checked against `['create','toggle','role']`, so an unknown action fell through to `UPDATE users SET role=?`.
   - In the original `includes/app.php:52`, catching any SQLSTATE `23000` displayed "That name, email or asset code already exists", hiding foreign-key or `CHECK` constraint failures.
3. **Actual corrections applied in this repository:**
   - `public/login.php:15-16`: replaced runtime dummy hashing with a precomputed static dummy bcrypt hash.
   - `public/users.php:8`: added strict `in_array($action, ['create','toggle','role'], true)` check.
   - `includes/app.php:52`: narrowed duplicate-entry handling to MySQL driver error code `1062`.
4. **Remaining observations (not yet changed):**
   - `includes/app.php:76` executes `UPDATE reservations SET status='OVERDUE'` on every HTTP request, including unauthenticated GETs.
   - `public/login.php:21` stores attempted email addresses in `security_events.detail` (needed for per-account throttling, acceptable for fictional data only).
   - Throttling relies on `$_SERVER['REMOTE_ADDR']`, which would need proxy configuration if deployed behind a reverse proxy.
   - In `public/catalogue.php:7,30`, only `manager` can add/edit/delete `news` entries (`admin` receives `403`), and `news` / `issue_reports` actions do not yet write entries to `security_events`.
5. **Tests after correction:** `php -l` passed on all 14 PHP files; dynamic tests `[TO BE TESTED]`.
6. **References:** OWASP Authentication Cheat Sheet, OWASP Session Management Cheat Sheet, PHP Manual `password_hash()`.

---

## 6. REST API & JWT Security (Phase 3)

**Status:** `[NOT IMPLEMENTED]`. No REST endpoints or JWT validation exist in this repository yet. The required JWT checks (signature, `exp`, `aud`, `iss`, roles/scopes) and service-to-service authentication are specified in `LabReserve_Complete_Implementation_Guide.pdf` (p. 6).
