# Northcrest — Signup and KYC Replacement Scope

**Status:** Proposed scope — not implemented  
**Prepared:** 22 December 2026  
**Target branch:** `staging/northcrest-preview`  
**Repository:** `tkprodesign/ups-logistics` (Egypt)  
**Reference:** `maintenance/archive/northfieldcrest-signup-kyc-reference/README.md`  
**Database:** Northcrest-only database, `b4_41126489_nfc`

## 1. Decision

The NorthfieldCrest-inspired five-stage onboarding becomes the design reference for Northcrest's customer onboarding. The existing signup implementation is put aside for this Northcrest work; it is not deleted, overwritten, or repurposed.

Important repository distinction:

- The root `/signup` and `/login` PHP handlers currently inspected are Veteran Logistics Group handlers backed by the shared VLG `users` schema. They are not the Northcrest authentication implementation.
- Northcrest has a separate database installer under `northcrest/database/install.php`, with a UUID-based `users` table and its own banking tables.
- All Northcrest implementation work stays on `staging/northcrest-preview`. Canaan (`codywoods8899/nothcrestbank`) remains read-only. Do not touch the VLG production flow or the `main` deployment branch.

## 2. Target customer journey

1. **Create login account** — collect only the minimum credentials needed to establish a customer identity.
2. **Verify email** — complete the email verification step before KYC access.
3. **Start KYC** — create a draft KYC application linked to the authenticated Northcrest user.
4. **Complete five stages** — Personal → Employment → Address → Next of Kin → Documents.
5. **Review submission** — show a clear summary and require an explicit confirmation before submission.
6. **Admin review** — application enters review; authorized staff can approve, reject, or request corrections with a recorded reason.
7. **Access decision** — banking/account-opening features remain gated until the KYC application is approved. Do not create a financial account merely because a user has registered or saved a draft.

The UI may visually follow the observed stepper and Previous / Next Step pattern, but Northcrest must use its own brand, original copy, and accurate legal disclosures. Do not copy NorthfieldCrest branding, identity claims, terms, or regulated-status claims.

## 3. Five-stage form scope

### Stage 1 — Personal

Observed reference field categories:

- Name
- Email
- Phone
- Title
- Gender
- ZIP code
- Date of birth

Implementation notes:
- Reinspect the reference before finalizing exact labels, order, allowed options, and required/optional status; the original notes do not contain the complete Stage 1 schema.
- Email should remain tied to the verified login identity unless an explicit email-change flow is designed.
- Avoid silently overwriting verified login contact details with KYC form values.

### Stage 2 — Employment

Fields observed:

- State Security Number (SSN/NI/SIN)
- Account Type: Checking, Savings, Fixed Deposit, Current, Crypto Currency, Business, Non Resident, Corporate Business, Investment
- Type of Employment: Self Employed, Public/Government Office, Private/Partnership Office, Business/Sales, Trading/Market, Military/Paramilitary, Politician/Celebrity
- Annual Income Range: the ranges recorded in the reference document.

Implementation notes:
- Use stable machine codes for account and employment categories; display human-readable labels separately.
- Do not store a raw SSN/NI/SIN in plaintext. Before collecting it, confirm the lawful purpose, data minimization, retention period, access controls, and whether the product genuinely needs the full identifier. If collection is required, use application-level encryption and tightly restricted access; otherwise store only a verified token or last four digits where legally appropriate.
- Income bands should be stored as a selected range code, not parsed from display text.

### Stage 3 — Address

Observed fields:

- Address Line
- City
- State/Province
- Nationality

Keep the KYC residential address separate from any general contact/profile address.

### Stage 4 — Next of Kin

Observed fields:

- Beneficiary Legal Name
- Next of Kin Address
- Relationship
- Age

Store age as a validated numeric value, not free-form text. Do not treat the next-of-kin record as a banking beneficiary or payment recipient automatically.

### Stage 5 — Documents

Observed document categories:

- International Passport
- National ID
- Driver's License

Observed required uploads:

- Document Front Side — PNG/JPG/PDF, maximum 5 MB
- Document Back Side — PNG/JPG/PDF, maximum 5 MB
- Passport Photograph — PNG/JPG, maximum 5 MB

