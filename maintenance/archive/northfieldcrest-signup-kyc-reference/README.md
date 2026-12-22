# NorthfieldCrest Signup & KYC Observation

**Observed:** 22 December 2026  
**Purpose:** Reference material for a later rebuild of the signup and account-verification experience. This is an observation record, not an implementation specification.

## Scope and safety

- Signed into the existing test account using the connected Bitwarden credential.
- Inspected the account verification/KYC wizard.
- Did not enter KYC data, upload identity documents, accept declarations, or submit the application.
- The signup/KYC process was inspected at a desktop viewport of **1440 × 934 CSS pixels** (device pixel ratio 2).
- Tablet and mobile viewport checks were **not completed**. Do not treat responsive behavior as verified.

## Observed journey

The verification wizard is titled **Complete Your Profile** and describes the purpose as regulatory compliance and account security. Its five progress stages are:

1. Personal
2. Employment
3. Address
4. Next of Kin
5. Documents

### Stage 1 — Personal

The Personal stage was present in the wizard. The observed field categories included:

- Name
- Email
- Phone
- Title
- Gender
- ZIP code
- Date of birth

The exact labels, order, input types, validation rules, and option lists were not fully captured in the available notes. Reinspect before implementing.

### Stage 2 — Employment

Section headings: **Account Verification**, **Complete Your Profile**, and **Employment Information**.

Helper text: “For loan facilities and account verification”.

Fields observed:

- State Security Number (SSN/NI/SIN) — text input
- Account Type — dropdown:
  - Checking Account
  - Savings Account
  - Fixed Deposit Account
  - Current Account
  - Crypto Currency Account
  - Business Account
  - Non Resident Account
  - Corporate Business Account
  - Investment Account
- Type of Employment — dropdown:
  - Self Employed
  - Public/Government Office
  - Private/Partnership Office
  - Business/Sales
  - Trading/Market
  - Military/Paramilitary
  - Politician/Celebrity
- Annual Income Range — dropdown:
  - $100 - $500
  - $700 - $1,000
  - $1,000 - $2,000
  - $2,000 - $5,000
  - $5,000 - $10,000
  - $15,000 - $20,000
  - $25,000 - $30,000
  - $30,000 - $70,000
  - $80,000 - $140,000
  - $150,000 - $300,000
  - $300,000 - $1,000,000+

Buttons: Previous / Next Step.

A blank Next Step attempt did not advance. No explicit validation message was captured; required-field behavior should be retested with a controlled test account.

### Stage 3 — Address

Section: **Residential Address**  
Helper text: “Your location information for identification”.

Fields observed:

- Address Line — text
- City — text
- State/Province — text
- Nationality — text (pre-filled in the test account; personal value intentionally omitted)

Buttons: Previous / Next Step.

### Stage 4 — Next of Kin

Section: **Next of Kin**  
Helper text: “Registered beneficiary information”.

Fields observed:

- Beneficiary Legal Name — text
- Next of Kin Address — text
- Relationship — text
- Age — text

Buttons: Previous / Next Step.

### Stage 5 — Documents

Section: **Document Upload**  
Helper text: “Identity verification documents required”.

Document categories shown:

- Int'l Passport (selected)
- National ID
- Driver's License

Required uploads:

- Document Front Side — PNG/JPG/PDF, maximum 5 MB
- Document Back Side — PNG/JPG/PDF, maximum 5 MB
- Passport Photograph — PNG/JPG, maximum 5 MB

Guidelines displayed:

- Document must be valid and not expired.
- Image should be clear and all text readable.
- Avoid glare or shadows on the document.

Controls: Previous / Submit Application.

**Submit Application was not clicked.** No documents were uploaded.

## Other observations

- The wizard exposes Previous and Next Step navigation.
- The account reached the verification wizard after login.
- Persistence of partially completed stages was not established.
- Do not assume the user can leave after initial signup and resume later until that behavior is separately tested.
- Terms and Conditions were opened for inspection; this record does not attempt to reproduce the full legal text.

## Screenshot evidence — Skyvern artifact storage

The original screenshots were saved by Skyvern under:

`/root/.skyvern/artifacts/2026-12-22/pbs_611090012831377532/`

Known screenshot files:

| Evidence | Artifact filename |
|---|---|
| Employment stage after a blank Next attempt | `screenshot_183358_002112.png` |
| Employment stage details | `screenshot_183449_759764.png` |
| Address stage | `screenshot_183735_179342.png` |
| Next of Kin stage | `screenshot_183828_105257.png` |
| Documents stage | `screenshot_183927_628996.png` |

Four additional screenshots were captured for earlier login/verification/terms screens, but their filenames were not available in the retained notes.

**Transfer status:** The screenshot files remain in Skyvern's artifact storage. The available GitHub file-writing integration accepts UTF-8 text and does not provide access to those remote artifact bytes, so the PNGs have not been copied into this repository. This document records their original location without pretending they are repository assets.

## Follow-up work before implementation

1. Export the original Skyvern PNG artifacts into this folder when an artifact download/transfer route is available.
2. Repeat the walkthrough at mobile and tablet widths and capture screenshots at each size.
3. Inspect Stage 1 labels/options precisely.
4. Test validation and persistence/resume behavior using a separate disposable test account.
5. Record the final submission and review/approval behavior only with explicit authorization and test data.

## Implementation caution

This is a third-party banking-style onboarding reference. Rebuild only the general interaction patterns and layout. Do not copy the institution's branding, wording, identity claims, legal text, or any sensitive data. Design a legitimate, transparent KYC flow with appropriate privacy, security, and regulatory review.
