# Phase 0 — Foundation, design system, audit infrastructure

**Status:** ✅ Complete · **Date:** 2026-06-16

Stands up a runnable, themed, empty application with the conventions, base layout and audit
logging that every later phase plugs into.

---

## What was built

### Project & infrastructure
- Fresh **Laravel 11** app (framework v11.54), `declare(strict_types=1)` in all new PHP.
- **`docker-compose.yml`** with three services:
  - `postgres` — dev database, host port **5432**.
  - `postgres_test` — isolated test database (`investment_management_test`), host port **5433**.
  - `mailpit` — local SMTP capture (1025) + web UI (8025), for later phases.
- `.env` / `.env.example` configured for PostgreSQL + Mailpit + bootstrap-admin credentials.
- Composer scripts: `composer fresh`, `composer seed`, `composer test`.

### Packages installed
`filament/filament:3.*` (v3.3.54), `spatie/laravel-permission:6.*`,
`spatie/laravel-activitylog:4.*`, `brick/money:0.*` (v0.11.2),
`pestphp/pest:^2.36` + `pest-plugin-laravel`, and npm: `tailwindcss@3`, `postcss`,
`autoprefixer`, `@tailwindcss/forms`, `@tailwindcss/typography`, `apexcharts`.

### Domain / Action pattern (locked in)
- `App\Domain\Shared\Contracts\Action` — marker contract documenting the rules every Action
  follows (single `handle()`, returns a typed `Result`, framework-agnostic, money rules).
- `App\Domain\Shared\Contracts\Result` — marker for immutable typed result DTOs (`toArray()`).
- `App\Domain\Shared\Concerns\AsAction` — `Action::run(...)` static helper that resolves the
  Action from the container (so constructor injection works) and forwards to `handle()`.
- Example: `App\Domain\Ping\{PingAction, PingResult}` + tests that guard the contract.
  Safe to delete once real Actions exist, but the test documents the pattern.

### Design system
- **Filament panel** (`/admin`) themed in `AdminPanelProvider`: curated **navy** primary
  palette, **amber** `accent`, Slate gray, semantic success/warning/danger/info, **Inter**
  font, max content width, collapsible sidebar, and a fixed **navigation-group order**
  (Clients → Finance → Investments → Compliance → Reports → System) so later phases slot in
  predictably.
- **Investor portal** (`/portal`): base layout component `x-layouts.portal` with header,
  brand, functional **dark-mode toggle** (localStorage, no FOUC), footer.
- **Shared Blade component set** in `resources/views/components/`: `card`, `badge`,
  `button`, `table` (shell), `modal` (event-driven), `drawer` (slide-over), `empty-state`,
  `loading`, `error`. Backed by small semantic classes (`ims-card`, `ims-btn-*`, …) in
  `resources/css/app.css`. Tailwind tokens in `tailwind.config.js` mirror the panel colours.
- ApexCharts exposed on `window.ApexCharts` for later analytics.

### Audit infrastructure
- `App\Support\Audit\Auditable` (marker interface) + `App\Support\Audit\RecordsActivity`
  (trait wrapping spatie/activitylog with defaults: log dirty fillable, exclude
  `$auditExcept`, no empty logs, snake_cased log name, human description).
- `User` opted in as the first auditable model (excludes `password` / `remember_token`).
- Read-only **Audit Log** Filament resource at `/admin/audit-log` (System group). No
  create/edit/delete by design; list + filters (log, event, date range) + view modal with a
  pretty-printed properties diff. Starts empty, fills as features land.

### Tests (7 passing, 20 assertions)
- `PingActionTest` — Action/Result contract & container resolution.
- `AuditTrailTest` — an auditable change is recorded; secrets are excluded from the diff.
- `PortalPageTest` — portal renders through the layout; `/` redirects to `/portal`.

---

## Key decisions
- **One test database, transactional tests.** `phpunit.xml` points at `postgres_test`
  (5433); Pest's `RefreshDatabase` migrates once and wraps each test in a transaction.
- **Audit defaults via a project trait**, not raw spatie config, so opting a model in is a
  two-line change and sensitive-field exclusion is uniform.
- **Theme tokens defined twice on purpose** — once in Filament (`AdminPanelProvider`), once
  in Tailwind (`tailwind.config.js`) — because the two UIs compile separately. They are
  kept visually identical (same navy ramp, same amber accent).
- **`/` redirects to `/portal`**; the default Laravel welcome view was removed.

## Assumptions & deviations
- **PHP 8.2, not 8.3** (spec target). Only environmental: this machine runs 8.2 (Laravel
  11's floor). No 8.3-only syntax is used; Pest pinned to v2 (v4 needs 8.3). Documented in
  the README.
- **`php.ini` was edited** (XAMPP, `C:\xampp\php\php.ini`) to enable `pdo_pgsql`, `pgsql`,
  `gd` and `intl` — required to run the chosen stack. Reversible; noted here and in README.
- **Windows reserved ports.** Docker/Hyper-V reserves scattered TCP ranges (8001–8100,
  8201–8400, …). Use a free port such as `9000` for `artisan serve`. README documents this.
- **`User` is audited now** (rather than waiting for Phase 1) so the audit pipeline is
  proven by a test in this phase. Panel access is currently `canAccessPanel() => true` for
  any authenticated user — **Phase 1 must replace this with a role check.**

## Handoff checklist
- [x] `migrate:fresh --seed` runs clean from scratch
- [x] Full test suite green (7 passed) covering this phase's contract/audit/render paths
- [x] No dead buttons, TODO stubs, or placeholder copy shipped
- [x] First model (`User`) opted into audit logging
- [x] Decisions, assumptions, and deviations recorded (above)
- [x] README "Status" section added

## Notes for Phase 1 (what you can rely on now)
- The `Action`/`Result`/`AsAction` pattern and the `app/Domain/<Context>/` convention.
- `Auditable` + `RecordsActivity` — opt new models in with two lines; secrets via `$auditExcept`.
- The read-only Audit Log page already exists; auth/RBAC events will start populating it.
- spatie/laravel-permission is installed and its tables are migrated (roles/permissions
  schema is present) — **but no roles, permissions, Gates or policies are defined yet.**
- `User implements FilamentUser` with `canAccessPanel() => true` — **tighten this to a
  permission/role check in Phase 1**, and add `canAccessPanel` gating per role.
- Bootstrap admin (`admin@example.com` / `password`) is seeded idempotently via
  `BootstrapAdminSeeder`; `DatabaseSeeder` calls it. Append the role/permission seeder here.
- Portal component set + layout are ready for the portal auth screens.