Implementation notes:
- Validate MIME type from file contents, extension, file size, and upload errors on the server.
- Store files outside the public web root or in a private object store. Never expose raw storage paths or public, guessable document URLs.
- Record document metadata in the database; do not store binary document contents in SQL.
- Use generated storage keys, malware scanning where available, access logging, and least-privilege review access.
- The reference showed all three upload slots as required. Confirm whether front/back requirements vary by selected document type before coding.

## 4. Functional requirements

### Customer experience
- Responsive layout for mobile, tablet, and desktop.
- Visible five-step progress indicator and current-stage heading.
- Previous / Next navigation.
- Server-side validation on every stage.
- Save draft progress after each valid stage; safely resume after logout or session expiry.
- Prevent submission until all required fields and documents pass validation.
- Show a review/confirmation screen before final submission.
- After submission, show a status page: Submitted, Under Review, Changes Requested, Approved, or Rejected.
- If changes are requested, show only the fields/documents needing correction and preserve previously accepted information.

### Authentication and security
- Use the Northcrest authentication identity and UUID user IDs, not the VLG integer user IDs.
- Require authenticated, email-verified sessions for KYC editing and submission.
- CSRF protection on state-changing requests; secure session cookies; authorization checks on every application/document request.
- Enforce ownership checks so one customer cannot read or edit another customer's KYC application.
- Rate-limit sensitive actions and log security-relevant events without logging secrets or full identity numbers.
- Do not rely on client-side validation or hidden form fields for authorization.

### Admin review
- Separate, permission-checked queue for submitted applications.
- Search/filter by status and submission date; show only the minimum identity data needed for review.
- View documents through authenticated, time-limited access.
- Record reviewer, timestamp, decision, reason, and requested corrections.
- Preserve review history; do not silently overwrite earlier decisions.
- Approval must be an explicit admin action. No automatic approval based only on completed fields.

### Out of scope for this phase
- Actual banking operations, balances, cards, transfers, or account funding.
- Automatic credit/loan eligibility decisions.
- Real identity-provider integrations until a provider and compliance basis are selected.
- Reusing NorthfieldCrest's exact copy, branding, or legal terms.
- Production deployment or any live customer migration.

## 5. Acceptance criteria

- A new test user can create an account and verify email without receiving banking access prematurely.
- The user can complete each of the five KYC stages and resume a saved draft.
- Invalid or incomplete stages cannot be advanced or submitted.
- Uploaded files meet server-enforced type and size limits and are stored privately.
- A customer cannot access another customer's KYC records or documents.
- Submission changes the application to a review state and is visible in the admin queue.
- Only an authorized reviewer can approve, reject, or request changes; each decision is auditable.
- Approval changes the access gate predictably; rejection or pending review does not.
- Existing Northcrest users, financial records, authentication, and the separate VLG production system remain intact.
- Desktop, tablet, and mobile behavior is tested before acceptance. Current reference evidence is desktop-only.

## 6. Delivery sequence

1. Confirm the Northcrest auth routes and admin authorization model.
2. Review the live Northcrest database table/column inventory read-only and take a verified backup.
3. Approve the database design in `NORTHCREST-KYC-DATABASE-PLAN.md`.
4. Add versioned, additive schema migration(s) on the staging branch; do not run them against a live database yet.
5. Implement draft-save APIs and the five-stage customer UI.
6. Implement private document storage and access controls.
7. Implement admin review queue and audit history.
8. Test fresh-user, existing-user, incomplete, resubmission, document, and authorization paths.
9. Verify staging end-to-end at mobile/tablet/desktop widths.
10. Obtain explicit approval before any production deployment or live database migration.

## 7. Known evidence gaps

- Stage 1 exact labels/options and validation were not fully captured.
- Responsive inspection has only been completed at 1440 × 934 CSS pixels.
- Draft persistence, resume behavior, and admin approval behavior on the reference site have not been verified.
- Exact document-side requirements by document type need confirmation.

These are open research items, not assumptions to silently fill in.
