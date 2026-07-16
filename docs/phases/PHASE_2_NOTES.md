# Phase 2 — Clients & stakeholders

**Status:** ✅ Complete · **Date:** 2026-06-16

The core counterparties, their profiles, and powerful management UI.

---

## Key decision: two models, one shared trait
`Client` and `Stakeholder` are **separate models** (not a single `Party` with a type enum),
because:
- the permission matrix already separates `client.*` from `stakeholder.*` (Phase 1),
  keeping policies one-model-to-one-policy and clean;
- they have **different capabilities** — clients are investors who will own wallets and
  investments (Phase 4+) and may have a portal login; stakeholders are related parties
  (beneficiary/guarantor/director/…) tracked for compliance, with no wallets.

Duplication is kept low via the shared `App\Models\Concerns\HasPartyProfile` trait
(reference generation, RM relationship, polymorphic notes & tags, RM scoping, national-ID
masking) and the shared `PartyPolicy` base.

## What was built

### Models, enums, migrations
- `Client` (`clients`) and `Stakeholder` (`stakeholders`) — both `Auditable`, soft-deleting,
  with a generated unique reference (`CLI-00001` / `STK-00001`), profile fields, RM FK,
  status. Clients add `risk_profile`, `portal_user_id`, `onboarded_at`; stakeholders add
  `stakeholder_type` and an optional `client_id`.
- Enums (Filament-aware `HasLabel`/`HasColor`/`HasIcon`): `PartyStatus`
  (pending/active/suspended/archived), `RiskProfile`, `StakeholderType`.
- `Tag` (+ polymorphic `taggables`) and polymorphic `Note` (`notable`, with `author`).

### Behaviour
- `HasPartyProfile` — auto reference, `relationshipManager()`, `notes()`, `tags()`,
  `maskedNationalId()`, and registration of the global `RelationshipManagerScope`.
- `RelationshipManagerScope` — restricts party queries to the current user's assigned
  records **only when** they are a pure Relationship Manager (`User::isRelationshipManagerScoped()`);
  admins/PMs/auditors/super-admin see all.
- Actions: `ChangePartyStatus` (stamps `onboarded_at` on first client activation),
  `AssignRelationshipManager`. National ID excluded from the audit diff (`$auditExcept`).

### Policies
- `PartyPolicy` (base) adds record-level RM ownership checks over the Phase-1
  permission mapping; `ClientPolicy` / `StakeholderPolicy` set the subject. Auto-discovered.

### Filament UI
- `ClientResource` (tabbed form, `Clients` nav group) and `StakeholderResource`:
  searchable/sortable/filterable tables (status, risk/type, RM, tags, trashed), **masked**
  national-ID column, status/risk/type badges, bulk **Assign RM**, **Change status**,
  **Export to CSV** (`App\Support\Filament\CsvExport`), delete/restore. Shared
  `NotesRelationManager` (author auto-stamped, edit/delete limited to the author).
- Tag create-on-the-fly from the client form.

### Seeders & factories
- `ClientFactory`, `StakeholderFactory`, `TagFactory`, `NoteFactory`.
- `PartySeeder` — 12 clients (≈half assigned to `rm@example.com`), tags, notes, and 1–2
  stakeholders per client. Wired into `DatabaseSeeder` after the user seeders.

### Tests (47 total; +12 this phase)
- Reference generation, audit-diff national-ID exclusion, masking, status lifecycle
  (`onboarded_at`), RM assignment.
- RM scoping: RM sees only their clients; admin sees all; RM cannot view/update another
  RM's client (record-level policy).
- Filament: admin renders client/stakeholder screens; auditor view-but-not-create; client
  role forbidden; the clients table is RM-scoped (`assertCanSeeTableRecords`).

## Assumptions & deviations
- **CSV export is synchronous** (small back-office convenience); formal, queued PDF/Excel/CSV
  reports are Phase 9.
- Reference numbers use `max(id)+1` padded — fine for parties (low concurrency, not money).
  The **money** reference sequence (Phase 4) uses a dedicated DB sequence instead.
- National ID is masked in lists and excluded from the audit diff; a permission-gated full
  reveal on the detail page can be added later if required.

## Handoff checklist
- [x] `migrate:fresh --seed` clean (clients, stakeholders, tags, notes seeded)
- [x] Full suite green (47 passed)
- [x] No dead controls; bulk actions and export all functional
- [x] `Client`/`Stakeholder` audited (national ID excluded)
- [x] README status updated

## Notes for Phase 3 / Phase 4
- **Documents (Phase 3)** attach polymorphically — reuse the `notable`-style morph; clients,
  stakeholders (and later investments) are the targets. A `documents` morph + a
  `DocumentsRelationManager` mirrors `NotesRelationManager`.
- **Accounts (Phase 4)** owner is polymorphic — `Client` (and optionally `Stakeholder`) will
  be `morphTo` owners. Clients are the primary wallet holders.
- `Client::$portal_user_id` links a client to its portal `User`; the portal portfolio
  (Phase 8) resolves the client via this column.
- The `CsvExport` helper and `NotesRelationManager` are reusable by later resources.
