# Database design and data dictionary

Engine: **InnoDB**, charset **utf8mb4**, collation **utf8mb4_unicode_ci**.
Baseline: `database/schema.sql` (26 tables). Forward migration: `database/migrations/002_add_cover_letters.sql`
(`cover_letters`, total 27 tables). Seeds: `database/seeds/bootstrap_seed.sql`; fictional generator:
`database/seeds/demo_data.php`.

Conventions:

- Primary keys are `INT UNSIGNED AUTO_INCREMENT`.
- Money: `DECIMAL(10,2)` plus a separate `currency VARCHAR(3)`; no FLOAT/DOUBLE for billing.
- Timestamps: session `time_zone='+00:00'` (UTC); application displays in the configured locale/timezone.
- Soft delete: `users.status='deleted'` + `deleted_at`; resumes retain `status='archived'`.
- Passwords/tokens are never stored in plaintext: `password_hash` (bcrypt), SHA-256 for reset/share/session tokens.
- Queries use PDO prepared statements; dynamic identifiers (sort/pagination) are whitelisted in code.

## Entity relationship summary

```
roles 1—N users N—M permissions (role_permissions)
users 1—1 plans (users.plan_id -> plans.id, ON DELETE SET NULL)
users 1—N subscriptions / usage_events / payment_transactions / resumes / auth_sessions
resumes 1—N employment / education / skills / resume_sections / resume_versions /
          job_targets / share_tokens / cover_letters
users 1—N suggestions (resume_id nullable; ON DELETE SET NULL)
users 1—N audit_logs (user_id nullable; ON DELETE SET NULL)
webhook_events / job_queue / rate_limits / contact_messages / settings (platform operations)
```

## Table dictionary

### Identity and access

| Table | Key columns | Relationships / rules |
|---|---|---|
| `roles` | `id` PK; `name` unique (`admin`, `user`) | Seeded; permission rows attached through `role_permissions` |
| `permissions` | `id` PK; `key` unique | `dashboard.view`, `admin.view`, `admin.users.view/manage`, `admin.audit.view`, `admin.settings.view/manage` |
| `role_permissions` | PK `(role_id, permission_id)` | Both FKs cascade; admin granted all seven; user granted `dashboard.view` |
| `users` | `id` PK; `email` unique; `role_id` FK; `plan_id` nullable FK; `status` enum `active|suspended|deleted` | `password_hash` bcrypt; email normalized lower-case; soft-delete sets `deleted_at` |
| `password_reset_tokens` | `id`; `selector` unique; `token_hash` SHA-256; `expires_at`, `used_at` | FK user cascade; single-use; expired rows pruned by cron after 1 day |
| `auth_sessions` | `id`; `user_id` FK; `token_hash`; `ip_hash`; `last_active_at`; `revoked_at` | Index `(user_id, revoked_at)`; revoked on logout/password reset/account delete |

### Monetization

| Table | Key columns | Rules |
|---|---|---|
| `plans` | `id`; `key` unique (`free`, `pro`); `price_monthly DECIMAL(10,2)`; `currency`; `limits_json`; `features_json`; `active` | Editable entitlement JSON; server reads `max_resumes`, `suggestions_per_month`, `layouts`, `cover_letters`, `max_share_links`, `versions_kept` |
| `subscriptions` | `user_id` FK; `plan_id` FK; `status` `pending|active|canceled|expired`; `gateway`, `gateway_ref`; period timestamps | Pending until a verified provider webhook activates it (no fake activation) |
| `usage_events` | `user_id` FK; `event_type`; `count`; `meta_json`; `created_at` | Index `(user_id, event_type, created_at)`; drives monthly usage summaries |
| `payment_transactions` | `user_id`; `subscription_id` nullable; `amount DECIMAL(10,2)`; `currency`; `status` `pending|succeeded|failed|refunded`; `gateway_ref` unique `(gateway, gateway_ref)` for idempotency | No card number/CVV columns; provider payload limited to non-secret metadata |

