# Release, backup and operations checklist

Use this before exposing the application beyond local development. Check items in order; do not
skip security verification because the local smoke tests pass.

## 1. Code and configuration

- [ ] `bash tests/lint.sh` reports all files passing `php -l`.
- [ ] `php tests/run_all.php` reports `Passed: 8 · Failed: 0 · Total: 8`.
- [ ] `bash scripts/smoke_web.sh` passes against a clean local database.
- [ ] `config/config.php` exists, is readable only by the PHP user, and is excluded from VCS/ZIP.
- [ ] No secrets appear in tracked files: search for API keys, SMTP passwords, card numbers, and
      raw tokens (`grep -RInE 'sk-|api_key|password|secret' config/ app/ database/` and review hits).
- [ ] `app.debug=false` (or `APP_DEBUG=false`) in the production environment.
- [ ] Session cookie policy: `session.secure=true` once HTTPS works; HttpOnly and SameSite=Lax remain on.
- [ ] `storage/private`, `storage/logs`, `storage/cache` exist and are writable by the PHP user only.

## 2. Database install and migration

- [ ] Database and application user created with least privileges (see README §2); charset `utf8mb4`.
- [ ] Installer completed: schema imported, seeds present, administrator created, `install.lock` written.
- [ ] `public/install.php` removed or renamed after verification on the public host.
- [ ] Plans seeded: Free (`id=1`) and Pro (`id=2`); limits match `plans.limits_json`.
- [ ] Snapshot a backup before applying any new migration; run migrations in filename order.
- [ ] Verify representative reads/writes: register, create resume, add entries, save version, create share.

## 3. Web server and routing

- [ ] Document root points to `public/`; no direct access to `app/`, `database/`, `config/`, `storage/`.
- [ ] Apache: root deny-all `.htaccess` active; `public/.htaccess` rewrites to `index.php`.
- [ ] Nginx: static assets served directly; all other paths routed to `index.php`; private paths denied.
- [ ] HTTPS certificate valid; HSTS header appears only over HTTPS; CSP headers present on responses.
- [ ] Public pages return 200; unknown paths return styled 404; protected routes redirect guests to login.
- [ ] No PHP errors or stack traces in HTML responses; `storage/logs/php-error.log` and `error.log` reviewed.

## 4. Feature verification (cross-reference `tests/MANUAL_UI_TESTS.md`)

- [ ] Registration, login, logout, password reset, session revocation, account export/delete.
- [ ] Wizard → editor → suggestions (pending/accepted/rejected) → preview → print → version → share.
- [ ] JD match result labeled as an estimate; no employer/ATS claim.
- [ ] Free-plan quota blocks the fourth resume and Pro-gated layouts/cover letters.
- [ ] Share token renders publicly, revokes immediately, and expires per policy.
- [ ] Admin: dashboard counts, user role/status actions, audit entries, settings, metadata-only resume list.
- [ ] Negative tests: cross-account record access, missing CSRF, non-admin admin routes, guest API writes.
- [ ] Responsive checks at 375 / 768 / 1440 px; keyboard tab order and visible focus.

## 5. Integrations and external services

- [ ] AI provider (if enabled): key stored outside VCS; unconfigured state returns local suggestions;
      provider failure logs `ai-provider.log` and never fabricates output.
- [ ] Payment gateway (if enabled): hosted checkout initiated server-side; only verified webhook
      activates a subscription; transaction rows use DECIMAL currency; no card data stored.
- [ ] Mail: transport verified end-to-end (SMTP configured and sent); log transport accepted only
      for staging; reset/contact messages do not leak tokens into logs.
- [ ] External URL/SSRF constraints reviewed for any future fetch feature; timeouts and allowed schemes set.

## 6. Backup and restore drill

- [ ] Daily database backup command scheduled and retained per policy:
      `mysqldump --single-transaction --default-character-set=utf8mb4 <db> > backup.sql`.
- [ ] Private storage (`storage/private`, uploaded assets when enabled) included in backups.
- [ ] Restore drill performed on a scratch database: import dump, run pending migrations,
      boot app, sign in, open a resume and a share link, verify audit rows.
- [ ] Backup files stored outside the web root with restricted permissions; retention documented.

## 7. Scheduled jobs and logs

- [ ] Cron entry installed (example):
      `0 * * * * /usr/bin/php /absolute/path/scripts/cron/cleanup.php >> /absolute/path/storage/logs/cron.log 2>&1`
- [ ] Shared hosts without CLI cron: document the admin-triggered equivalent and confirm retention expectations.
- [ ] Log rotation/retention for `php-error.log`, `error.log`, `mail.log`, `cron.log`, `ai-provider.log`.
- [ ] Alerts or manual review for repeated 500s, failed webhooks, and stalled `job_queue` rows.

## 8. Legal, privacy and content

- [ ] Privacy policy and terms reviewed/approved by the site owner before publication (placeholders otherwise).
- [ ] Data minimization confirmed; account export and deletion paths work; retention policy applied.
- [ ] No real personal data in test/demo records; demo generator uses fictional names and metrics.
- [ ] Public contact form and audit log avoid storing sensitive free-text secrets.

## 9. Release sign-off

- [ ] Version tag/release notes recorded; source ZIP or VCS artifact archived.
- [ ] Rollback plan documented: previous database backup, previous code artifact, and config diff.
- [ ] Owner receives administrator credentials through a separate secure channel; default admin password rotated.
- [ ] Post-launch watch: first 24 hours of error logs, login failures, quota errors, share usage, and payment/webhook status.

## Rollback summary

1. Stop traffic or place the site in maintenance mode (`maintenance.enabled` setting where implemented).
2. Restore the latest database backup or roll back the last forward migration per `docs/DATABASE.md`.
3. Redeploy the previous code artifact and matching `config/config.php`.
4. Re-run smoke checks and verify one representative resume and share link before restoring traffic.
