# Test results — ResumeForge

Run date: 2026-12-22 (UTC). Raw logs: `tests/automated_results.txt`, `tests/smoke_results.txt`.

## Environment used for verification

| Component | Version / value |
|---|---|
| OS | Ubuntu 22.04 (cloud VM) |
| PHP CLI | 8.1.2 NTS (brief targets 8.3+; code uses no 8.2+/8.3-only syntax; see README limitations) |
| Database | MariaDB 10.6.23 (MySQL-compatible; InnoDB, utf8mb4_unicode_ci) |
| PDO | `pdo_mysql`, buffered queries, `EMULATE_PREPARES=false` |
| Test databases | `resume_builder` (installed app), `resume_builder_test` (rebuilt by bootstrap) |
| Server check | `php -S 0.0.0.0:8000 -t public public/index.php` |

No Composer/npm packages, no framework runtime, no network AI/payment credentials were used.

## Commands

```bash
bash tests/lint.sh                 # php -l across app/, public/, install/, scripts/, tests/, seeds
php tests/run_all.php              # rebuilds schema/seeds and runs test_01 … test_08
bash scripts/smoke_web.sh          # 36 HTTP assertions against a running instance
```

Environment overrides for the database tests: `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_NAME`,
`TEST_DB_USER`, `TEST_DB_PASS` (defaults: `127.0.0.1:3306/resume_builder_test/resume`).

## Automated lint + unit results

```
All PHP files passed php -l.

[PASS] test_01_schema.php
[PASS] test_02_validation_auth.php
[PASS] test_03_resume_crud_export.php
[PASS] test_04_isolation_idor.php
[PASS] test_05_suggestions.php
[PASS] test_06_matcher.php
[PASS] test_07_versions_share.php
[PASS] test_08_quota_plans.php

Passed: 8 · Failed: 0 · Total: 8
```

Schema verified: 27 tables (26 in `database/schema.sql` + `cover_letters` from the migration),
InnoDB, utf8mb4; `payment_transactions.amount` is `DECIMAL`; money values never use float columns.

## HTTP smoke results

`scripts/smoke_web.sh`: **PASS=36 FAIL=0**. Coverage:

- Public pages: `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/privacy`, `/terms`, `/login`,
  `/register`, `/wizard` (all 200).
- Registration (302), authenticated dashboard/resume list (200 each).
- Create resume via JSON API (200); editor, preview, print, versions, cover-letter, billing,
  profile, security, sessions pages (200).
- Local suggestions endpoint (200); JD match target (200); version snapshot (200).
- Share link creation (200), public `/share/{token}` render (200).
- JSON export (200).
- Administrator login (302) and admin pages: dashboard, users, audits, settings, metadata-only
  resumes (200 each).
- Unauthenticated state-changing API call rejected with CSRF 419.

## Mapping to mandatory acceptance cases (brief §12)

| Mandatory case | Evidence |
|---|---|
| Reject unreviewed invented achievements | `test_05_suggestions.php`: suggestions start `pending`; accepted wording becomes a bullet; rejected body is absent from assembled output; no auto-publication |
| Dates and sections export | `test_03_resume_crud_export.php`: structured entries with dates persist and JSON export includes sections/entries |
| Revoke a share token | `test_07_versions_share.php`: token resolves before, `null` after revoke; expired tokens rejected; smoke creates and publicly renders a share link |
| Private resumes cannot be fetched by another account | `test_04_isolation_idor.php`: ownership checks on record reads/mutations; smoke negative case rejects guest CSRF/API calls; browser negative cases in `MANUAL_UI_TESTS.md` §4 |

Additional covered behavior: password policy and reset-token single-use lifecycle, rate limiting,
snapshot/restore transaction with safety version, plan quotas (resume count, layout gate, cover-letter
gate, share-link quota, monthly suggestion meter), and local matcher score bounds.

## Results that are functional but not externally certified

- **AI suggestions:** local template engine verified; the OpenAI-compatible provider branch returns
  `[]` without configured credentials and was not exercised against a live provider account.
- **Payments:** billing page and unavailable-checkout state verified; no payment gateway transaction
  was created or claimed.
- **Email:** log transport verified (message lines in `storage/logs/mail.log`); SMTP delivery not
  configured in this environment.
- **PDF rendering:** print layout and print stylesheet verified structurally; browser print-to-PDF
  output remains a manual check per `MANUAL_UI_TESTS.md` §3.9.
- **Responsive UI:** automated HTTP statuses do not replace the 375/768/1440 px manual checklist.

## Known skipped / manual-only items

1. Real provider API key flows (suggestion provider, payment webhook, SMTP server) require
   credentials and an independent security review; intentionally not faked.
2. Production hardening (HTTPS, HSTS, cron deployment, backup restore rehearsal) depends on the
   target host; commands and criteria are documented in the README operations section.
3. Accessibility audits (screen reader, full keyboard walkthrough, contrast scores) are specified
   in `tests/MANUAL_UI_TESTS.md` §5 and should be completed before a production launch.
