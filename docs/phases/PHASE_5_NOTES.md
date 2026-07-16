# Phase 5 — Transactions UI & approval workflow

**Status:** ✅ Complete · **Date:** 2026-06-16

Makes the Phase-4 ledger operable by humans, with maker-checker approval.

---

## What was built

### Maker-checker model (one row, pending → settled)
A transaction is created **pending** with no ledger lines; on approval the balanced lines are
posted and it flips to **settled** (single row, no duplicate). The Ledger was refactored to
support this:
- `Ledger::writeEntries()` (extracted) — locks snapshots, writes immutable lines, updates
  snapshots, enforces the negative guard.
- `Ledger::post()` — creates a settled header + writeEntries (Phase-4 direct Actions).
- `Ledger::settle()` — posts entries into an **existing** pending header and settles it.

### Domain Actions (`app/Domain/Transactions`)
- `RecordTransactionRequest` (maker) — creates the pending header with `account_id`,
  `counter_account_id`, amount, payment method, bank reference; generates the reference.
- `ApproveTransaction` (checker) — enforces **approver ≠ initiator** (`SelfApprovalNotAllowed`)
  and pending status, builds the entries by type (deposit/withdrawal/transfer) via
  `SystemAccounts`, calls `Ledger::settle()`, and dispatches the matching ledger event.
- `RejectTransaction` — pending → rejected with reason; **no money moves**.
- `MarkReconciled` — settled → reconciled.

### Schema
`add_workflow_fields_to_transactions`: `account_id`, `counter_account_id`, `payment_method`,
`bank_reference`, `reconciliation_status` (+ `ReconciliationStatus` enum), `reconciled_at/by`,
`rejection_reason`, `rejected_by`.

### Authorization
- `TransactionPolicy` (subject `transaction`; `approve` from base, custom `reconcile` =
  `transaction.create`; update/delete hard-disabled — transactions aren't edited).
- `AccountPolicy` (subject `account`). Accountant = maker (`transaction.create`), Portfolio
  Manager/Admin = checker (`transaction.approve`) — straight from the Phase-1 matrix.

### Filament UI (Finance nav group)
- `TransactionResource`: filterable table (type, status, reconciliation, date range), nav
  badge = pending count, **New deposit / New withdrawal** header actions (modal create
  screens calling `RecordTransactionRequest`), row actions **approve / reject (reason) /
  mark reconciled / print**, bulk **mark reconciled** + **CSV export**, and a detail page with
  a read-only **ledger lines** relation manager showing the balanced entries.
- `AccountResource`: balances (from snapshot), **Open wallet** action (`OpenAccount`),
  freeze/activate.
- Per-transaction **printable voucher** (`/transactions/{id}/print`, policy-gated) — browser
  print → PDF; the queued letterheaded PDF engine is Phase 9.

### Tests (94 total; +10 this phase)
Full maker→checker→settled deposit (pending has no lines/balance; settled posts 2 lines &
moves money); **self-approval blocked**; rejected moves no money; can't approve a non-pending
txn; **insufficient-funds surfaced** when approving an overdrawing withdrawal; reconciliation;
resource render + per-role maker/checker/auditor authorization.

## Assumptions & deviations
- **PDF = browser print** for now (clean HTML voucher). dompdf/queued PDFs land in Phase 9.
- Money amounts in the UI are formatted with `Money::formatTo('en_US')` (ext-intl).
- Transfers are supported by the engine + approval builder; the UI exposes deposit/withdrawal
  create screens (transfer is driven by Phase 6 investment funding and can get its own screen
  later).
- Reconciliation permission maps to `transaction.create` (the accountant's grant), per the
  spec's "bulk mark-reconciled for accountants".

## Handoff checklist
- [x] `migrate:fresh --seed` clean
- [x] Full suite green (94 passed); approval state machine + self-approval block covered
- [x] maker→checker→settled works; rejected moves no money; reconciliation + exports work
- [x] No dead controls
- [x] README status updated

## Notes for Phase 6 (investments)
- Fund an investment with `TransferFunds` (Phase 4) from the client wallet to a **holding**
  system account (`SystemAccounts::holding($currency)`), or build it through the same
  maker-checker pattern (`RecordTransactionRequest` type=transfer + `ApproveTransaction`).
- `OpenAccount` opens wallets; investments will reference the client's wallet + a holding account.
- Reuse `InvalidStateTransition` for the investment lifecycle, and the `CsvExport` helper.
- Documents attach to investments via the existing polymorphic `documentable` morph.
