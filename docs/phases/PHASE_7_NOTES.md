# Phase 7 — Fees, profit & distributions

**Status:** ✅ Complete · **Date:** 2026-06-17

A configurable fee engine and profit/return distribution, fully reconciled.

---

## What was built

### Fee engine
- `FeeType` (management/performance/entry/exit/admin) and `FeeBasis`
  (principal/profit/flat) enums; `FeeRule` model attached to an
  `InvestmentProduct` (rate in bps or flat minor units), `Auditable`.
- `ComputeFee` (pure) — rate-based or flat, integer minor-unit math.
- `ChargeFee` — computes then posts a `fee` transaction via the Phase-4
  `RecordFee` (account → fee income); returns null for a zero fee.

### Profit distribution
- `ProfitDistribution` (a profit pool declared for a product) + per-investment
  `DistributionAllocation` rows (gross / fee / tax / net + the posted txn).
  Reference `DST-#####`. `DistributionStatus` (draft/distributed).
- `ProportionalAllocator` — **largest-remainder** split: floors each weighted
  share, hands leftover minor units to the largest remainders (ties by order).
  **Always sums to the exact pool — no rounding leakage.** (Unit-tested directly.)
- `CalculateDistribution` (pure) — splits gross by funded amount, then per share
  applies performance fee (on gross) and tax withholding (on gross − fee);
  invariant **gross = fee + tax + net** per line.
- `DistributeProfit` — posts a balanced `profit` transaction per investment
  (debit profit source; credit client wallet net, fee income, tax payable),
  records allocations, bumps `realized_return`, marks distributed. **Idempotent**
  (an already-distributed pool is a no-op — never double-pays). New system
  accounts: `profit_source`, `tax_payable`.

### Authorization & UI (Investments nav group)
- `FeeRulePolicy` (`fee`), `ProfitDistributionPolicy` (`profit_distribution`).
- `FeeRulesRelationManager` on the product edit page.
- `ProfitDistributionResource` — create a pool, **Distribute** action
  (Portfolio Manager/Admin via `profit_distribution.approve`), read-only
  allocations relation manager, and a **reconciliation** infolist (pool vs
  allocated, "Unallocated" badge that is green only when exactly zero).

### Seeders / tests
- `InvestmentSeeder` now attaches a management fee rule to each product and
  creates a draft profit distribution (with fee + tax) ready to distribute.
- Tests (118 total; +13 this phase): allocator (even split, remainder by largest
  fraction with order tie-break, exact-sum invariant, zero-weight); fee math
  (percentage, flat, ledger posting, zero-fee no-op); distribution
  (proportional split reconciling to the pool, **deterministic remainder
  [33334,33333,33333]**, fee+tax netting with gross=fee+tax+net, **idempotent
  re-run doesn't double-pay**, global ledger stays balanced).

## Key decisions
- A `ProfitDistribution` is **product-level** and splits across that product's
  **active** investments proportionally to funded amount — this realises the
  spec's "splits across parties, sums reconcile to the pool, deterministic
  remainder." (Our `Investment` is one client's position, so "parties" = the
  investments in the product.)
- **Exact-by-construction reconciliation:** each allocation posts a balanced
  transaction where gross = net + fee + tax, and the gross shares sum to the
  pool, so expected == actual with zero residual.
- Idempotency is enforced by the distribution's **status** (draft → distributed);
  re-running returns early.

## Assumptions & deviations
- Maturity (Phase 6) returns principal; **profit is distributed separately** here
  (credited from a `profit_source` system account), independent of principal.
- Fee `rate_bps`/product amounts entered as bps / minor units in admin forms
  (functional; friendlier inputs are later UI polish).
- Aggregated fee/profit **reports** are Phase 9; payout **notifications** are
  Phase 10. Per-client statement data is available via the allocations.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (fee rules + a draft distribution seeded)
- [x] Full suite green (118 passed)
- [x] Each fee type computes & posts; distribution reconciles to the pool with
      deterministic remainder; idempotent re-run; ledger stays balanced
- [x] README status updated

## Notes for Phase 8 (portfolio, performance & dashboard)
- `Investment::realized_return` is now populated by distributions;
  `fee_income`, `profit_source`, `tax_payable` system accounts hold the
  aggregate fee/profit/tax balances for "fees collected / net returns" metrics.
- AUM ≈ sum of holding balances (or funded active investments); deposits/
  withdrawals/net inflows come from the ledger by transaction type.
- Build `PerformanceSnapshot` + a scheduled job; reconcile dashboard metrics
  against the ledger and investment records (spot-check the seeded scenario).
