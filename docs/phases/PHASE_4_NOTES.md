# Phase 4 ⚠️ — Ledger & wallet core (the financial spine)

**Status:** ✅ Complete · **Date:** 2026-06-16

A correct, immutable, double-entry ledger and the money-moving Actions. Models, services,
events and tests — no UI (that's Phase 5).

---

## Money rules — how they're enforced
- **No floats.** Money is stored as `amount_minor BIGINT` + `currency CHAR(3)` and wrapped by
  `App\Casts\MoneyCast` into a `brick/money` `Money`. A grep of `app/` for
  `toFloat|floatval|(float)|getAmount()` returns **nothing** — all arithmetic is on minor-unit
  integers via Money.
- **Single transaction.** Every move runs inside one `DB::transaction()` (`Ledger::post`).
- **Idempotency.** Each Action takes an idempotency key; `transactions.idempotency_key` is
  unique and `post()` returns the existing transaction on re-submission (no double-spend).
- **Locking.** `post()` does `lockForUpdate()` on each affected `balance_snapshots` row (in
  account-id order to avoid deadlocks) before reading/writing — serialising concurrent writers.
- **Negative-balance guard.** A post that would drive a non-`allow_negative` account below
  zero throws `InsufficientFunds` and rolls back.
- **Reference numbers** come from a dedicated Postgres sequence (`transaction_reference_seq`)
  → `TXN-000001`.

## Schema & DB-level invariants
- `accounts` (polymorphic nullable owner; system accounts have none), `balance_snapshots`
  (one per account, lockable running balance), `transactions` (journal header), `ledger_lines`
  (append-only entries; **no `updated_at`**).
- **CHECK** constraints: `amount_minor > 0` (sign lives in `direction`), valid direction.
- **Deferred constraint trigger** `ledger_lines_balanced` asserts each transaction's lines net
  to zero **per currency** at COMMIT (works for single- and, later, cross-currency).
- **Immutability trigger** `ledger_lines_immutable` rejects any UPDATE/DELETE on ledger lines.
  Mirrored at the app layer by the `Immutable` model trait.

## Domain
- `Ledger` (engine) + `Entry` value object + `SystemAccounts` resolver (external_clearing,
  fee_income, holding, suspense — one per currency, auto-created, `allow_negative`).
- Actions (`app/Domain/Ledger/Actions`): `OpenAccount`, `DepositFunds`, `WithdrawFunds`,
  `TransferFunds` (same-currency), `RecordFee`, `RecordAdjustment`, `ReverseTransaction`.
  Each validates currency, posts via the Ledger, and dispatches a domain event **only when the
  transaction was newly created** (idempotent re-submits don't re-fire).
- Events: `FundsDeposited/Withdrawn/Transferred`, `FeeRecorded`, `AdjustmentRecorded`,
  `TransactionReversed` (listeners arrive in Phases 8/10).
- Convention: **credit increases** an account balance, **debit decreases** (bank-statement
  style). Deposits debit clearing/credit the wallet; withdrawals do the reverse.

## Tests (84 total; +22 this phase)
Deposit→withdraw→transfer balances; exactly-two balanced lines; immutable lines (model **and**
DB trigger, update + delete); snapshot == sum-of-lines; idempotent re-submit = one transaction;
overdraw rejected + balance untouched; sequential over-withdraw can't go negative;
`allow_negative` permits negative; fee + credit/debit adjustment; reversal nets to zero and
preserves originals + blocks double-reverse; global per-currency zero-sum; unbalanced post
rejected before any DB write; `MoneyCast` round-trip.

## Assumptions & deviations
- **Concurrency test caveat.** True parallel double-withdraw can't be reproduced in-process on
  Windows under `RefreshDatabase` (the test runs in one rolled-back transaction). The
  *invariant* is tested (balance can never go negative) and the `lockForUpdate` that guarantees
  it under real concurrency is in place. Phase 12 can add a process-level race test on a
  committing harness.
- The **deferred balanced trigger** only fires at COMMIT, so `RefreshDatabase` tests (which
  roll back) exercise the **app-level** balance assertion; the **DB trigger** is exercised by
  `migrate:fresh --seed` (which commits real postings) and passed.
- Phase 4 Actions post **settled** transactions immediately. The Phase-5 maker-checker layer
  will create a pending intent and post on approval.
- `LedgerSeeder` gives every client a base-currency wallet with an opening deposit (and some a
  withdrawal) so later phases have balances.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (real postings through the trigger-guarded ledger)
- [x] Full suite green (84 passed); every Action + failure path covered
- [x] Ledger lines immutable by design (two layers); idempotency + negative guard proven
- [x] Reversal nets correctly, originals intact; global per-currency zero-sum holds
- [x] Zero float arithmetic on money (grep clean)
- [x] README status updated

## Notes for Phase 5 (transactions UI & approval)
- Build the maker-checker on top: an Accountant/RM **creates** a transaction intent (pending,
  no lines); a user with `transaction.approve` **approves**, which calls the relevant Phase-4
  Action (e.g. `DepositFunds`) to post the balanced lines and settle. Enforce approver ≠ initiator.
- `transaction.create` (Accountant/RM) and `transaction.approve` (Portfolio Manager/Admin)
  permissions already exist (Phase 1 matrix).
- `Account`, `Transaction`, `LedgerLine` need policies (`account`, `transaction` subjects exist).
- Reconciliation status field + bulk "mark reconciled" and per-transaction CSV/PDF export are
  Phase 5 additions on the `transactions` table (add a `reconciled_at`/`payment_method`/
  `bank_reference` migration).
- `config('ims.base_currency')` and `large_transaction_threshold_minor` are available.
