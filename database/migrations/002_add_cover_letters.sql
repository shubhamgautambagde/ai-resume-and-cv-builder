-- Migration 002: cover letters (Pro feature; linked to a resume or job target)
-- Apply after 001 baseline (schema.sql). Forward-only; rollback documented in README.

CREATE TABLE IF NOT EXISTS cover_letters (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    resume_id     INT UNSIGNED NULL,
    job_target_id INT UNSIGNED NULL,
    title         VARCHAR(160) NOT NULL DEFAULT 'Cover letter',
    salutation    VARCHAR(160) NOT NULL DEFAULT '',
    body          MEDIUMTEXT NOT NULL,
    closing       VARCHAR(160) NOT NULL DEFAULT 'Kind regards',
    status        ENUM('draft','final') NOT NULL DEFAULT 'draft',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_cl_user (user_id, status),
    KEY ix_cl_resume (resume_id),
    CONSTRAINT fk_cl_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_cl_resume FOREIGN KEY (resume_id) REFERENCES resumes (id) ON DELETE SET NULL,
    CONSTRAINT fk_cl_target FOREIGN KEY (job_target_id) REFERENCES job_targets (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rollback (manual, documented): DROP TABLE cover_letters;
