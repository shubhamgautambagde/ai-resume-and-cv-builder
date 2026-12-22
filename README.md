# ResumeForge — AI Resume & CV Builder

A self-contained resume/CV builder built with the mandatory stack only:

- **Core PHP 8+ (no framework)**, **MySQL 8 / MariaDB (InnoDB, utf8mb4, PDO prepared statements)**
- Semantic **HTML5**, native **CSS3**, vanilla **ES6+ JavaScript**
- No Laravel/Symfony, no React/Vue, no Bootstrap/Tailwind, no Composer, no npm.

The application implements the full brief: public site, authentication/RBAC, resume wizard,
fact editors, local wording suggestions, job-description matching, three layouts, print/PDF
preview, version snapshots, private share links, plan quotas, admin area and a locked installer.

> Production note: this tree includes working server-side enforcement and tests, but it has
> not had an independent security audit, a real payment provider or a production SMTP
> deployment. See [Known limitations](#known-limitations) before going live.

---

## 1. Feature map (brief §3 / §8)

| Module | Implementation | Key files |
|---|---|---|
| Public landing, features, pricing, FAQ, contact, privacy, terms, sitemap, robots | Server-rendered pages; legal pages are clearly owner-review placeholders | `app/Controllers/PublicController.php`, `app/Views/public/*` |
| Registration, login/logout, password reset, session security | `password_hash`, session rotation on login, CSRF, rate limiting | `app/Controllers/AuthController.php`, `app/Core/Auth.php`, `app/Core/Session.php`, `app/Services/PasswordResetService.php` |
| Resume wizard + guest draft | Multi-step wizard; anonymous draft kept in session; converted on register | `app/Controllers/ResumeController.php` (`wizard`, `saveGuestDraft`), `app/Views/app/wizard.php` |
| Basics, work history, education, skills, custom sections editors | JSON API with PDO inserts, validation and ownership checks | `app/Models/ResumeRepository.php`, `app/Controllers/ResumeController.php` |
| AI bullet / summary / skill suggestions | Local template engine from real inputs; optional OpenAI-compatible cURL provider; suggestions stay `pending` until explicitly accepted; rejected wording never appears | `app/Services/SuggestionService.php`, `app/Models/SuggestionRepository.php` |
| Job-description matching | Local keyword-overlap score (0–100) plus matched/missing keywords; labeled **not an ATS ranking** | `app/Services/MatcherService.php` |
| Layouts: `one_column`, `classic`, `modern` | Layout selected per resume; Free allows `one_column`; Pro unlocks the rest | `app/Views/partials/resume-render.php`, `app/Services/PlanService.php` |
| Print / PDF-ready preview | Dedicated print layout + `public/assets/css/print.css`; browser print-to-PDF | `app/Controllers/ResumeController.php` (`printView`), `app/Views/layouts/print.php` |
| Version history | JSON snapshots; transactional restore with an automatic safety snapshot; plan-limit pruning | `app/Services/VersionService.php` |
| Private share links | 24-character random token issued once; SHA-256 hash stored; expiry, revocation, view count; archived/invalid tokens resolve to nothing | `app/Services/ShareService.php`, `app/Models/ShareRepository.php`, `app/Controllers/ShareController.php` |
| Cover letters (Pro) | Server-gated generator from resume facts and optional matched job target | `app/Controllers/ResumeController.php` (`generateCoverLetter`), `database/migrations/002_add_cover_letters.sql` |
| Plans, quotas, usage history | Free/Pro seeded limits enforced server-side on pages, API and services; usage events recorded | `app/Services/PlanService.php`, `database/seeds/bootstrap_seed.sql` |
| Billing state | Plan comparison page; checkout refuses with a clear "not configured" state — no fake payment success | `app/Controllers/BillingController.php`, `app/Views/app/billing.php` |
| Admin area | Dashboard, user role/status management, audit log, settings, metadata-only resume overview | `app/Controllers/AdminController.php`, `app/Views/admin/*` |
| Scheduled cleanup | Idempotent cron script: expired shares, stale reset tokens, old rejected suggestions, stalled queue rows | `scripts/cron/cleanup.php` |

---

## 2. Requirements

### Server

- PHP **8.3+ recommended**; code was also verified on PHP 8.1.2 and uses no 8.2+/8.3-only syntax.
  Required extensions: `pdo_mysql`, `curl`, `mbstring`, `json`, `fileinfo`, `openssl`;
  optional: `gd`, `xml`.
- MySQL 8+ or MariaDB 10.6+; InnoDB; `utf8mb4` / `utf8mb4_unicode_ci`.
- A web server with `public/` as the document root (Apache `.htaccess` included; NETA/nginx
  rewrite rules in §6), or the PHP built-in server for local development only.
- CLI PHP for the installer, tests and cron (same runtime as the web user).

### Manual database preparation (least privilege)

```sql
CREATE DATABASE resume_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'resume'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT ALL PRIVILEGES ON resume_builder.* TO 'resume'@'localhost';
FLUSH PRIVILEGES;
```

The application never drops or wipes an existing database: the schema uses
`CREATE TABLE IF NOT EXISTS`, seeds use upserts/`INSERT IGNORE`, and migrations are forward-only.

---

## 3. Quick start (local verification)

From the project root:

```bash
# 1. Install dependencies (none required — no Composer/npm) and verify PHP
php -v
bash tests/lint.sh

# 2. Configure database credentials and create the administrator (CLI installer)
php install/cli_install.php \
  --db-host=127.0.0.1 --db-port=3306 \
  --db-name=resume_builder --db-user=resume --db-pass='choose-a-strong-password' \
  --admin-email=admin@example.test --admin-password='AdminStrongPass123!'

# 3. Start the development server (document root = public/)
php -S 0.0.0.0:8000 -t public public/index.php

# 4. Open http://127.0.0.1:8000/login and sign in with the administrator account.
```

Optional fictional demo data (never use as real personal data):

```bash
php install/cli_install.php --db-host=127.0.0.1 --db-name=resume_builder \
  --db-user=resume --db-pass='...' --admin-email=admin@example.test \
  --admin-password='AdminStrongPass123!' --demo
```

### Web installer (shared hosts)

1. Upload the tree; set the web root to `public/`.
2. Ensure `storage/private`, `storage/logs`, `storage/cache` exist and are writable by the PHP user.
3. Visit `/install.php` before `storage/private/install.lock` exists. The wizard checks extensions,
   tests the database connection, imports schema and seeds, writes `config/config.php` and creates
   the first administrator.
4. After success, remove or rename `public/install.php` and keep `storage/private/install.lock`.
   The wizard refuses to run once the lock file exists.

`config/config.php` is generated and git-ignored; `config/config.example.php` contains no secrets.

---

## 4. Configuration

Copy `config/config.example.php` to `config/config.php` (the installer does this). Main keys:

| Key | Purpose |
|---|---|
| `app.name`, `app.tagline`, `app.brand_color` | Public branding; editable in admin settings |
| `app.debug` | `false` in production; hides stack traces and logs to `storage/logs/php-error.log` |
| `db.*` | PDO connection; never committed |
| `session.name`, `lifetime`, `secure`, `httponly`, `samesite` | Cookie policy; set `secure=true` only behind HTTPS |
| `security.reset_token_ttl`, `login_max_attempts`, `min_password_length` | Auth policy |
| `mail.transport` | `log` (default, writes `storage/logs/mail.log`), `mail`, or documented SMTP setup |
| `ai.provider`, `ai.base_url`, `ai.model`, `ai.api_key`, `ai.timeout` | Optional OpenAI-compatible provider; empty key = fully local suggestions, no fake output |
| `uploads.*` | Reserved private-upload policy (no executable content under `public/`) |

Environment variables (`APP_DEBUG`, `DB_*`, `AI_*`, `MAIL_*`) are read by the example file.

---

## 5. Project structure

```
ai-resume-and-cv-builder/
├── public/                  # Document root (only this folder may be web-accessible)
│   ├── index.php            # Front controller; serves static assets, then dispatches
│   ├── install.php          # Lock-gated setup wizard; delete after install
│   ├── .htaccess            # Rewrites to index.php
│   └── assets/{css,js}/
├── app/
│   ├── Core/                # Bootstrap, Config, PDO, Router, Request/Response,
│   │                        # Session, CSRF, Validator, Auth, headers, errors, helpers
│   ├── Controllers/         # Public, Auth, Dashboard, Resume, Share, Account, Billing, Admin
│   ├── Models/              # PDO repositories (users, resumes, suggestions, shares, audit, plans)
│   ├── Services/            # Plan/quota, Suggestion, Matcher, Version, Share, Mailer,
│   │                        # Export, RateLimiter, Setting, Audit, PasswordReset
│   └── Views/               # Layouts, partials, public/auth/app/admin/share/error pages
├── routes/web.php           # Explicit route table with auth/guest/permission flags
├── database/
│   ├── schema.sql           # Idempotent baseline (26 tables)
│   ├── migrations/002_add_cover_letters.sql
│   └── seeds/{bootstrap_seed.sql,demo_data.php}
├── install/                 # Shared Installer class + CLI installer
├── scripts/cron/cleanup.php
├── scripts/smoke_web.sh      # End-to-end HTTP smoke test
├── tests/                   # Lint wrapper + 8 native PHP PDO test files + runner
└── storage/{private,logs,cache}/   # Non-public runtime data (git-ignored contents)
```

### Architecture notes

- Single front controller; `routes/web.php` maps `[METHOD, path, [Controller, action], options]`.
- Middleware flags: `auth`, `guest`, `perm='permission.key'`.
- All state-changing browser requests require a CSRF token (`_csrf` field or `X-CSRF-TOKEN` header).
- Repositories run prepared statements; controllers validate input; views escape with `e()`.
- Object-level authorization: every resume mutation goes through `BaseController::ownedResume()`.
- JSON API base: `/api/...`; public share route: `GET /share/{token}`.

---

## 6. Deployment notes

### Apache

- Document root: `<project>/public`.
- Root `.htaccess` denies all; `public/.htaccess` routes missing paths to `index.php`.
- After HTTPS works, set `session.secure=true` and confirm the CSP/`upgrade-insecure-requests` policy.

### Nginx (reference)

```nginx
root /var/www/ai-resume-builder/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { fastcgi_pass unix:/run/php/php8.3-fpm.sock; include fastcgi_params; }
location ^~ /assets/ { try_files $uri =404; }
```

### cPanel / shared hosting

1. Create the MySQL database and user with least privileges (§2); note the charset must be `utf8mb4`.
2. Upload the tree outside or alongside `public_html`; point the domain document root to `public/`.
   If the host only allows `public_html`, copy `public/*` into it and place `app/`, `database/`,
   `storage/`, `config/`, `install/` **outside** the web root; keep `.htaccess` protections in place.
3. Select PHP 8.3 (or 8.1+ minimum) with extensions listed in §2.
4. Run `/install.php` (or the CLI installer if the host provides SSH), then delete `public/install.php`.
5. Schedule cron (`scripts/cron/cleanup.php`) every hour where CLI access exists; hosts without
   CLI cron should run cleanup after admin login and review the script before relying on retention.
6. Verify email transport (`log` → SMTP when the host provides mail) and keep `app.debug=false`.

---

## 7. Database design

Engine InnoDB; `utf8mb4_unicode_ci`; money columns are `DECIMAL(10,2)` with a `currency` column;
timestamps are `TIMESTAMP` in UTC (PDO sets `+00:00`); displays format with helpers.

| Group | Tables | Purpose |
|---|---|---|
| Identity & access | `users`, `roles`, `permissions`, `role_permissions`, `password_reset_tokens`, `auth_sessions` | Accounts, RBAC, reset tokens (hashed), login sessions (hashed) |
| Monetization | `plans`, `subscriptions`, `usage_events`, `payment_transactions` | Plan definitions, subscription state, usage meter, transaction ledger (no card data) |
| Resume core | `resumes`, `resume_sections`, `employment`, `education`, `skills` | Owned resume and structured entries |
| Intelligence | `resume_versions`, `job_targets`, `suggestions`, `cover_letters` | Snapshots, JD match records, pending/accepted/rejected suggestions, Pro letters |
| Collaboration | `share_tokens` | Hashed public-link tokens, expiry, revocation, counters |
| Platform | `audit_logs`, `notifications`, `settings`, `webhook_events`, `job_queue`, `rate_limits`, `contact_messages` | Audit trail, config, future webhook/idempotency, background jobs, throttling, contact mail |

Key rules:

- `users.role_id` → `roles.id`; `users.plan_id` → `plans.id` (nullable FK, `ON DELETE SET NULL`).
- Resume child rows cascade with the resume; owned by `users.id`.
- `suggestions.status` ∈ `pending|accepted|rejected`; pending wording is never copied into a resume
  automatically; rejected rows are excluded from rendered output.
- `share_tokens.token_hash` is SHA-256 of the issued random token; the plaintext is shown once.
- `payment_transactions.amount` is `DECIMAL(10,2)`; no PAN/CVV columns exist.

Schema recovery:

- Clean install: `database/schema.sql` then `database/migrations/*.sql` then `bootstrap_seed.sql`.
- Backups: `mysqldump --single-transaction --default-character-set=utf8mb4 resume_builder > backup.sql`;
  restore into an empty database and re-run the installer/migrations; keep `storage/private` backups.
- Rollback of `002_add_cover_letters.sql`: manual `DROP TABLE cover_letters;` (documented in the file).

---

## 8. Routes and authorization

### Public (no session)

`/`, `/features`, `/pricing`, `/faq`, `/contact` (GET/POST), `/privacy`, `/terms`,
`/wizard`, `/wizard/preview`, `/api/wizard/draft`, `/share/{token}`, `/sitemap.xml`, `/robots.txt`,
`/login`, `/register`, `/forgot`, `/reset/{token}`, `/reset` (POST).

### Authenticated app

`/dashboard`, `/resumes`, `/resume/{id}` (+`/preview`, `/print`, `/versions`, `/cover-letter`),
account profile/security/sessions/export/delete, `/billing`, and the JSON API under
`/api/resumes/...`, `/api/suggestions/...`, `/api/targets/...`, `/api/versions/...`,
`/api/shares/...`, `/api/cover-letters`.

### Role / permission matrix

| Permission | Guest | User (`role_id=2`) | Admin (`role_id=1`) |
|---|---:|---:|---:|
| Browse public site / guest wizard | ✅ | ✅ | ✅ |
| Own dashboard, resumes, editors, suggestions, matches, shares, versions, export | — | ✅ | ✅ |
| `dashboard.view` | — | ✅ | ✅ |
| `admin.view` (admin dashboard, resume metadata) | — | ❌ | ✅ |
| `admin.users.view` | — | ❌ | ✅ |
| `admin.users.manage` (role/status changes) | — | ❌ | ✅ |
| `admin.audit.view` | — | ❌ | ✅ |
| `admin.settings.view` | — | ❌ | ✅ |
| `admin.settings.manage` | — | ❌ | ✅ |

Admins bypass the permission table explicitly (`Auth::can()`); users are denied admin routes with
a 403 view. Administrative resume lists show metadata only (title, status, owner email, timestamps)
— resume body content is not exposed to admins.

### Plan limits (seeded; editable in `plans.limits_json`)

| Limit | Free | Pro |
|---|---|---|
| Max resumes | 3 | 100000 |
| Suggestions per month | 15 | 500 |
| Layouts | `one_column` | `one_column`, `classic`, `modern` |
| Cover letters | disabled | enabled |
| Active share links | 1 | 10 |
| Retained versions | 10 | 1000 |

Enforcement points: controller entry checks (`PlanService::canCreateResume`, `canUseLayout`,
`canCoverLetter`, `canCreateShare`, `canCreateSuggestion`) plus persistence-level ownership checks.

---

## 9. Security summary (brief §9)

- Passwords: `password_hash(PASSWORD_DEFAULT)` / `password_verify`; minimum 10 chars with upper,
  lower and digit on registration/reset.
- Sessions: `session_regenerate_id(true)` on login; HttpOnly + SameSite=Lax cookies; idle expiry;
  database-backed session rows with revocation; password reset invalidates active sessions.
- CSRF: synchronizer token checked on every non-GET request; missing/expired tokens return 419.
- SQL: PDO prepared statements with bound parameters; dynamic SQL limits are whitelisted sort
  columns/table names; no string interpolation of user input into predicates.
- Output: view helper `e()` escapes HTML/attributes; JSON responses use `json_encode`; no raw
  user HTML rendered.
- Object-level authorization: cross-account IDOR attempts return 403/404 (covered by `tests/test_04_isolation_idor.php`).
- Headers: CSP (`default-src 'self'`, no inline scripts/styles), `X-Frame-Options: DENY`,
  `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP; HSTS added
  automatically only when HTTPS is detected.
- Rate limiting: login and password-reset buckets by identifier+IP (`app/Services/RateLimiter.php`).
- Errors: production renders generic error pages; details go to `storage/logs/error.log`; no stack
  traces or credentials in HTML responses.
- Privacy: account JSON export and soft-delete; audit logs store hashed IPs and no passwords/tokens;
  public legal pages are marked as owner-review placeholders.

Threat-model highlights: unauthenticated enumeration (rate limiting + generic reset responses),
IDOR (ownership checks on every record), CSRF (token), XSS (escaping + strict CSP), secret leakage
(no secrets in tracked files; provider keys only in local config), abuse of free quotas (server-side
counts), and share-link guessing (24-char random token, hashed at rest, revocable/expiring).

---

## 10. External integrations (brief §7)

- **AI text provider:** optional OpenAI-compatible `/chat/completions` endpoint via cURL. When
  `ai.api_key`/`base_url`/`model` are empty, or the request fails/non-200, the service returns the
  local template list with `source=local`; it never invents a provider success. Provider failures
  are logged to `storage/logs/ai-provider.log`.
- **Print/PDF:** client print layout; no proprietary renderer dependency. A headless renderer can
  be added later behind the same print route.
- **Payments:** no gateway key ships with the build. `/billing/checkout` records an
  `billing.checkout.unavailable` audit entry and shows a disabled state. A future integration must
  use server-side hosted checkout, verify signed webhooks before activation, and store only
  `payment_transactions` rows (never card data).
- **Mail:** `log` transport by default; `mail()` transport available; SMTP requires host-provided
  mail service credentials and is flagged unavailable rather than pretending delivery.

---

## 11. Tests and verification

### Automated

```bash
bash tests/lint.sh          # php -l over all PHP files
php tests/run_all.php       # 8 PDO-backed test files against TEST_DB_* databases
bash scripts/smoke_web.sh   # HTTP smoke test against a running instance (BASE_URL override)
```

Test coverage (see `tests/TEST_RESULTS.md` for recorded output):

1. Schema/seed integrity, decimal money columns.
2. Validation rules, password policy, reset token lifecycle, rate limiting.
3. Resume CRUD, structured entries and JSON export.
4. Cross-account isolation / IDOR on records and API ownership.
5. Suggestion lifecycle: pending-by-default, accepted into bullets, rejected excluded.
6. Matcher score/keyword output on controlled text.
7. Version snapshot/restore (safety copy) and share issue/revoke/expiry.
8. Free-plan quotas: resume count, layout gating, cover-letter gate, monthly suggestion meter.

Environment overrides: `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_NAME`, `TEST_DB_USER`, `TEST_DB_PASS`.

### Manual UI checklist

See `tests/MANUAL_UI_TESTS.md` (375/768/1440 px widths, keyboard navigation, print preview,
negative permission cases, and the end-to-end happy path with fictional data).

---

## 12. Operations runbook

- **Logs:** `storage/logs/php-error.log`, `error.log`, `mail.log`, `cron.log`, `ai-provider.log` (created on demand).
- **Cron:**
  ```cron
  0 * * * * /usr/bin/php /absolute/path/scripts/cron/cleanup.php >> /absolute/path/storage/logs/cron.log 2>&1
  ```
- **Backup:** daily `mysqldump` of the application database plus a copy of `storage/private`;
  verify restore into a scratch database before relying on the backup.
- **Installer lock:** after verification, keep `storage/private/install.lock` and remove
  `public/install.php` on public hosts.
- **Upgrades:** apply new SQL files in `database/migrations/` in filename order; always back up first.

---

## 13. Known limitations

1. Verified locally on PHP 8.1.2 / MariaDB 10.6.23; brief targets PHP 8.3+ and MySQL 8+. Code
   avoids newer-only syntax, but production should run PHP 8.3 and MySQL 8 where available.
2. No real payment gateway; checkout intentionally shows the unavailable state and performs no charge.
3. Default suggestions are local templates; the optional provider path is implemented but unverified
   against a live third-party account.
4. The JD score is a local keyword-overlap indicator and must not be presented as an ATS ranking.
5. PDF output relies on browser print-to-PDF; no headless rendering service is bundled.
6. Mail defaults to a log file; production email delivery requires a configured mail/SMTP host.
7. Legal pages (`privacy`, `terms`) are placeholder content for owner/legal review, not legal advice.
8. No user avatar/document upload pipeline is wired; `uploads` config describes a reserved private store.
9. Multi-tenant workspaces are not part of this single-user product; ownership is per account.
10. The built-in PHP server is for development only; use a proper FPM/Apache/Nginx deployment publicly.

## 14. Prioritized roadmap

1. Verified payment gateway (hosted checkout + signed webhooks) with transaction reconciliation and receipts.
2. Admin connection test and settings UI for the optional AI provider, with per-provider usage meters.
3. Headless print-to-PDF export (queued job) while preserving the zero-dependency default path.
4. Richer template library (two-column, combination layouts), ATS keyword tuning and localization.
5. Email delivery over SMTP with queued notifications and delivery status logging.
6. Optional workspace/team mode with invitations, roles and per-resume sharing permissions.
7. Automated accessibility and performance CI checks; CSP nonce refinement if inline styles are removed.

---

## 15. Delivery checklist (brief §14)

- [x] Runnable source tree in Core PHP / MySQL / HTML / CSS / vanilla JS, no forbidden frameworks.
- [x] README with setup, architecture, security and operations guidance (this file).
- [x] `schema.sql`, forward migration, idempotent seeds and fictional demo data generator.
- [x] Configuration example without secrets; generated config ignored from VCS.
- [x] Route table and role/permission documentation (§8); repository/service boundaries (§5).
- [x] Native PHP test suite, lint wrapper and HTTP smoke script with recorded results.
- [x] Installer (CLI + lock-gated web wizard), cron cleanup script, backup/restore notes.
- [x] Known limitations and prioritized roadmap (§13–§14).
- [x] ZIP archive of the source tree (release artifact alongside this README).

---

## Live demo and pricing note

- Static demo: https://shubhamgautambagde.github.io/ai-resume-and-cv-builder/demo/
  (landing-page preview only; the full PHP + MySQL app needs its own hosting and does not run on GitHub Pages)
- Pricing is in INR: Free ₹0/month, Pro ₹999/month.