### Resume core

| Table | Key columns | Relationships / retention |
|---|---|---|
| `resumes` | `user_id` FK; `title`, `full_name`, `job_title`, `email`, `phone`, `location`, `website`; `summary` MEDIUMTEXT; `layout_key` enum; `visibility`; `status` `draft|completed|archived`; `locale` | Indexes `(user_id,status)`, `(user_id,updated_at)`; child rows cascade |
| `resume_sections` | `resume_id` FK; `section_type` enum; `title`; `sort_order`; `content`; `data_json` | Custom/summary/language sections; ordered render |
| `employment` | `resume_id` FK; `company`, `role_title`, `location`; `start_date/end_date DATE`; `current`; `bullets_json`; `sort_order` | Cascade; bullets stored as JSON array of verified statements |
| `education` | `resume_id` FK; `institution`, `degree`, `field`, `location`; dates; `details`; `sort_order` | Cascade |
| `skills` | `resume_id` FK; `name`, `category`, `level` (1–5), `sort_order` | Cascade; matcher reads names for keyword overlap |

### Intelligence and sharing

| Table | Key columns | Rules |
|---|---|---|
| `resume_versions` | `resume_id` FK; `label`; `change_note`; `snapshot_json`; `created_by` nullable FK | Restore runs in a transaction and first writes a safety snapshot; old versions pruned to `plans.limits_json.versions_kept` |
| `job_targets` | `resume_id` FK; `company`, `title`; `description`; `match_score` TINYINT 0–100; `matched_json`, `missing_json` | Score is a local overlap indicator, not an ATS ranking |
| `suggestions` | `user_id` FK; `resume_id` nullable FK (`SET NULL`); `section_type`; `source` `local|api`; `status` `pending|accepted|rejected`; `title`, `body`; `accepted_at`, `rejected_at` | Pending wording never enters rendered resume; rejected rows excluded; 180-day rejected pruning in cron |
| `share_tokens` | `resume_id` FK; `created_by` FK; `token_hash` unique SHA-256; `expires_at`; `revoked_at`; `view_count` | Plaintext token returned once on issue; lookup rejects missing/expired/revoked/archived resumes |
| `cover_letters` (migration 002) | `user_id` FK; `resume_id` nullable `SET NULL`; `job_target_id` nullable; `salutation`, `body`, `closing`; `status` `draft|final` | Pro-gated; generated from persisted resume facts |

### Platform operations

| Table | Purpose |
|---|---|
| `audit_logs` | Actor, action, entity, hashed IP; indexes on time/entity/user; no passwords or tokens |
| `notifications` | User-readable messages with `read_at`; user cascade |
| `settings` | Key/value JSON; DB overrides config file for non-secret keys |
| `webhook_events` | Provider event dedupe `(provider,event_id)`, status and attempts; reserved for verified payment/provider callbacks |
| `job_queue` | Async jobs with `run_after`, attempts and errors; stalled rows marked failed by cron |
| `rate_limits` | Bucket + identifier window counters; login/reset/contact throttling |
| `contact_messages` | Public contact form entries with hashed IP and review status |

## Migrations and recovery

1. Fresh install: `schema.sql`, then every file in `database/migrations/` sorted by name, then `bootstrap_seed.sql`.
2. Add a new forward-only file (e.g. `003_*.sql`) after testing on a scratch database; do not edit released migrations destructively.
3. Rollback for `002_add_cover_letters.sql` (manual): `DROP TABLE cover_letters;` after taking a backup.
4. Backup:
   ```bash
   mysqldump --single-transaction --routines --default-character-set=utf8mb4 resume_builder > backup-YYYYMMDD.sql
   ```
   Restore: create an empty database, import the dump, run migrations newer than the dump, verify the installer/admin login, then restart the web server.
5. `scripts/cron/cleanup.php` revokes expired share links, deletes expired reset tokens older than one day, prunes aged rejected suggestions, and fails stalled queue rows.
