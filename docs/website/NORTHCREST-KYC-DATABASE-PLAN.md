# Northcrest — KYC Database Adjustment Plan

**Status:** Proposed additive design — no SQL has been applied  
**Target:** Northcrest database only, `b4_41126489_nfc`  
**Branch:** `staging/northcrest-preview`

## 1. Existing database baseline

The staging branch contains `northcrest/database/install.php`, a Northcrest-only installer restricted in code to database `b4_41126489_nfc`. It uses UUID-style `CHAR(36)` identifiers and InnoDB/utf8mb4.

The installer currently defines 12 tables:

- `users`
- `otp_codes`
- `refresh_tokens`
- `accounts`
- `transactions`
- `statements`
- `beneficiaries`
- `notifications`
- `site_settings`
- `transaction_edits`
- `schema_migrations`
- `sync_activity_logs`

Relevant existing `users` fields include `id`, `name`, `email`, `password_hash`, `account_type`, `email_verified`, `phone`, `address`, `role`, and `is_active`. Financial tables already reference the UUID user/account records.

This is a code-level schema review. The actual live table/column inventory and row counts still need a read-only check before migration; the installer source alone does not prove the live database is identical.

## 2. Design principles

- Keep authentication and financial tables intact.
- Add KYC data in separate tables linked to `users.id`.
- Use UUID `CHAR(36)` IDs to match the existing Northcrest schema.
- Support one user having multiple historical applications while enforcing only one editable draft/active review at a time in application logic.
- Store structured fields as typed columns; do not put the whole KYC form into one opaque JSON blob.
- Store document metadata in SQL and file bytes in private storage.
- Do not add raw SSN/NI/SIN or identity-document contents to ordinary user profile columns.
- Make migrations additive and versioned; never drop or rename existing user, account, transaction, or authentication columns as part of this phase.

## 3. Proposed tables

### A. `kyc_applications` — application lifecycle

| Column | Proposed type | Purpose |
|---|---|---|
| id | CHAR(36) PK | Application UUID |
| user_id | CHAR(36) FK users.id | Applicant |
| status | VARCHAR(24) | draft, submitted, under_review, changes_requested, approved, rejected |
| current_step | TINYINT UNSIGNED | Wizard position 1–5 |
| submitted_at | DATETIME NULL | Submission time |
| reviewed_at | DATETIME NULL | Latest review time |
| reviewed_by | CHAR(36) NULL FK users.id | Reviewer |
| decision_reason | TEXT NULL | Latest decision/request reason |
| created_at / updated_at | DATETIME | Lifecycle timestamps |

Indexes: `(user_id, created_at)`, `(status, submitted_at)`, and `(reviewed_by, reviewed_at)`.

Do not add a uniqueness constraint on `user_id` because historical applications must remain available. Enforce a single active draft/review application per user transactionally in the application service; confirm MariaDB version before considering generated-column uniqueness.

### B. `kyc_personal_details` — Stage 1

| Column | Proposed type | Purpose |
|---|---|---|
| application_id | CHAR(36) PK/FK | One personal record per application |
| legal_name | VARCHAR(255) | Name |
| title | VARCHAR(40) NULL | Title |
| gender | VARCHAR(40) NULL | Selected value |
| postal_code | VARCHAR(24) NULL | ZIP/postal code |
| date_of_birth | DATE NULL | Date of birth |
| phone | VARCHAR(40) NULL | KYC contact number if distinct from verified login phone |
| created_at / updated_at | DATETIME | Timestamps |

Do not duplicate email unless a documented requirement exists; the verified account email remains on `users`. Confirm exact Stage 1 fields/options before finalizing constraints.

### C. `kyc_employment_details` — Stage 2

| Column | Proposed type | Purpose |
|---|---|---|
| application_id | CHAR(36) PK/FK | Application |
| national_identifier_ciphertext | VARBINARY(1024) NULL | Encrypted identifier only if collection is justified |
| national_identifier_last4 | CHAR(4) NULL | Optional masked display aid |
| account_type_code | VARCHAR(32) | Stable code for selected account type |
| employment_type_code | VARCHAR(40) | Stable code for selected employment type |
| annual_income_band | VARCHAR(40) | Stable code for selected income band |
| created_at / updated_at | DATETIME | Timestamps |

The full national identifier must never be stored in plaintext. Encryption keys must be kept outside the repository and database, with rotation and access procedures. If the identifier is not legally/operationally necessary, omit it entirely. Never log its value.

Suggested account type codes: `checking`, `savings`, `fixed_deposit`, `current`, `crypto_currency`, `business`, `non_resident`, `corporate_business`, `investment`.

Suggested employment codes: `self_employed`, `public_government`, `private_partnership`, `business_sales`, `trading_market`, `military_paramilitary`, `politician_celebrity`.

Income-band codes should map to the exact display ranges recorded in the reference notes. Do not use a numeric amount derived from a text label.

### D. `kyc_addresses` — Stage 3

| Column | Proposed type | Purpose |
|---|---|---|
| application_id | CHAR(36) PK/FK | Application |
| address_line | VARCHAR(255) | Residential address |
| city | VARCHAR(120) | City |
| state_province | VARCHAR(120) | State/province |
| nationality_code | VARCHAR(3) NULL | ISO code where validated; otherwise use a reviewed VARCHAR field |
| created_at / updated_at | DATETIME | Timestamps |

