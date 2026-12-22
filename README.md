<div align="center">

# ResumeForge — AI Resume & CV Builder

**Forge a resume that reads as strong as your work.**

A self-hosted resume and CV builder with a guided wizard, wording suggestions you explicitly approve, job-description keyword matching, three layouts, and print-ready PDF output — your facts, your final say.

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B%20(8.3%20recommended)-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![No framework](https://img.shields.io/badge/Core%20PHP-No%20framework-2ea44f)](#-tech-stack)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-ff6b35)](https://shubhamgautambagde.github.io/ai-resume-and-cv-builder/demo/)

### 🚀 [Live Demo →](https://shubhamgautambagde.github.io/ai-resume-and-cv-builder/demo/)

**A working interactive demo — try the tools in your browser.** Build a resume with a live preview, switch layouts, check keyword overlap against a job description, and print or save as PDF. No account needed; entries are saved only in your browser.

</div>

---

## ✨ Features

### Build
- **Guided resume wizard** — including a guest draft kept in session and converted when you register.
- **Structured editors** for basics, work history, education, skills, and custom sections, with validation and ownership checks.
- **Three layouts** — `one_column`, `classic`, and `modern`, selected per resume (Free includes `one_column`; Pro unlocks all three).
- **Print / PDF-ready preview** — a dedicated print layout using your browser's print-to-PDF.

### Improve
- **Wording suggestions** — a local template engine works from your real inputs; an optional OpenAI-compatible provider can be configured. Suggestions stay `pending` until you explicitly accept them, and rejected wording never appears on your resume.
- **Job-description matching** — a local keyword-overlap score (0–100) with matched and missing keywords. It is clearly labeled **not an ATS ranking**.
- **Cover letters (Pro)** — generated server-side from your resume facts and an optional matched job target.

### Share & manage
- **Private share links** — a 24-character random token shown once, stored as a SHA-256 hash, with expiry, revocation, and view counts.
- **Version history** — JSON snapshots with transactional restore, an automatic safety snapshot first, and plan-limit pruning.
- **Plans & quotas** — Free/Pro limits enforced server-side on pages, API, and services, with usage events recorded.
- **Admin area** — dashboard, user role/status management, audit log, settings, and a metadata-only resume overview (admins never see resume body content).
- **Scheduled cleanup** — an idempotent cron script for expired shares, stale reset tokens, old rejected suggestions, and stalled queue rows.
- **Public site** — landing, features, pricing, FAQ, contact, privacy, terms, sitemap, and robots pages (legal pages are clearly marked owner-review placeholders).

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Core PHP 8.1+ (8.3 recommended), no framework, no Composer |
| Database | MySQL 8 / MariaDB 10.6+ (InnoDB, `utf8mb4`, PDO prepared statements) |
| Frontend | Semantic HTML5, native CSS3, vanilla ES6+ JavaScript — no React/Vue, no Bootstrap/Tailwind, no npm |
| PDF | Dedicated print layout + browser print-to-PDF |
| AI (optional) | OpenAI-compatible `/chat/completions` endpoint via cURL; empty key = fully local suggestions |

## 💰 Pricing

| | Free | Pro |
|---|---|---|
| **Price** | **₹0/month** | **₹999/month** |
| Resumes | Up to 3 | Unlimited (seeded limit: 100,000) |
| Wording suggestions | 15/month | 500/month |
| Layouts | `one_column` | `one_column`, `classic`, `modern` |
| Cover letters | — | ✅ |
| Active share links | 1 | 10 |
| Retained versions | 10 | 1,000 |

Plan limits are seeded defaults (`database/seeds/bootstrap_seed.sql`, editable in `plans.limits_json`) and enforced server-side. **No payment gateway is configured out of the box** — checkout shows a clear "not configured" state and never fakes a charge (see [Demo vs. full app](#-demo-vs-full-app--honest-limits)).

## 📦 Installation

### Requirements
- PHP **8.3+ recommended** (verified on 8.1.2; no 8.2+/8.3-only syntax). Extensions: `pdo_mysql`, `curl`, `mbstring`, `json`, `fileinfo`, `openssl`; optional: `gd`, `xml`.
- MySQL 8+ or MariaDB 10.6+, InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`.
- A web server with `public/` as the document root (Apache `.htaccess` included), or the PHP built-in server for local development only.
- CLI PHP for the installer, tests, and cron.

### 1. Prepare the database (least privilege)
```sql
CREATE DATABASE resume_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'resume'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT ALL PRIVILEGES ON resume_builder.* TO 'resume'@'localhost';
FLUSH PRIVILEGES;
```
The app never drops or wipes an existing database: schema uses `CREATE TABLE IF NOT EXISTS`, seeds use upserts/`INSERT IGNORE`, and migrations are forward-only.

### 2. Install (CLI)
```bash
php -v
bash tests/lint.sh

php install/cli_install.php \
  --db-host=127.0.0.1 --db-port=3306 \
  --db-name=resume_builder --db-user=resume --db-pass='choose-a-strong-password' \
  --admin-email=admin@example.test --admin-password='choose-a-strong-admin-password'

# Development server (document root = public/)
php -S 0.0.0.0:8000 -t public public/index.php
# Open http://127.0.0.1:8000/login
```

### 3. Or use the web installer (shared hosts)
1. Upload the tree; set the web root to `public/`. If the host only allows `public_html`, copy `public/*` into it and place `app/`, `database/`, `storage/`, `config/`, and `install/` **outside** the web root.
2. Ensure `storage/private`, `storage/logs`, and `storage/cache` exist and are writable by the PHP user.
3. Visit `/install.php` before `storage/private/install.lock` exists. The wizard checks extensions, tests the database connection, imports schema and seeds, writes `config/config.php`, and creates the first administrator.
4. After success, **remove or rename `public/install.php`** and keep `storage/private/install.lock`. The wizard refuses to run once the lock exists.

`config/config.php` is generated and git-ignored; `config/config.example.php` contains no secrets.

### Configuration
Copy `config/config.example.php` to `config/config.php` (the installer does this). Main keys: `app.name` / `app.tagline` / `app.brand_color` (branding), `app.debug` (`false` in production), `db.*` (PDO connection, never committed), `session.*` (cookie policy; set `secure=true` only behind HTTPS), `security.*` (reset-token TTL, login attempts, minimum password length), `mail.transport` (`log` default, `mail`, or documented SMTP setup), and `ai.provider` / `ai.base_url` / `ai.model` / `ai.api_key` / `ai.timeout` (optional OpenAI-compatible provider; empty key = fully local suggestions, no fake output). Environment variables (`APP_DEBUG`, `DB_*`, `AI_*`, `MAIL_*`) are read by the example file.

### Deployment notes
- **Apache:** document root `<project>/public`; root `.htaccess` denies all, `public/.htaccess` routes missing paths to `index.php`. After HTTPS works, set `session.secure=true`.
- **Nginx:** point `root` at `public/`, `try_files $uri $uri/ /index.php?$query_string;`, and pass PHP to your FPM socket (e.g. `unix:/run/php/php8.3-fpm.sock`).
- **Cron:** schedule cleanup hourly where CLI access exists:
  ```cron
  0 * * * * /usr/bin/php /absolute/path/scripts/cron/cleanup.php >> /absolute/path/storage/logs/cron.log 2>&1
  ```
- **Backups:** daily `mysqldump --single-transaction --default-character-set=utf8mb4 resume_builder > backup.sql` plus a copy of `storage/private`; verify restore into a scratch database.
- **Upgrades:** apply new SQL files in `database/migrations/` in filename order; always back up first.

## 🧪 Demo vs. Full App — Honest Limits

| | Browser demo | Full app (self-hosted) |
|---|---|---|
| Where it runs | GitHub Pages, entirely in your browser | Your own PHP + MySQL hosting |
| Resume builder, layouts, keyword overlap, print/PDF | ✅ Works locally; saved in browser storage | ✅ Server-side, per account |
| Wording suggestions & cover letters | Local templates in the browser | Local templates, or your configured OpenAI-compatible provider |
| Share links & version snapshots | Labeled local simulations | Real hashed tokens, expiry/revocation, snapshot restore |
| Accounts, admin, quotas | — | ✅ |
| Payments | None | **No gateway bundled** — checkout shows "not configured" and performs no charge |

Known limits of the full app:
- Default suggestions are local templates; the optional AI provider path is implemented but unverified against a live third-party account, and provider failures fall back to local output — never invented success.
- The job-description score is a keyword-overlap indicator, **not an ATS ranking** or hiring prediction.
- PDF relies on browser print-to-PDF; no headless rendering service is bundled.
- Mail defaults to a log file; production email (e.g. password reset) requires a configured mail/SMTP host.
- Privacy/terms pages are owner-review placeholders, not legal advice.
- No avatar/document upload pipeline is wired; ownership is per account (no multi-tenant workspaces).
- This tree has not had an independent security audit, a real payment provider, or a production SMTP deployment.

## 📁 Project Structure

```
ai-resume-and-cv-builder/
├── public/                  # Document root (only this folder may be web-accessible)
│   ├── index.php            # Front controller
│   ├── install.php          # Lock-gated setup wizard; delete after install
│   └── assets/{css,js}/
├── app/
│   ├── Core/                # Bootstrap, Config, PDO, Router, Session, CSRF, Auth, headers
│   ├── Controllers/         # Public, Auth, Dashboard, Resume, Share, Account, Billing, Admin
│   ├── Models/              # PDO repositories (users, resumes, suggestions, shares, audit, plans)
│   ├── Services/            # Plan/quota, Suggestion, Matcher, Version, Share, Mailer, Export…
│   └── Views/               # Layouts, partials, public/auth/app/admin/share/error pages
├── routes/web.php           # Explicit route table with auth/guest/permission flags
├── database/                # schema.sql (26 tables), migrations/, seeds/
├── demo/index.html          # Interactive browser demo (GitHub Pages)
├── docs/                    # Database and release-checklist notes
├── install/                 # Shared Installer class + CLI installer
├── scripts/                 # cron/cleanup.php, smoke_web.sh
├── tests/                   # Lint wrapper + 8 native PHP PDO test files + runner
└── storage/{private,logs,cache}/   # Non-public runtime data (git-ignored contents)
```

Database groups: identity & access (`users`, `roles`, `permissions`, reset tokens, sessions), monetization (`plans`, `subscriptions`, `usage_events`, `payment_transactions` — money as `DECIMAL(10,2)` with currency, no card data), resume core, intelligence (versions, job targets, suggestions, cover letters), share tokens, and platform tables (audit, notifications, settings, webhooks, queue, rate limits). Timestamps are UTC.

## 🔐 Security Notes

- Passwords via `password_hash`/`password_verify`; minimum 10 characters with upper, lower, and digit.
- Session regeneration on login; HttpOnly + SameSite=Lax cookies; idle expiry; database-backed sessions with revocation; password reset invalidates active sessions.
- CSRF token on every non-GET request (missing/expired → 419).
- PDO prepared statements throughout; dynamic SQL limited to whitelisted sort columns/table names.
- Output escaped with `e()`; no raw user HTML rendered.
- Object-level authorization on every resume mutation — cross-account IDOR attempts return 403/404 (covered by tests).
- Strict CSP, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP; HSTS only when HTTPS is detected.
- Rate limiting on login and password-reset by identifier + IP; generic production error pages; audit logs store hashed IPs and no passwords/tokens.
- Share tokens are random, hashed at rest (SHA-256), expiring, and revocable; provider keys live only in local config.

### Tests
```bash
bash tests/lint.sh          # php -l over all PHP files
php tests/run_all.php       # 8 PDO-backed test files (TEST_DB_* env overrides)
bash scripts/smoke_web.sh   # HTTP smoke test against a running instance
```
Coverage includes schema/seed integrity, validation and reset-token lifecycle, resume CRUD/export, cross-account isolation, suggestion lifecycle, matcher output, version/share flows, and Free-plan quotas. See `tests/TEST_RESULTS.md` and `tests/MANUAL_UI_TESTS.md`.

## 🗺 Roadmap / Owner Setup Checklist

**Before going live:** set real branding and support email, replace privacy/terms placeholders after legal review, configure mail/SMTP, enable HTTPS with `session.secure=true`, delete `public/install.php`, schedule cron, and set up verified backups.

**Roadmap:**
1. Verified payment gateway (hosted checkout + signed webhooks) with reconciliation and receipts.
2. Admin connection test and settings UI for the optional AI provider, with per-provider usage meters.
3. Headless print-to-PDF export (queued job) while preserving the zero-dependency default.
4. Richer template library, ATS keyword tuning, and localization.
5. SMTP email delivery with queued notifications and delivery status logging.
6. Optional workspace/team mode with invitations and per-resume sharing permissions.
7. Automated accessibility/performance CI checks.

---

<div align="center">

Built by **Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/ai-resume-and-cv-builder/demo/) · [GitHub](https://github.com/shubhamgautambagde/ai-resume-and-cv-builder)

</div>
