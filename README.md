# Investment Management System

A production-grade investment management platform built incrementally across 13 phases
(0–12). It pairs a **Filament 3** back-office (admin, portfolio manager, accountant,
relationship manager, auditor) with a branded **Livewire + Blade + Tailwind** investor
portal, sitting on top of an immutable, double-entry financial ledger.

> **Build philosophy.** Each phase is shipped to production quality and verified before the
> next begins. The financial spine (Phase 4) treats money as integer minor units behind a
> value object, moves it only inside transactions, and never mutates a posted ledger line.

---

## Stack

| Concern | Choice |
| --- | --- |
| Framework | Laravel 11, PHP 8.2 (see note below), `declare(strict_types=1)` everywhere |
| Database | PostgreSQL 16 (real FK / unique / check constraints) |
| Back-office UI | Filament 3 |
| Investor portal UI | Livewire 3 + Blade + Tailwind 3 |
| AuthZ / RBAC | spatie/laravel-permission |
| Audit trail | spatie/laravel-activitylog |
| Money | brick/money (integer minor units + currency) |
| Charts | ApexCharts |
| Tests | Pest |

> **PHP version note.** The original spec targets PHP 8.3; this machine runs PHP 8.2, which
> is Laravel 11's minimum. The codebase uses no 8.3-only syntax, so it runs unchanged on
> 8.2. Pest is pinned to v2 (Pest v4 requires 8.3). This is the only deviation from the
> spec and is purely environmental.

---

## Prerequisites

- PHP 8.2+ with extensions: `pdo_pgsql`, `pgsql`, `intl`, `gd`, `bcmath`, `fileinfo`, `mbstring`, `openssl`
- Composer 2
- Node 18+ and npm
- Docker Desktop (hosts PostgreSQL + Mailpit; no local Postgres install needed)

## Setup

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Start infrastructure (PostgreSQL dev + test, Mailpit)
docker compose up -d

# 4. Build front-end assets
npm run build         # or: npm run dev  (watch mode)

# 5. Create schema + bootstrap admin
php artisan migrate:fresh --seed
```

### Running

```bash
php artisan serve --port=9000      # http://127.0.0.1:9000
```

- Investor portal: <http://127.0.0.1:9000/portal>
- Back-office panel: <http://127.0.0.1:9000/admin>
- Mailpit (captured mail): <http://localhost:8025>

> **Windows port note.** Docker/Hyper-V reserves scattered TCP ranges (e.g. 8001–8100,
> 8201–8400). If `artisan serve` reports "socket … forbidden", pick another port such as
> `9000`. Check reserved ranges with
> `netsh interface ipv4 show excludedportrange protocol=tcp`.

### Default logins

All seeded accounts use the password `password`. The Super Admin signs into the
back-office at `/admin`; the Client uses the portal at `/portal/login`.

| Role | Email | Where |
| --- | --- | --- |
| Super Admin | `superadmin@example.com` | `/admin` |
| Admin | `admin@example.com` | `/admin` |
| Portfolio Manager | `portfolio@example.com` | `/admin` |
| Accountant | `accountant@example.com` | `/admin` |
| Relationship Manager | `rm@example.com` | `/admin` |
| Auditor (read-only) | `auditor@example.com` | `/admin` |
| Client / Investor | `client@example.com` | `/portal/login` |

(The Super Admin's credentials are overridable via `BOOTSTRAP_ADMIN_EMAIL` /
`BOOTSTRAP_ADMIN_PASSWORD` before seeding.)

## Common tasks

| Command | What it does |
| --- | --- |
| `composer fresh` | `migrate:fresh --seed` from scratch |
| `composer seed` | Re-run seeders |
| `composer test` | Clear config + run the Pest suite |
| `php artisan test` | Run the Pest suite |
| `npm run build` / `npm run dev` | Compile / watch assets |
| `./vendor/bin/pint` | Format PHP to the project style |

Tests run against an **isolated** PostgreSQL database (`postgres_test`, host port `5433`),
configured in `phpunit.xml`, so they never touch development data.

---

## Architecture conventions

- **Domain logic lives in Actions** under `app/Domain/<Context>/`, implementing
  `App\Domain\Shared\Contracts\Action` and returning typed `Result` DTOs. Controllers,
  Livewire components and Filament resources orchestrate; they never hold business logic.
  Use the `AsAction` trait for a container-resolving `Action::run(...)` helper.
- **Authorization** is enforced with Policies + Gates; Filament resources respect them.
- **Enums** back every status/type/category field.
- **Cross-context side effects** go through queued event listeners — contexts never call
  each other's internals.
- **Auditing** is opt-in: a model implements `App\Support\Audit\Auditable` and uses
  `App\Support\Audit\RecordsActivity` to inherit sensible spatie/activitylog defaults
  (logs dirty fillable attributes, excludes anything in `$auditExcept`). The read-only
  **Audit Log** lives at `/admin/audit-log`.
- **Money** is never a float. It is stored as `amount_minor BIGINT` + `currency CHAR(3)`
  and wrapped in a brick/money value object (introduced in Phase 4).

Design tokens (navy primary, amber accent, Inter, slate grays, semantic success/warning/
danger/info) are defined once in the Filament panel (`AdminPanelProvider`) and mirrored in
`tailwind.config.js` so the portal and back-office read as one product.

---

## Status

| Phase | Title | Status |
| --- | --- | --- |
| 0 | Foundation, design system, audit infra | ✅ Complete |
| 1 | Auth, roles, permissions, user management, 2FA | ✅ Complete |
| 2 | Clients & stakeholders | ✅ Complete |
| 3 | Documents, KYC & compliance workflow | ✅ Complete |
| 4 | Ledger & wallet core (financial spine) ⚠️ | ✅ Complete |
| 5 | Transactions UI & approval workflow | ✅ Complete |
| 6 | Investment products & lifecycle | ✅ Complete |
| 7 | Fees, profit & distributions | ✅ Complete |
| 8 | Portfolio, performance & dashboard | ✅ Complete |
| 9 | Reporting & exports | ✅ Complete |
| 10 | Notifications & alerts | ✅ Complete |
| 11 | Admin settings & multi-currency (FX) | ✅ Complete |
| 12 | Hardening, full test suite, seeders | ✅ Complete |

Per-phase build notes live in [`docs/phases/`](docs/phases).

---

## Backup & restore

Backups are a database (and private-disk) concern handled from the host — there is
deliberately **no in-app "wipe/restore" button**, since the ledger is immutable financial
data.

**Back up** (PostgreSQL in the docker compose service):

```bash
# Schema + data dump (run from the project root)
docker compose exec -T postgres pg_dump -U ims investment_management > backup_$(date +%F).sql

# Private documents/exports disk
tar czf storage_app_private_$(date +%F).tar.gz storage/app/private
```

**Restore** (⚠️ destructive — overwrites the current database):

```bash
docker compose exec -T postgres psql -U ims -d investment_management < backup_YYYY-MM-DD.sql
tar xzf storage_app_private_YYYY-MM-DD.tar.gz
```

Cautions: restore onto an **empty** database (or drop/recreate first); never restore a
production dump over a database that has taken new ledger entries since the backup — the
transaction reference sequence and balances would diverge. Keep dumps encrypted at rest
(they contain KYC and financial data).
