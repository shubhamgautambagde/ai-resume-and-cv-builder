-- =====================================================================
-- ResumeForge — AI Resume & CV Builder
-- Clean-install schema for MySQL 8.0+ / MariaDB 10.6+ (InnoDB, utf8mb4)
-- Import: mysql -u <user> -p <database> < database/schema.sql
-- The installer (install/cli_install.php) runs this file after creating
-- the database and privileged user. Never run destructive imports on a
-- live database; the installer refuses to wipe existing data.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Access control: roles, permissions, role_permissions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(40) NOT NULL,
    label       VARCHAR(80) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`       VARCHAR(80) NOT NULL,
    label       VARCHAR(120) NOT NULL,
    category    VARCHAR(40) NOT NULL DEFAULT 'general',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id        INT UNSIGNED NOT NULL,
    permission_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Users, authentication, sessions, password resets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email            VARCHAR(190) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    full_name        VARCHAR(120) NOT NULL DEFAULT '',
    headline         VARCHAR(160) NOT NULL DEFAULT '',
    role_id          INT UNSIGNED NOT NULL,
    plan_id          INT UNSIGNED NULL,
    status           ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    last_login_at    TIMESTAMP NULL DEFAULT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_users_email (email),
    KEY ix_users_status (status),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    selector     VARCHAR(64) NOT NULL,
    token_hash   VARCHAR(255) NOT NULL,
    expires_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at      TIMESTAMP NULL DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reset_selector (selector),
    KEY ix_reset_user (user_id),
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_sessions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    token_hash     VARCHAR(255) NOT NULL,
    ip_hash        VARCHAR(255) NOT NULL DEFAULT '',
    user_agent     VARCHAR(255) NOT NULL DEFAULT '',
    last_active_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at     TIMESTAMP NULL DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_sessions_user (user_id, revoked_at),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Plans, subscriptions, usage, payments (gateway-agnostic; no card data)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plans (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`           VARCHAR(40) NOT NULL,
    name            VARCHAR(80) NOT NULL,
    price_monthly   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency        VARCHAR(3) NOT NULL DEFAULT 'INR',
    limits_json     MEDIUMTEXT NOT NULL,
    features_json   MEDIUMTEXT NOT NULL,
    active          TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plans_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent FK: skip when the constraint already exists (re-runnable schema import).
SET @fk_users_plan_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_users_plan');
SET @fk_users_plan_sql = IF(@fk_users_plan_exists = 0,
    'ALTER TABLE users ADD CONSTRAINT fk_users_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL',
    'DO 0');
PREPARE fk_users_plan_stmt FROM @fk_users_plan_sql;
EXECUTE fk_users_plan_stmt;
DEALLOCATE PREPARE fk_users_plan_stmt;

