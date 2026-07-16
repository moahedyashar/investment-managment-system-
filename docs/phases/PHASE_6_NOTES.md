# Phase 6 — Investment products & investment lifecycle

**Status:** ✅ Complete · **Date:** 2026-06-16

Investable products and a client's investment lifecycle, funded through the ledger.

---

## What was built

### Models, enums, migrations
- `InvestmentProduct` — type, risk level, currency, min/max amount (Money), duration & lock-in
  (days), `expected_return_bps` / `early_exit_fee_bps` (basis points, integer math), status,
  reference `PRD-#####`. `isAmountWithinLimits()`.
- `Investment` — product + client + funding wallet + holding account, committed `amount` and
  `funded` (Money), expected/realized/unrealized return, status lifecycle, dates, `created_by`
  / `approved_by`, reference `INV-#####`. `isFullyFunded()`, `remainingToFund()`. Has
  documents/notes (polymorphic) and allocations.
- `InvestmentAllocation` — weighted (bps) lines for managed portfolios.
- Enums: `InvestmentProductType`, `ProductStatus`, `RiskLevel`, `InvestmentStatus`
  (draft → pending_approval → active → matured/exited → closed, with `canTransitionTo()`).

### Lifecycle Actions (`app/Domain/Investments`) — funded via the Phase-4 ledger
- `RegisterInvestment` — validates amount vs product limits (`InvestmentAmountOutOfRange`),
  resolves the holding account, computes expected return, creates a **draft**.
- `SubmitInvestmentForApproval` — draft → pending.
- `FundInvestment` — **TransferFunds wallet → holding** (partial or full), increments funded;
  refuses to exceed the committed amount; insufficient wallet funds propagate from the ledger.
- `ActivateInvestment` — checker step: pending → active, requires **fully funded** and
  **approver ≠ creator** (`SelfApprovalNotAllowed`); sets start/maturity dates.
- `MatureInvestment` — returns principal holding → wallet, marks matured.
- `ExitInvestment` — early exit: returns principal holding → wallet, then charges the product's
  early-exit fee (wallet → fee income via `RecordFee`); marks exited.
- Events: `InvestmentActivated/Matured/Exited`.

### Authorization & UI
- `InvestmentProductPolicy` (`investment_product`), `InvestmentPolicy` (`investment`).
  Portfolio Manager = approver (activate/mature/exit); RM/PM register; from the Phase-1 matrix.
- `InvestmentProductResource` (Investments group) — CRUD; amounts/rates entered in minor
  units / bps with helper text (admin config — a money input component is future polish).
- `InvestmentResource` — list + **New investment** (resolves the client's matching-currency
  wallet), row actions **submit / fund / activate / mature / exit**, allocations + documents +
  notes relation managers, detail infolist.

### Seeders / tests
- `InvestmentSeeder` — 4 open products; registers, funds and activates a $1,000 investment for
  the first few well-funded clients.
- Tests (105 total; +11 this phase): under-min/over-max rejection, funding debits wallet /
  credits holding, **partial funding**, over-commit refusal, full-funding-before-activation
  guard, self-activation block, activation sets dates, **early exit returns principal less fee**.

## Assumptions & deviations
- **One shared holding system account per currency** (per `SystemAccounts::holding`); each
  investment tracks its own `funded` amount. The double-entry holding balance aggregates all
  active investments.
- **Maturity returns principal immediately**; realized profit/return is **Phase 7** (profit
  distribution credits the wallet from a profit/income account, independent of principal).
- Product min/max & rates are entered as minor units / basis points in the admin form
  (functional, bug-free); a friendly money/percent input is a later UI polish.
- Funding uses fresh idempotency keys per call; the investment's `funded` total is the guard
  against over-funding.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (products + funded, active investments)
- [x] Full suite green (105 passed)
- [x] Funding moves money via the ledger; partial funding + early-exit reversal proven
- [x] Lifecycle guards (limits, full-funding, self-approval) enforced and tested
- [x] README status updated

## Notes for Phase 7 (fees, profit & distributions)
- Fee engine: attach fee rules to products/investments; charging posts a `fee` transaction via
  the existing `RecordFee` Action. The product already carries `early_exit_fee_bps` and an
  `expected_return_bps`.
- Profit distribution: on a **matured** investment, compute net profit and post `profit`
  transactions crediting client wallets (debit a profit/income system account — add an
  `AccountPurpose::ProfitDistribution` or reuse fee_income's contra pattern). Handle
  remainder allocation deterministically (integer minor units).
- `Investment::realized_return` / `unrealized_return` columns are ready to populate.
- Reuse `Money`, the `Ledger`, `InvalidStateTransition`, and the maker-checker pattern.
