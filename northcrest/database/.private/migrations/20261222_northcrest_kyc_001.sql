-- Northcrest KYC schema migration
-- Version: northcrest_kyc_001
-- Target database: b4_41126489_nfc
-- MySQL/InnoDB only. Prepared for review; DO NOT execute until approved.
-- Preflight: verify selected DB, exact live schema, restorable backup, and MySQL version.
-- This file intentionally omits SSN/NI/SIN collection until lawful necessity is established.
-- MySQL DDL implicitly commits; this migration is additive, not transaction-atomic.

CREATE TABLE kyc_applications (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'draft',
    current_step TINYINT UNSIGNED NOT NULL DEFAULT 1,
    submitted_at DATETIME NULL,
    reviewed_at DATETIME NULL,
    reviewed_by CHAR(36) NULL,
    decision_reason TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_kyc_app_user_created (user_id, created_at),
    KEY idx_kyc_app_status_submitted (status, submitted_at),
    KEY idx_kyc_app_reviewer_reviewed (reviewed_by, reviewed_at),
    CONSTRAINT fk_kyc_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_kyc_app_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_personal_details (
    application_id CHAR(36) NOT NULL,
    legal_name VARCHAR(255) NOT NULL,
    title VARCHAR(40) NULL,
    gender VARCHAR(40) NULL,
    postal_code VARCHAR(24) NULL,
    date_of_birth DATE NULL,
    phone VARCHAR(40) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_kyc_personal_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_employment_details (
    application_id CHAR(36) NOT NULL,
    account_type_code VARCHAR(32) NULL,
    employment_type_code VARCHAR(40) NULL,
    annual_income_band VARCHAR(40) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_kyc_employment_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_addresses (
    application_id CHAR(36) NOT NULL,
    address_line VARCHAR(255) NULL,
    city VARCHAR(120) NULL,
    state_province VARCHAR(120) NULL,
    nationality VARCHAR(80) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_kyc_address_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_next_of_kin (
    application_id CHAR(36) NOT NULL,
    legal_name VARCHAR(255) NULL,
    address VARCHAR(255) NULL,
    relationship VARCHAR(80) NULL,
    age TINYINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_kyc_next_of_kin_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_documents (
    id CHAR(36) NOT NULL,
    application_id CHAR(36) NOT NULL,
    document_type VARCHAR(32) NOT NULL,
    document_slot VARCHAR(24) NOT NULL,
    storage_key VARCHAR(500) NOT NULL,
    original_filename VARCHAR(255) NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size_bytes INT UNSIGNED NOT NULL,
    sha256_hash CHAR(64) NOT NULL,
    verification_status VARCHAR(24) NOT NULL DEFAULT 'pending',
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_kyc_documents_application_type (application_id, document_type),
    KEY idx_kyc_documents_status_uploaded (verification_status, uploaded_at),
    CONSTRAINT fk_kyc_documents_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kyc_review_events (
    id CHAR(36) NOT NULL,
    application_id CHAR(36) NOT NULL,
    reviewer_id CHAR(36) NULL,
    event_type VARCHAR(32) NOT NULL,
    from_status VARCHAR(24) NULL,
    to_status VARCHAR(24) NULL,
    reason TEXT NULL,
    metadata TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_kyc_review_application_created (application_id, created_at),
    KEY idx_kyc_review_reviewer_created (reviewer_id, created_at),
    CONSTRAINT fk_kyc_review_application FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE RESTRICT,
    CONSTRAINT fk_kyc_review_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Record the version only after all seven CREATE TABLE statements succeed.
INSERT INTO schema_migrations (version, applied_at)
VALUES ('northcrest_kyc_001', CURRENT_TIMESTAMP);
