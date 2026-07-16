# Phase 11 — Admin settings & multi-currency (FX)

**Status:** 🟡 Code complete (run `migrate:fresh --seed` + `php artisan test` to confirm —
shell was classifier-blocked at hand-off) · **Date:** 2026-06-17

System configuration, branding, and the cross-currency capability the ledger was designed
to accept.

---

## What was built

### Typed settings store
- `settings` table (key → json) + `Setting` model + `App\Support\Settings\Settings`
  singleton: request-cached, typed accessors (`companyName`, `companyLogoPath`,
  `baseCurrency`, `largeTransactionThresholdMinor`, `lowBalanceThresholdMinor`,
  `defaultFeeBps`, `defaultTaxBps`, `requireTransactionApproval`) that **fall back to
  config** when unset.
- `ManageSettings` Filament page (System group) — company/branding, currency, approval and
  threshold/fee/tax defaults; gated by `setting.view` / `setting.edit`.
- **Settings drive behaviour:** `AlertOnLargeTransaction` now reads the large/low thresholds
  from `Settings` (config as fallback) — changing the threshold changes which transactions
  alert (covered by a test).

### Multi-currency / FX
- `ExchangeRate` model + migration (`base`, `quote`, `rate` numeric(20,10), provider,
  effective_at; history kept, latest-by-`effective_at` wins), `Auditable`.
  `ExchangeRateResource` (admin-managed CRUD; API-fed is a noted future provider).
- New system account purpose `fx_position` (+ `SystemAccounts::fxPosition`).
- `ConvertFunds` Action — cross-currency transfer using brick/money `convertTo`. Posts a
  transaction whose lines **net to zero per currency** (Phase-4 invariant): source leg
  debits the source / credits FX-position (currency A), target leg debits FX-position /
  credits destination (currency B). The **rate used is recorded** in `meta`. Missing rate →
  `MissingExchangeRate`.
- `Account::balanceInBase()` converts a balance to the base currency via the latest rate;
  surfaced as a toggleable "≈ Base currency" column on the Accounts table.

### System logs
- `SystemLogs` Filament page (System group, `setting.view`) — read-only view of failed
  queued jobs. The tamper-evident business audit log remains separate at `/admin/audit-log`.

### Backup/restore
- README "Backup & restore" section: `pg_dump`/`psql` + private-disk tar, with cautions
  (no in-app destructive button; restore only onto an empty DB; encrypt dumps).

### Seeders / tests
- `ExchangeRateSeeder` (USD↔EUR, USD↔GBP) wired into `DatabaseSeeder`.
- Tests: FX conversion posts balanced per-currency legs, moves the right amounts, records
  the rate; missing rate throws; settings persist with config fallback; the large-txn alert
  threshold is driven by settings.

## Key decisions
- **FX stays inside the existing ledger invariant** by balancing each currency leg through a
  per-currency `fx_position` system account — no special-casing of the zero-sum trigger
  (which was written per-currency in Phase 4 precisely for this).
- **Settings fall back to config**, so nothing breaks before an admin saves anything, and
  tests that don't seed settings still work.
- Rates are stored with **history**; conversions use the latest. API-fed rates are a drop-in
  future provider (the `provider` column already distinguishes source).

## Assumptions & deviations
- Rates/thresholds are entered as decimals / minor units / bps in admin forms (functional;
  friendlier inputs are later polish).
- FX **gain/loss** accumulates implicitly in the `fx_position` accounts (valued in base via
  `balanceInBase`); a formal realised-FX-P&L report is out of scope here.
- No live FX API wired (manual provider) — optional in the spec.

## Handoff checklist
- [ ] `php artisan migrate:fresh --seed` (adds settings, exchange_rates) + `php artisan test`
      — **pending** (shell blocked at hand-off).
- [x] Settings drive real behaviour (alert threshold) — tested
- [x] Cross-currency conversion posts balanced lines + records the rate — tested
- [x] Balances display in account + base currency; system logs view; no dead controls
- [x] README backup/restore + status row updated (flip to ✅ once suite is green)

## Notes for Phase 12 (hardening)
- Add a **global reconciliation test**: every ledger line nets to zero per currency across
  the whole DB (the FX legs are designed to preserve this).
- Confirm every resource/page is policy-gated (Settings/SystemLogs use `setting.*`,
  ExchangeRate uses `exchange_rate.*`).
- The coherent demo dataset already spans users, parties, KYC, wallets+history, products,
  funded/active investments, a distribution, snapshots and FX rates — extend as needed.
