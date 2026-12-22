-- Northcrest KYC rollback reference
-- Version: northcrest_kyc_001
-- DO NOT execute automatically.
-- Only use after a verified backup and explicit rollback approval.
-- First confirm the seven KYC tables contain no records that must be retained.
-- This removes only tables introduced by northcrest_kyc_001.
-- It does not alter any of the 12 pre-existing Northcrest core tables.

DROP TABLE IF EXISTS kyc_review_events;
DROP TABLE IF EXISTS kyc_documents;
DROP TABLE IF EXISTS kyc_next_of_kin;
DROP TABLE IF EXISTS kyc_addresses;
DROP TABLE IF EXISTS kyc_employment_details;
DROP TABLE IF EXISTS kyc_personal_details;
DROP TABLE IF EXISTS kyc_applications;

DELETE FROM schema_migrations
WHERE version = 'northcrest_kyc_001';
