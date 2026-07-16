# Phase 9 — Reporting & exports

**Status:** 🟡 Code complete — **test run pending** (a transient platform outage of the
shell-command safety classifier blocked running `migrate:fresh --seed` / `php artisan test`
at the time of writing; run them to confirm green before marking ✅).

Formal, printable, exportable statements and reports.

---

## What was built

### Report framework
- `App\Domain\Reports\ReportDataset` — the shape every report produces (title, subtitle,
  columns, rows, totals, applied-filter summary, period).
- `ReportGenerator` contract + `Report` base (money formatting, period handling).
- `ReportType` enum (8 reports) mapping each to its generator class and required permission.

### Generators (`app/Domain/Reports/Generators`)
- `AccountStatementReport` (opening/closing balance, running balance, debit/credit totals),
  `ClientStatementReport` (combined wallet movements with type breakdown), `InvestmentSummaryReport`,
  `ProfitReport` (gross/fee/tax/net from distribution allocations), `FeeReport`,
  `ReconciliationReport` (snapshot vs ledger-derived balance per account, difference column),
  `AuditReport` (activity log), `ComplianceReport` (KYC case status + checklist completeness).
  Totals are computed from source data (integer minor-unit math, formatted via `Money`).

### Exporters
- `Exporter` contract + `ReportFormat` enum → `PdfExporter` (dompdf via
  `barryvdh/laravel-dompdf`, letterhead `reports.pdf` view with totals + signature blocks),
  `CsvExporter`, `XlsxExporter` (openspout).

### Orchestration & queued "download when ready"
- `RunReport` Action — resolves the generator, returns the dataset, **audits** generation
  (`report` log).
- `RequestReportExport` Action + `GenerateReportExport` queued job → builds the file to the
  **private `local` disk**, marks the `ReportExport` ready (or failed). `ReportExport` model
  + migration track status/path.
- `ReportExportDownloadController` — `auth` + `signed` + **owner-only** download
  (a client can never fetch another party's export).

### UI
- `Filament\Pages\Reports` (Reports nav group) — pick report (filtered to the user's
  permitted types) + format + filters, **Preview** (renders the dataset inline), **Queue
  export**, and a **Recent exports** list with signed download links.
- Investor portal: `Portal\StatementController` at `/portal/statement` streams the
  signed-in client's **own** account statement PDF (client resolved from the auth user;
  404 if unlinked). A "Download statement" button on the portal portfolio.

### Tests (written this phase — pending execution)
- Account-statement totals match the ledger; report generation is audited; export queues +
  delivers a downloadable file; **only the owner** can download an export; portal client can
  download **their own** statement and a 404 when unlinked; reports centre renders per role.

## Assumptions & deviations
- Excel uses **openspout** (already in the dependency tree via Filament); PDF uses dompdf.
- "Large exports" use the database queue + `ReportExport` status; run `php artisan queue:work`
  in dev (in tests `QUEUE_CONNECTION=sync` runs them inline).
- Product/report money still entered in minor units / bps in admin forms (consistent with
  earlier phases).

## Handoff checklist
- [ ] `migrate:fresh --seed` clean  ← **run to confirm** (report_exports migration added)
- [ ] Full suite green  ← **run to confirm** (`php artisan test`)
- [x] Reports + exports built; signed owner-only downloads; generation audited
- [ ] README status flip to ✅ after the green run

## Notes for Phase 10 (notifications)
- Domain events already exist for the financial/lifecycle flows; wire queued listeners +
  database/email channels + per-user preferences. The `report` audit log and export model
  give "export ready" a natural notification hook.
