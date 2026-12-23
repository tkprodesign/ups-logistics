# Northcrest application portal

This is an isolated PHP application for customer registration, five-stage KYC onboarding, document handling and administrator review. It is deliberately separate from the legacy UPS Express application at the repository root.

## Runtime

- PHP 8.0+ with PDO MySQL, Fileinfo and mbstring.
- MySQL/MariaDB database b4_41126489_nfc.
- Apache with .htaccess support.
- HTTPS enabled.
- A working server mail transport for email verification.

## Private configuration

The application reuses the private Northcrest database configuration created for the database audit and migration:

northcrest/database/.private/northcrest-private.php

The file must return an array containing the existing keys host, name, user and pass. The database name is checked against b4_41126489_nfc before any application query is made.

Add these non-secret operational settings to that same private array:

- mail_from: verified sender address for verification emails.
- mail_from_name: optional sender label (defaults to Northcrest Bank).
- upload_max_bytes: optional upload limit (defaults to 5 MiB).

Do not commit the private configuration, credentials, customer records or uploaded documents. The .htaccess files deny direct HTTP access to private configuration and storage. If the hosting platform ignores .htaccess, move the private configuration and document storage outside the web root before enabling onboarding.

An alternative configuration file can be selected with the server environment variable NORTHCREST_APP_CONFIG. Database environment overrides are also supported through NORTHCREST_DB_HOST, NORTHCREST_DB_NAME, NORTHCREST_DB_USER and NORTHCREST_DB_PASS.

## Customer flow

1. Register with name, email and password.
2. Verify the email using a short-lived six-digit code.
3. Complete personal details.
4. Provide employment and account type information.
5. Provide residential address.
6. Provide next-of-kin details.
7. Upload identity and address documents, then submit.

The four information pages plus document submission form the five KYC stages. Applications are editable while draft or more_info_required; submitted applications are locked for customer editing.

## Administrator flow

- Provision an administrator using the CLI utility below.
- Review submitted applications.
- Download documents through the authenticated controller.
- Mark each document pending, verified or rejected.
- Mark an application under review, approve, reject or request more information.
- Every submission, document review and decision is recorded in kyc_review_events.

Approval is blocked until at least one identity document and one proof-of-address document have been verified.

## Provision the first administrator

Run from the northcrest/bin directory on the server (or another trusted CLI environment with the private configuration available):

NORTHCREST_ADMIN_PASSWORD='use-a-unique-strong-password' php create-admin.php 'Administrator Name' admin@example.com

Use a unique password of at least 16 characters. Do not expose the command in a web route or commit the password.

## Important boundary

This portal implements identity onboarding and review only. It does not create deposit accounts, accept deposits, move money, issue cards, or provide payment services. Do not onboard real customers or describe the bank as operational until the organisation's legal, regulatory, security, privacy and operational readiness has been independently established.

Before launch, add production rate limiting, malware scanning for uploaded files, verified SMTP delivery, backup/restore drills, security testing and a privacy/retention policy. The current upload validation checks MIME type and size but is not malware scanning.
