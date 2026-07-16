# Phase 3 — Documents, KYC & compliance workflow

**Status:** ✅ Complete · **Date:** 2026-06-16

Attach and verify documents, run an onboarding/compliance workflow, and flag expiring docs.

---

## What was built

### Documents
- `Document` model — polymorphic `documentable` (clients, stakeholders, later investments),
  `Auditable`, soft-deleting. Type/status enums, private-disk storage pointer, expiry,
  uploader/verifier, rejection reason. Scopes: `pending()`, `expiringSoon($days)`,
  `pastExpiry()`. The storage `path` is excluded from the audit diff.
- Enums: `DocumentType` (id_passport, proof_of_address, bank_statement, contract,
  signed_agreement, other; `requiredForKyc()` = ID + proof of address) and `DocumentStatus`
  (pending/verified/rejected/expired).
- **Secure storage & download:** files go to the private `local` disk
  (`storage/app/private/documents`). They are **only** served via
  `Document::temporaryDownloadUrl()` → a 5-minute `temporarySignedRoute`, behind the
  `auth` + `signed` middleware **and** a `download` policy check. A leaked link is useless
  to an unauthorized user.

### KYC / onboarding state machine
- `KycStatus` enum (pending → in_review → approved/rejected; rejected can re-open) with
  `canTransitionTo()` guards.
- `ComplianceCase` (one per client, auto-created on client creation) tracks the review:
  status, submitted/reviewed timestamps, reviewer, decision reason.
- Actions (transitions, audited): `SubmitForReview`, `ApproveOnboarding`
  (**requires the KYC checklist complete**, runs in a transaction, activates the client via
  `ChangePartyStatus`), `RejectOnboarding`. Document review: `VerifyDocument`,
  `RejectDocument`. Invalid transitions throw `InvalidStateTransition`.
- `Client::kycChecklist()` computes verified vs missing required document types.

### Expiry handling
- `documents:flag-expired` console command (scheduled daily 02:00 in `routes/console.php`)
  transitions verified, past-expiry documents to `expired`. "Expiring soon (30 days)" is a
  toggle filter on the document queue (notification *delivery* is Phase 10).

### Authorization
- `DocumentPolicy` (subject `document`; `verify`/`download` abilities; RM record-level
  scoping) and `ComplianceCasePolicy` (subject `kyc`; `submit` = client.edit, `decide` =
  kyc.approve; RM scoping). Auto-discovered.

### Filament UI (Compliance nav group)
- `DocumentsRelationManager` (on clients & stakeholders): private `FileUpload`, verify /
  reject / signed-download actions. Captures size + mime on upload.
- `DocumentResource` — global verification queue (no create), filters incl. expiring-soon,
  nav badge = pending count.
- `ComplianceCaseResource` — onboarding queue with submit → approve/reject actions
  (approve surfaces the "KYC incomplete" error as a notification), nav badge = in-review count.

### Seeders / factories / tests
- `DocumentFactory`, `ComplianceCaseFactory`; `PartySeeder` now uploads KYC docs and
  submits the first few clients for review (demo-ready queue).
- Tests (62 total; +15 this phase): verify/reject, expiry flagging + expiring-soon scope,
  the full onboarding state machine incl. the incomplete-KYC and invalid-transition guards,
  and signed-download security (valid signed+authorized → 200; unsigned → 403; authorized-
  signature-but-no-permission → 403). Plus Filament render/authorization.

## Assumptions & deviations
- The `local` disk is private in Laravel 11 (`storage/app/private`); no extra disk config
  needed. Production would point this at S3 with private visibility.
- Onboarding cases are **auto-created per client**; "submit for review" is the RM's action,
  "approve/reject" is compliance's (kyc.approve = Admin/Super Admin in the seeded matrix).
- Expiry job only flags `expired`; reminder notifications for *upcoming* expiry are Phase 10.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (documents + onboarding cases seeded)
- [x] Full suite green (62 passed)
- [x] Upload → verify → approve onboarding works; downloads signed & access-controlled
- [x] `Document` / `ComplianceCase` audited; transitions recorded
- [x] README status updated

## Notes for Phase 4 (the ledger)
- Documents already attach to investments via the polymorphic `documentable` morph — Phase 6
  investments can reuse `DocumentsRelationManager`.
- Clients are the wallet owners. Phase 4 `Account` should `morphTo` an owner; `Client` is the
  primary owner type (stakeholders optional).
- Reuse `InvalidStateTransition` for the ledger/transaction state machine.
- The signed-URL + policy download pattern is the template for any future private file
  (e.g. generated PDF statements in Phase 9).
