# Phase 1 — Authentication, roles, permissions, user management, 2FA

**Status:** ✅ Complete · **Date:** 2026-06-16

The full access-control backbone every later feature is gated against.

---

## What was built

### Roles & permissions (the matrix)
- `App\Support\Authorization\RoleName` — backed enum of the seven roles
  (Super Admin, Admin, Portfolio Manager, Accountant, Relationship Manager, Auditor, Client)
  with labels and an `isBackOffice()` helper.
- `App\Support\Authorization\Ability` — the six standard abilities
  (view, create, edit, approve, export, delete).
- `App\Support\Authorization\PermissionRegistry` — **single source of truth** for the
  permission catalogue. Declares every subject (incl. those for future phases: client,
  document, account, transaction, investment, fee, profit_distribution, report, setting, …)
  and `forRole()` returns each role's grants. Two special permissions: `user.impersonate`,
  `portal.access`.
- `RolePermissionSeeder` creates all permissions + the seven roles and syncs grants
  (idempotent). Maker/checker is real: **Accountant creates transactions, Portfolio
  Manager/Admin approve** them. Auditor gets view/export only.

### RBAC wiring
- `User` now `implements Auditable, FilamentUser, MustVerifyEmail` and uses `HasRoles`.
  `canAccessPanel()` requires an **active** account **and** a back-office role.
  Helpers: `isBackOfficeUser()`, `isClient()`, `isSuperAdmin()`, `suspend()`, `reactivate()`.
- `Gate::before` short-circuits **every** check for Super Admin (`AppServiceProvider`).
- `App\Policies\BasePolicy` — template mapping Laravel's policy abilities onto
  `{subject}.{ability}` permissions. Concrete: `UserPolicy` (+ `impersonate`, self-delete
  guard), `RolePolicy`, `ActivityPolicy` (hard read-only). Vendor-model policies registered
  explicitly; `UserPolicy` via auto-discovery.

### User & Role management (Filament)
- `UserResource` — searchable/filterable table (roles, status, 2FA, verified), create/edit
  with role assignment + password (hashed cast, optional on edit), row actions:
  **impersonate** (Super-Admin-only, audited), **suspend/reactivate**, **reset 2FA**, edit,
  bulk delete. Sensitive fields not exposed.
- `RoleResource` — manage roles + per-subject permission grid (CheckboxList). The seven
  system roles cannot be renamed or deleted.
- Both gated by their policies (verified by tests).

### Impersonation
- `App\Support\Auth\Impersonation` — session-based start/stop, **audited** (`impersonation`
  log), self-impersonation no-ops. Banner via Filament `BODY_START` render hook;
  `GET /impersonate/leave` restores the original user.

### Two-factor authentication (TOTP)
- Migration adds `is_active`, `suspended_at`, `two_factor_secret` (encrypted),
  `two_factor_recovery_codes` (encrypted array), `two_factor_confirmed_at`.
- `App\Support\Auth\TwoFactor` (pragmarx/google2fa + bacon QR) and the
  `HasTwoFactorAuthentication` trait (enrol → confirm → enabled; recovery codes single-use).
- Enrolment UI: Filament **Security** page (`/admin/security`, in the user menu) with QR,
  manual key, recovery codes, confirm/disable.
- Login challenge: `EnsureTwoFactorChallengeCompleted` middleware (in the panel's
  `authMiddleware`) redirects 2FA-enabled users to a standalone challenge route until they
  pass; accepts a TOTP code or a recovery code, rate-limited (5/min).

### Panel auth features
- Enabled Filament `->passwordReset()` and `->emailVerification()` for the back-office.

### Investor-portal auth (Livewire)
- `Login` (throttled 5/attempt, blocks suspended), `ForgotPassword`, `ResetPassword`
  (route named `password.reset` so the framework notification resolves it), and a guest
  `auth` layout. Email verification via `EmailVerificationController`
  (`verification.notice/verify/send`); the portal `dashboard` is gated by `auth` + `verified`.
  Header is auth-aware (sign-in / sign-out), logout invalidates the session.

### Seeders
- `BootstrapAdminSeeder` → Super Admin (`superadmin@example.com`).
- `DemoUsersSeeder` → one account per other role (see README). All password `password`.

### Tests (35 passing, 108 assertions)
- Role/permission matrix per role (can/can't), Super-Admin Gate::before, Auditor read-only.
- Panel access (admit back-office, forbid client, forbid suspended, 2FA redirect).
- Impersonation (start/stop, audited, denied to non-super, self no-op).
- 2FA (verify/reject, recovery codes, enrol→confirm, challenge pass/fail).
- Portal login (success, bad creds, suspended, validation).
- Filament resource rendering + authorization (admin renders; auditor can't create; RM forbidden).

---

## Key decisions
- **Permission matrix is data, not scattered strings** (`PermissionRegistry`). Future phases
  reference `{subject}.{ability}` and add a `BasePolicy` subclass — no new permission plumbing.
- **2FA challenge is a standalone route**, not a Filament page, so an unverified-2FA session
  never sees panel chrome and there's no redirect loop.
- **Super Admin God-mode via `Gate::before`.** Consequence: policy-level "never" rules
  (e.g. self-impersonation) are enforced in the **service/UI**, not the policy, because the
  before-hook short-circuits policies for Super Admin. Documented in the impersonation tests.
- **Portal & back-office share the `web` guard.** A client is kept out of `/admin` by
  `canAccessPanel`; staff *can* view the portal (harmless — they have no investments).

## Assumptions & deviations
- **No portal self-registration.** Clients are created by staff (Phase 2) and seeded
  verified, so the portal email-verification path is implemented but rarely exercised yet.
- **Email delivery** is captured by Mailpit locally (password-reset / verification mails);
  real delivery + templated notifications are Phase 10.
- Pest pinned to v2 / PHP 8.2 (unchanged from Phase 0).

## Handoff checklist
- [x] `migrate:fresh --seed` runs clean (roles, permissions, Super Admin, 6 demo users)
- [x] Full suite green (35 passed) covering permission/state/auth/validation paths
- [x] No dead buttons or placeholder copy (portal CTAs/links all resolve)
- [x] `User` audited; impersonation audited
- [x] Decisions/assumptions recorded; README status + per-role logins updated

## Notes for Phase 2 (what you can rely on now)
- Gate everything with permissions named `{subject}.{ability}` from `PermissionRegistry`.
  `client` and `stakeholder` subjects **already exist** with full CRUD+export grants assigned
  (RM gets create/edit/export; Auditor view/export; Admin all). Just add `ClientPolicy extends
  BasePolicy { protected string $subject = 'client'; }` and Filament will honour it.
- `User` has roles; relationship-manager scoping (Phase 2) can filter by
  `assigned_relationship_manager_id` referencing `users.id` and check `isBackOfficeUser()` /
  role. The RM demo user is `rm@example.com`.
- Auditing pattern (`Auditable` + `RecordsActivity` + `$auditExcept`) is ready for the new
  Client/Stakeholder models.
- The portal layout + components and the `auth` guest layout are ready for client-facing screens.