CREATE TABLE IF NOT EXISTS subscriptions (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id              INT UNSIGNED NOT NULL,
    plan_id              INT UNSIGNED NOT NULL,
    status               ENUM('pending','active','canceled','expired') NOT NULL DEFAULT 'pending',
    gateway              VARCHAR(40) NOT NULL DEFAULT 'none',
    gateway_ref          VARCHAR(190) NULL,
    current_period_start TIMESTAMP NULL DEFAULT NULL,
    current_period_end   TIMESTAMP NULL DEFAULT NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_sub_user (user_id, status),
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_events (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    event_type  VARCHAR(60) NOT NULL,
    count       INT UNSIGNED NOT NULL DEFAULT 1,
    meta_json   TEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_usage_user_type_time (user_id, event_type, created_at),
    CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id            INT UNSIGNED NOT NULL,
    subscription_id    INT UNSIGNED NULL,
    gateway             VARCHAR(40) NOT NULL,
    gateway_ref        VARCHAR(190) NULL,
    amount             DECIMAL(10,2) NOT NULL,
    currency           VARCHAR(3) NOT NULL DEFAULT 'INR',
    status             ENUM('pending','succeeded','failed','refunded') NOT NULL DEFAULT 'pending',
    provider_payload   MEDIUMTEXT NULL,
    receipt_sent_at    TIMESTAMP NULL DEFAULT NULL,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_txn_gateway_ref (gateway, gateway_ref),
    KEY ix_txn_user (user_id, status),
    CONSTRAINT fk_txn_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_txn_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Resume core: resumes, sections, employment, education, skills
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resumes (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    title         VARCHAR(160) NOT NULL DEFAULT 'Untitled resume',
    full_name     VARCHAR(120) NOT NULL DEFAULT '',
    job_title     VARCHAR(120) NOT NULL DEFAULT '',
    email         VARCHAR(190) NOT NULL DEFAULT '',
    phone         VARCHAR(40) NOT NULL DEFAULT '',
    location      VARCHAR(120) NOT NULL DEFAULT '',
    website       VARCHAR(190) NOT NULL DEFAULT '',
    summary       MEDIUMTEXT NULL,
    layout_key    ENUM('one_column','classic','modern') NOT NULL DEFAULT 'one_column',
    visibility    ENUM('private','public_link') NOT NULL DEFAULT 'private',
    status        ENUM('draft','completed','archived') NOT NULL DEFAULT 'draft',
    locale        VARCHAR(20) NOT NULL DEFAULT 'en_US',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_resumes_user_status (user_id, status),
    KEY ix_resumes_updated (user_id, updated_at),
    CONSTRAINT fk_resumes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resume_sections (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id     INT UNSIGNED NOT NULL,
    section_type  ENUM('summary','experience','education','skills','languages','custom') NOT NULL DEFAULT 'custom',
    title         VARCHAR(120) NOT NULL DEFAULT '',
    sort_order    INT NOT NULL DEFAULT 0,
    content       MEDIUMTEXT NULL,
    data_json     MEDIUMTEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_sections_resume (resume_id, sort_order),
    CONSTRAINT fk_sections_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employment (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id     INT UNSIGNED NOT NULL,
    company       VARCHAR(160) NOT NULL,
    role_title    VARCHAR(160) NOT NULL,
    location      VARCHAR(120) NOT NULL DEFAULT '',
    start_date    DATE NULL,
    end_date      DATE NULL,
    current       TINYINT(1) NOT NULL DEFAULT 0,
    bullets_json  MEDIUMTEXT NULL,
    sort_order    INT NOT NULL DEFAULT 0,
    KEY ix_employment_resume (resume_id, sort_order),
    CONSTRAINT fk_employment_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS education (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id     INT UNSIGNED NOT NULL,
    institution   VARCHAR(160) NOT NULL,
    degree        VARCHAR(120) NOT NULL DEFAULT '',
    field         VARCHAR(120) NOT NULL DEFAULT '',
    location      VARCHAR(120) NOT NULL DEFAULT '',
    start_date    DATE NULL,
    end_date      DATE NULL,
    details       TEXT NULL,
    sort_order    INT NOT NULL DEFAULT 0,
    KEY ix_education_resume (resume_id, sort_order),
    CONSTRAINT fk_education_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skills (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id   INT UNSIGNED NOT NULL,
    name        VARCHAR(80) NOT NULL,
    category    VARCHAR(60) NOT NULL DEFAULT 'General',
    level       TINYINT UNSIGNED NOT NULL DEFAULT 3,
    sort_order  INT NOT NULL DEFAULT 0,
    KEY ix_skills_resume (resume_id, sort_order),
    CONSTRAINT fk_skills_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Versions, job targets (JD matching), suggestions, share tokens
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resume_versions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id     INT UNSIGNED NOT NULL,
    label         VARCHAR(120) NOT NULL DEFAULT 'Version',
    change_note   VARCHAR(255) NOT NULL DEFAULT '',
    snapshot_json MEDIUMTEXT NOT NULL,
    created_by    INT UNSIGNED NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_versions_resume (resume_id, created_at),
    CONSTRAINT fk_versions_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE,
    CONSTRAINT fk_versions_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_targets (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id     INT UNSIGNED NOT NULL,
    company       VARCHAR(160) NOT NULL DEFAULT '',
    title         VARCHAR(160) NOT NULL DEFAULT '',
    description   MEDIUMTEXT NOT NULL,
    match_score   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    matched_json  TEXT NULL,
    missing_json  TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_targets_resume (resume_id, created_at),
    CONSTRAINT fk_targets_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suggestions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    resume_id     INT UNSIGNED NULL,
    section_type  VARCHAR(40) NOT NULL DEFAULT 'experience',
    source        ENUM('local','api') NOT NULL DEFAULT 'local',
    status        ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    title         VARCHAR(160) NOT NULL DEFAULT '',
    body          TEXT NOT NULL,
    payload_json  TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at   TIMESTAMP NULL DEFAULT NULL,
    rejected_at   TIMESTAMP NULL DEFAULT NULL,
    KEY ix_suggestions_user (user_id, status, created_at),
    KEY ix_suggestions_resume (resume_id, status),
    CONSTRAINT fk_sugg_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_sugg_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS share_tokens (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resume_id    INT UNSIGNED NOT NULL,
    token_hash   VARCHAR(255) NOT NULL,
    expires_at   TIMESTAMP NULL DEFAULT NULL,
    revoked_at   TIMESTAMP NULL DEFAULT NULL,
    view_count   INT UNSIGNED NOT NULL DEFAULT 0,
    created_by   INT UNSIGNED NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_share_hash (token_hash),
    KEY ix_share_resume (resume_id, revoked_at),
    CONSTRAINT fk_share_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE CASCADE,
    CONSTRAINT fk_share_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Operations: audit log, notifications, settings, webhooks, queue, limits
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NULL,
    actor_role    VARCHAR(40) NOT NULL DEFAULT 'guest',
    action        VARCHAR(80) NOT NULL,
    entity_type   VARCHAR(60) NOT NULL DEFAULT '',
    entity_id     VARCHAR(60) NULL,
    detail_json   TEXT NULL,
    ip_hash       VARCHAR(255) NOT NULL DEFAULT '',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_audit_time (created_at),
    KEY ix_audit_entity (entity_type, entity_id),
    KEY ix_audit_user (user_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    type       VARCHAR(40) NOT NULL DEFAULT 'info',
    title      VARCHAR(160) NOT NULL,
    body       TEXT NULL,
    read_at    TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_notif_user (user_id, read_at, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    `key`       VARCHAR(120) PRIMARY KEY,
    value_json  MEDIUMTEXT NOT NULL,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider     VARCHAR(40) NOT NULL,
    event_id     VARCHAR(190) NOT NULL,
    payload_json MEDIUMTEXT NOT NULL,
    status       ENUM('received','processing','processed','failed') NOT NULL DEFAULT 'received',
    attempts     INT UNSIGNED NOT NULL DEFAULT 0,
    error        VARCHAR(255) NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_webhook_provider_event (provider, event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_queue (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue        VARCHAR(60) NOT NULL DEFAULT 'default',
    payload_json MEDIUMTEXT NOT NULL,
    status       ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
    run_after    TIMESTAMP NULL DEFAULT NULL,
    attempts     INT UNSIGNED NOT NULL DEFAULT 0,
    last_error   VARCHAR(255) NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_queue_status (status, run_after)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket        VARCHAR(60) NOT NULL,
    identifier    VARCHAR(190) NOT NULL,
    hits          INT UNSIGNED NOT NULL DEFAULT 0,
    window_start  INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_rate_bucket_ident (bucket, identifier),
    KEY ix_rate_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    subject    VARCHAR(190) NOT NULL,
    body       MEDIUMTEXT NOT NULL,
    status     ENUM('new','read','archived') NOT NULL DEFAULT 'new',
    ip_hash    VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Data dictionary (high level)
-- users.email unique, normalized lower-case on write.
-- money columns: DECIMAL(10,2) + separate currency code; never FLOAT.
-- timestamps: stored in UTC (MySQL session time_zone '+00:00'), displayed
-- using the configured app timezone.
-- delete/retention: resumes cascade with user; soft-delete users via
-- status='deleted' + deleted_at; old versions pruned to plan limit by cron.
-- =====================================================================
