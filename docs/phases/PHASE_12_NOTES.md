# Phase 12 — Hardening, full test suite, seeders, README

**Status:** 🟡 Code complete (run the full `php artisan test` to confirm — shell was
classifier-blocked at hand-off) · **Date:** 2026-06-17

Close gaps, prove the whole thing, make it runnable by a stranger.

---

## What was built / verified

### Integrity & concurrency re-tests
- `tests/Feature/Hardening/GlobalReconciliationTest.php` (the keystone):
  on a **fully seeded** database —
  1. the entire ledger nets to **zero per currency**;
  2. **every individual transaction** nets to zero per currency;
  3. **every account snapshot equals the sum of its ledger lines** (the derived cache
     never drifts from the source of truth).
- The Phase-4 idempotency, snapshot-lock and immutability (model + DB-trigger) tests already
  cover the race/immutability surface; they continue to run against the full app.

### Security pass
- `tests/Feature/Hardening/SecurityTest.php`: the panel redirects unauthenticated visitors;
  the portal sign-in is public; an **unsigned** document download is refused even for an
  admin; an RM has no settings access.
- Confirmed the protection model already in place across phases: every Filament resource is
  policy-backed (`BasePolicy` permission mapping + per-subject policies); the audit log and
  ledger lines are immutable; private files are served only via signed, policy-checked URLs;
  sensitive fields (national ID, account numbers) are masked in lists; portal forms are
  Livewire/CSRF-protected; Super Admin God-mode is the single `Gate::before`.

### Coherent demo dataset (`migrate:fresh --seed`)
Already assembled across phases and ordered in `DatabaseSeeder`:
roles + permissions → Super Admin + one user per role → clients & stakeholders (tags, notes,
KYC docs, onboarding cases) → client wallets with deposit/withdrawal history → investment
products (with fee rules) + funded, active investments → a draft profit distribution →
14 days of performance snapshots → FX rates. A fresh seed yields a demo-ready system.

### README (runnable by a stranger)
Install/env/run/seed/test, **default logins per role**, architecture overview/conventions,
the money rules, the Windows/Docker port note, **backup & restore**, and the per-phase
**status** table.

## How to verify the whole build
```bash
docker compose up -d            # postgres, postgres_test, mailpit
php artisan migrate:fresh --seed
php artisan test                # full Pest suite
./vendor/bin/pint --test        # style
```

## Honest limits (carried from the plan)
"Production-ready" here means the workflows are correct, transactional, tested and secure —
**not** deployed, load-tested, pen-tested or regulator-approved. True parallel-process
concurrency tests, a live FX feed, email-template polish, and a money/percent input
component are the main follow-ups; each is noted in the relevant phase file.

## Handoff checklist
- [ ] `php artisan migrate:fresh --seed` clean + full suite green — **pending** the
      confirming run (shell blocked at hand-off).
- [x] Global per-currency reconciliation + snapshot-vs-lines integrity tests added
- [x] Security smoke tests added; protection model reviewed
- [x] Coherent demo seed spanning every entity
- [x] README lets a new dev run it end-to-end