Keep this separate from `users.address` so KYC residence does not silently overwrite a general profile/contact address.

### E. `kyc_next_of_kin` — Stage 4

| Column | Proposed type | Purpose |
|---|---|---|
| application_id | CHAR(36) PK/FK | Application |
| legal_name | VARCHAR(255) | Beneficiary legal name |
| address | VARCHAR(255) | Address |
| relationship | VARCHAR(80) | Relationship |
| age | TINYINT UNSIGNED | Validated age |
| created_at / updated_at | DATETIME | Timestamps |

This is KYC next-of-kin data only. It must not automatically create a row in the existing financial `beneficiaries` table.

### F. `kyc_documents` — Stage 5

| Column | Proposed type | Purpose |
|---|---|---|
| id | CHAR(36) PK | Document UUID |
| application_id | CHAR(36) FK | Application |
| document_type | VARCHAR(32) | passport, national_id, driver_license |
| document_slot | VARCHAR(24) | front, back, passport_photo |
| storage_key | VARCHAR(500) | Private generated storage key |
| original_filename | VARCHAR(255) NULL | Sanitized display name only |
| mime_type | VARCHAR(100) | Server-detected MIME |
| file_size_bytes | INT UNSIGNED | Validated size |
| sha256_hash | CHAR(64) | Integrity/deduplication check |
| verification_status | VARCHAR(24) | pending, accepted, rejected |
| uploaded_at | DATETIME | Upload time |

Indexes: `(application_id, document_type)` and `(verification_status, uploaded_at)`.

Do not store file bytes in MySQL. Do not expose `storage_key` directly to the browser. Enforce a 5 MB limit and the reference's per-slot formats on the server. Determine whether both front/back sides are required for every document type before implementation.

### G. `kyc_review_events` — admin audit trail

| Column | Proposed type | Purpose |
|---|---|---|
| id | CHAR(36) PK | Event UUID |
| application_id | CHAR(36) FK | Reviewed application |
| reviewer_id | CHAR(36) NULL FK users.id | Admin/reviewer |
| event_type | VARCHAR(32) | submitted, opened, changes_requested, approved, rejected, document_accepted, document_rejected |
| from_status / to_status | VARCHAR(24) NULL | State transition |
| reason | TEXT NULL | Decision/correction reason |
| metadata | JSON NULL | Non-sensitive event context only |
| created_at | DATETIME | Event time |

Append events; do not update or delete old decision events during ordinary review operations. Do not place full identity numbers, document contents, passwords, or secrets in metadata.

## 4. Relationship overview

- `users 1 → many kyc_applications`
- `kyc_applications 1 → 1 kyc_personal_details`
- `kyc_applications 1 → 1 kyc_employment_details`
- `kyc_applications 1 → 1 kyc_addresses`
- `kyc_applications 1 → 1 kyc_next_of_kin`
- `kyc_applications 1 → many kyc_documents`
- `kyc_applications 1 → many kyc_review_events`
- `users 1 → many kyc_review_events` as reviewer

All foreign keys should use the same UUID type and InnoDB. Decide deletion behavior carefully; for KYC records, prefer retention/archive policies over cascading deletion where legal obligations require preservation.

## 5. User and financial account integration

- Do not add KYC fields to `users` simply to make the form easier.
- Do not overload the existing `users.account_type` field with the full KYC dropdown label. Store the selected account product in `kyc_employment_details.account_type_code`.
- Do not create `accounts`, routing numbers, account numbers, balances, or statements at registration/draft time.
- Gate account-opening and sensitive banking features by the latest approved KYC application.
- Approval should be a controlled service operation with an audit event. Any subsequent account creation must be separately defined and authorized.
- Existing `accounts`, `transactions`, `statements`, `beneficiaries`, OTP, and refresh-token data remain untouched by the KYC migration.

## 6. Migration sequence — proposed, not executed

1. Read-only inspect the actual selected database name, table names, columns, indexes, foreign keys, and row counts. Verify it is exactly `b4_41126489_nfc`.
2. Create and verify a restorable database backup.
3. Confirm MariaDB/MySQL version, JSON support, storage permissions, private upload path, and encryption-key handling.
4. Finalize Stage 1 field definitions, national-identifier collection policy, document-side rules, and KYC retention policy.
5. Add the seven KYC tables using an additive migration, with UUID foreign keys to the existing Northcrest `users` table.
6. Record the migration version in the existing `schema_migrations` table.
7. Verify table definitions, foreign keys, indexes, and rollback/restore procedure on staging.
8. Test draft creation, step save/resume, submission, admin decisions, document access isolation, and user access gating.
9. Only after explicit approval, plan a production backup and controlled migration.

No live database changes are authorized or performed by this document.

## 7. Questions to resolve before writing the migration

- What exact Stage 1 field labels, option lists, and required flags will Northcrest use?
- Is collecting a full SSN/NI/SIN necessary and lawful for the intended jurisdiction and product?
- Which document types require one side versus two sides?
- What are the KYC retention/deletion rules and who may access uploaded files?
- What admin role/permission model will authorize reviewers?
- What should happen to already-existing Northcrest users: require KYC on next login, or allow a controlled grace state?
- Does approval alone unlock the account, or does a separate account-opening operation follow approval?

## 8. Safety rule

This is a proposal only. Do not run the installer, alter live tables, add KYC columns to the VLG database, migrate user records, or deploy to production as part of preparing this plan.
