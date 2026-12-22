# Northcrest Phase 2 — Database Preparation

**Status:** Prepared for review; no SQL executed  
**Date:** 22 December 2026  
**Repository:** `tkprodesign/ups-logistics`  
**Branch:** `staging/northcrest-preview`  
**Database boundary:** `b4_41126489_nfc` only

## 1. Phase 1 evidence carried forward

The protected, read-only audit verified the selected database identity and reported:

- 12 existing core tables
- 116 columns
- 14 foreign keys
- 55 index entries
- Seven proposed KYC tables absent
- Estimated row total: 0 (storage-engine estimate, not exact row counts)

The audit read metadata only. It did not inspect customer rows or financial transactions. All 12 existing core tables were present. The migration must preserve them and their relationships.

## 2. Migration prepared

Version: `northcrest_kyc_001`

The SQL adds exactly seven tables:

1. `kyc_applications`
2. `kyc_personal_details`
3. `kyc_employment_details`
4. `kyc_addresses`
5. `kyc_next_of_kin`
6. `kyc_documents`
7. `kyc_review_events`

The migration uses ordinary MySQL DDL, InnoDB, `utf8mb4_unicode_ci`, UUID `CHAR(36)` foreign keys, and conventional indexes. It avoids JSON columns, generated columns, partial indexes, PostgreSQL syntax, and MySQL CHECK constraints so it does not depend on newer database features.

The migration is stored under `northcrest/database/.private/migrations/`; the existing `.private/.htaccess` denies direct HTTP access to that directory tree.

## 3. Data protection decisions

- No SSN/NI/SIN field is included. Collection is deferred until necessity, lawful basis, retention, encryption and access controls are established.
- No identity-document bytes are stored in MySQL. The document table stores metadata and a private storage key only.
- The actual private upload directory and its permissions must be verified before document uploads are implemented.
- KYC residential address and next-of-kin information remain separate from `users.address` and financial `beneficiaries`.
- Account product selection is stored separately from `users.account_type`.
- No financial account, account number, balance, or statement is created by KYC registration.
- Historical applications are retained; foreign keys use restrictive deletion behavior for KYC records.
- Review-event metadata is TEXT rather than JSON for broad MySQL compatibility and must contain no secrets or full identity numbers.

## 4. Important MySQL execution behavior

MySQL DDL statements implicitly commit. The seven-table migration is therefore not transaction-atomic. The version marker is inserted only after all seven table creations succeed.

The SQL intentionally uses plain `CREATE TABLE`, not `CREATE TABLE IF NOT EXISTS`. If a partial run occurs, the operator must inspect which tables exist and reconcile the state before continuing; blindly rerunning the whole file is unsafe.

The rollback reference drops only the seven new KYC tables and removes the migration marker. It is destructive to KYC data and must never be run without explicit approval, a verified backup, and a retention check.

## 5. Live compatibility preflight (22 December 2026)

The protected preflight was submitted against the intended staging database. It confirmed:

- MariaDB `11.8.10` and PHP `8.4.29`.
- The connected database identity is `b4_41126489_nfc`.
- `users.id` is `CHAR(36) NOT NULL`, primary key, `utf8mb4_unicode_ci`.
- `schema_migrations.version` is `VARCHAR(100) NOT NULL`, primary key, `utf8mb4_unicode_ci`; `applied_at` is `DATETIME NOT NULL`.
- All 12 existing tables use InnoDB and `utf8mb4_unicode_ci`.
- The server-level default charset is `latin1`, but the live tables and all migration-created tables explicitly use `utf8mb4`; the migration does not rely on the server default.
- SQL mode was reported empty. The migration uses no SQL-mode-dependent features.

The migration's seven child tables explicitly set `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`; their `CHAR(36)` foreign-key columns therefore match the live `users.id` definition. The migration marker insert was also hardened to provide `applied_at` explicitly rather than relying on a column default.

## 6. Pre-execution checks still required

- A fresh database export and a demonstrated restore test. ByetHost's published terms place backup responsibility on the account holder and state that it does not provide restores from its archives; the export/restore path must therefore be independently verified before DDL. See [ByetHost backup terms](https://byet.host/terms-of-service).
- Whether the hosting account provides a suitable private storage location for KYC documents and sufficient quota.
- Approved KYC field requirements, document-side rules, retention policy, and reviewer permission model.
- A final check for name collisions or schema changes immediately before execution.

## 7. Execution boundary

No database connection, DDL, installer, migration, rollback, live file upload, or production deployment was performed as part of Phase 2 preparation.

Before execution, obtain explicit approval after reviewing this migration and confirming the backup and preflight checks. Run only against the Northcrest staging database first. Never point this migration at the VLG database or production without separate authorization.

## 8. Files

- `northcrest/database/.private/migrations/20261222_northcrest_kyc_001.sql`
- `northcrest/database/.private/migrations/20261222_northcrest_kyc_001_rollback.sql`
