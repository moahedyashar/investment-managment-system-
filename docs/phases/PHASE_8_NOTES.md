# Phase 8 — Portfolio, performance & dashboard

**Status:** ✅ Complete · **Date:** 2026-06-17

Turns the accumulated data into portfolio views, performance metrics and the dashboard.

---

## What was built

### Metrics (read-side analytics)
- `App\Domain\Analytics\Metrics` — all figures computed from the ledger and
  investment records, returned as `Money`: `aum()` (client wallets + funded
  active investments), `totalDeposits/Withdrawals/netInflows()`,
  `feesCollected()`, `profitsDistributed()` (sum of distribution net shares),
  `totalClients()`, `activeInvestments()`, `pendingApprovals()`, `overdueKyc()`,
  `upcomingMaturities()`. Nothing here moves money.

### Performance snapshots (real trends)
- `PerformanceSnapshot` model + migration (one row per day per currency:
  AUM, clients, active investments, deposits, withdrawals, fees, net profit).
- `snapshots:capture` command (idempotent per day, scheduled 02:15) records
  today's metrics. `SnapshotSeeder` backfills 14 days so the chart has history.

### Dashboard (Filament widgets)
- `KeyMetricsOverview` (stats cards): AUM, net inflows, profits distributed,
  clients, active investments, pending approvals, overdue KYC, upcoming maturities.
- `AumTrendChart` (line chart from snapshots).
- `RecentTransactionsWidget` (latest 10).
- The default Filament welcome widget was removed so the dashboard is the
  metrics dashboard.

### Investor portal portfolio (Livewire + ApexCharts)
- `App\Livewire\Portal\Portfolio` at `/portal/dashboard`: resolves the client via
  `Client::portal_user_id`, shows net worth / cash / invested / returns cards, an
  **ApexCharts** allocation donut, and the active-investments table. Clean empty
  state when the user isn't linked to a client. The first seeded client is linked
  to `client@example.com`.

### Tests (123 total; +5 this phase)
- Metrics reconcile against the ledger (deposits/withdrawals/net inflows; AUM ==
  wallet balance); `snapshots:capture` is idempotent and records correct figures;
  the portal portfolio shows a linked client their own balance and an empty state
  otherwise.

## Key decisions
- **Charting libraries split by surface:** the **portal** uses **ApexCharts**
  (we control its Vite/asset pipeline), while the **back-office dashboard** uses
  Filament's bundled chart widget (Chart.js) to avoid registering a second chart
  lib into the panel's asset pipeline. Both render real trend data. Documented
  deviation from "ApexCharts everywhere".
- **Snapshots are historical**, captured daily — the chart reads stored points,
  not a recompute-on-load.
- Dashboard metrics are **global** (managers/admins/auditor see the whole book);
  per-RM dashboard scoping is a noted refinement (RM record access is already
  scoped everywhere else).

## Assumptions & deviations
- Money figures aggregate the **base currency**; multi-currency roll-up is Phase 11.
- The portal portfolio currently shows cash + active investments + realised
  returns; richer per-position performance (unrealised P&L, time-series) can grow
  here later.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (snapshots backfilled)
- [x] Full suite green (123 passed); metrics reconcile vs ledger; snapshots accumulate
- [x] Dashboard widgets render with real seeded data; portal portfolio matches the
      client's ledger balances
- [x] README status updated

## Notes for Phase 9 (reporting & exports)
- The `Metrics` service + `PerformanceSnapshot` feed report headers/summaries.
- Reuse the signed-download + policy pattern (Phase 3) and the `CsvExport` helper
  (Phase 2) for queued PDF/Excel/CSV; the transaction print view (Phase 5) is the
  PDF letterhead template to generalise. A PDF engine (e.g. dompdf) will be added.
- Client statements: pull from ledger lines by account + distribution allocations.
