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

## 5. Pre-execution checks still required

These have not been established by the metadata-only Phase 1 audit:

- Exact MySQL/MariaDB server version and SQL mode.
- A fresh database backup and proof that it can be restored.
- Whether the hosting account permits a reliable backup/export and sufficient private file storage.
- Whether the live `users.id` and all referenced IDs remain `CHAR(36)` with matching character set/collation (the installer defines this; a final live-column comparison is required immediately before execution).
- Whether the live database already contains any name collisions or post-audit schema changes.
- Approved KYC field requirements, document-side rules, retention policy, and reviewer permission model.

## 6. Execution boundary

No database connection, DDL, installer, migration, rollback, live file upload, or production deployment was performed as part of Phase 2 preparation.

Before execution, obtain explicit approval after reviewing this migration and confirming the backup and preflight checks. Run only against the Northcrest staging database first. Never point this migration at the VLG database or production without separate authorization.

## 7. Files

- `northcrest/database/.private/migrations/20261222_northcrest_kyc_001.sql`
- `northcrest/database/.private/migrations/20261222_northcrest_kyc_001_rollback.sql`
