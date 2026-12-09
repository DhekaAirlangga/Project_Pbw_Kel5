# t6 — PARKIRKU Focused Regression and Runtime Validation Strategy

## Summary

This plan defines the mandatory validation contract for the CI4 migration. It preserves all P1 journeys in t4, makes role isolation and MySQL semantics explicit, and specifies independent Docker, Node/Playwright, and database capability gates. No SQL migration, schema reset, table drop, or live-data seed is authorized.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t1-architect.md` and linked `architecture_index.md`, `wire_contracts.yaml`, `cross_unit_state.yaml` — target CI4 structure, routes, sessions, CSRF, and SQL contracts.
- `.github/modernize/rearchitecture/artifacts/t2-dba.md` — live MySQL inventory, table/query contracts, transaction semantics, and no-change safeguards.
- `.github/modernize/rearchitecture/artifacts/t4-pm.md` — S1–S11 scenarios and REQ-001–REQ-014 acceptance requirements.
- `.github/modernize/rearchitecture/board.md` — dependency and phase state.
- Role learnings: `devops/ci4-php-runtime`, `dba/mysql-migration-no-auto-run`, `architect/ci4-role-context-preservation`, `pm/role-context-parity`.

## Evidence Mapping

- `t1-architect.md` architecture/session/route contracts → Testing Strategy and legacy URL matrix.
- `t2-dba.md` no-mutation and MySQL transaction contracts → Test Data Strategy and infra-tier fallback.
- `t4-pm.md` S1–S11 and REQ-001–REQ-014 → Critical Journeys and Acceptance Criteria.

## Testing Strategy

### appType

Server-rendered HTML application with MySQL-backed controllers, role-keyed sessions, CI4 CSRF, native PHP 8.2, Composer 2.8.12, and legacy `.php` compatibility routes.

### Legacy Test Assets

- `legacyTestAssets`: none found in the repository at preflight.
- `source`: discovered by repository scan.
- `migrationDecision`: discard (no legacy test suite exists); no legacy test mapping table is applicable.
- Canonical target: CI4's PHPUnit runner through `php spark test` once t5/t7 provide the scaffold and implementation. Playwright tests must be added under `tests/e2e/` or `e2e/` and reached from the project validation instructions.

### Critical Journeys

1. **Public entry and legacy compatibility** — landing, `beranda=1`, Civitas/Mitra/Admin login links, report/function-demo links, and all `t4` legacy paths.
2. **Civitas and Mitra authentication** — valid and invalid/duplicate registration/login, role dispatch, pass data, and login-required redirects.
3. **Member profile and pass** — Civitas/Mitra identity, profile edit, allowed image types/size, history, and pass rendering.
4. **Reservation lifecycle** — reserve, capacity/duplicate/inactive checks, 30-minute expiry, cancel, history, and transactional write/read-back.
5. **Faculty operations and scope** — DB-verified assigned location, plate/type matching, start, complete, rate/cost, and cross-location denial.
6. **Manager and reports** — location/Admin operations, reassignment safety, status/location filters, summary/revenue, and print rendering.
7. **Separate role contexts and CSRF** — four role contexts across tabs, role-only logout, wrong-role denial, and missing/stale token rejection.

### Primary Validation Stack

1. **Startup:** `php spark serve` from repository root with PHP 8.2.12 and CI4.
2. **HTTP integration:** CI4 PHPUnit `FeatureTestTrait`/`CITestStreamFilter` with the existing MySQL runtime and isolated transaction/cleanup where supported.
3. **Database:** existing live MySQL `parkirku_up` only for read-only startup/data checks; mutation tests use a dedicated, pre-existing test database or explicit transaction rollback. No migrations or seeders may run.
4. **Browser E2E:** Playwright against the running server for server-rendered HTML. `npx.cmd playwright install chromium` or the equivalent Playwright install command must be attempted by t13.
5. **Route smoke:** HTTP 2xx/redirect checks for every canonical and legacy route, including POST preservation.

### Per-Capability Fallback Matrix

| Capability axis | Prerequisite | Primary | Fallback | Known gap |
|---|---|---|---|---|
| `infra-tier` | Docker daemon or available real MySQL | Docker real DB when available; otherwise existing MySQL for integration/read checks | Existing MySQL; no Docker needed if MySQL is available and no DDL/DML reset | Docker-specific parity unavailable; test isolation depends on transaction rollback or a dedicated test DB |
| `browser-tier` | Node.js + Playwright Chromium | Playwright browser flows | CI4 feature/HTTP tests; browser screenshots/layout/printing unverified | Static assets, real browser redirects, rendered CSS, print controls, and tab behavior are not visually verified |
| `npx-install` | Browser binaries downloadable | Chromium installed in Playwright cache | Framework-native HTTP testing only after exact install error is captured | Actual browser rendering gap |

Docker availability is independent of Node/Playwright. Docker being unavailable does not justify dropping Playwright. A real MySQL runtime failure is not improvable with H2/SQLite because existing reservation SQL and MySQL timestamp/transaction semantics must remain authoritative.

### Environment Requirements

- Active PHP: 8.2.12.
- Active Composer: 2.8.12.
- Required PHP modules: `intl`, `mbstring`, `pdo_mysql`.
- Existing MySQL runtime when integration/data checks execute.
- Node.js available for Playwright; browser binary availability must be attempted by t13.
- Docker is not required for validation and was unavailable at planning time.

### Test Data Strategy

- Never run `database/schema.sql`, any SQL migration file, `spark migrate`, seeders, `db:seed`, `DROP`, `TRUNCATE`, or `RESET`.
- Preserve live account/location/reservation data byte-for-byte where not modified.
- Use unique identifiers and test-prefixed names for any permitted test write.
- Use transaction rollback for writes where each test can execute inside one transaction.
- If no isolated test database/rollback is available, restrict validation to read-only smoke and document mutation coverage as blocked; do not substitute fake or in-memory schema for MySQL contract tests.
- Profile-image tests must use a temporary upload fixture, verify no external file deletion, and clean up only files created by the test.
- Test cleanup must remove only records/files created by the test.

### Unit/Integration Test Scaffold

The t5/t7 implementers must ensure the runnable CI4 test scaffold contains:

- `tests/Unit/RoleContextServiceTest.php` — context save/activate/remove and alias synchronization.
- `tests/Feature/AuthenticationFeatureTest.php` — Civitas/Mitra/Admin auth and wrong-role/unauthenticated redirects.
- `tests/Feature/MemberReservationFeatureTest.php` — profile, reserve/cancel/history write/read-back and CSRF rejection.
- `tests/Feature/FacultyOperationsFeatureTest.php` — DB-verified location scope, start/finish, out-of-scope rejection.
- `tests/Feature/ManagerReportFeatureTest.php` — location/admin/report operations and server-derived faculty scope.
- `tests/Feature/LegacyRouteFeatureTest.php` — canonical and legacy routes/POST aliases.
- `tests/e2e/role-context.spec.ts` — multi-tab role sessions and role-only logout.
- `tests/e2e/member-reservation.spec.ts` — reserve/cancel/history browser flow.
- `tests/e2e/admin-manager.spec.ts` — Faculty/Admin and Manager browser flows, if test data is available.

The test scaffold should share setup helpers for:

- session and CSRF bootstrap;
- role context activation;
- database transaction/cleanup;
- database availability detection;
- unique test IDs;
- legacy-to-canonical route resolution;
- authenticated browser fixtures.

Every implementation task must run module-level tests and report pass/fail/skip counts. A failed module test or DDL/DML mutation blocks completion of that task.

### Acceptance Criteria

- All critical journeys in this artifact pass or are explicitly blocked with executable evidence.
- Civitas/Mitra/Faculty Admin/Manager role boundaries are enforced; no session-only faculty scope is trusted.
- Reservation and parking operations preserve MySQL locking, status transitions, DB clocks, 30-minute expiry, and account/plate/capacity invariants.
- Missing/invalid/stale CSRF tokens reject state changes.
- Multiple role contexts survive separate tabs and role-specific logout clears only that role.
- Canonical and listed legacy URLs reach CI4 handlers or redirects with filters and POST semantics preserved.
- Existing UI copy/layout/assets remain, with no intentional redesign.
- Live records remain intact; no migration/seed/reset command is executed.

### Validation Review Expectations

t13 and t15 must verify:

- evidence for both capability axes, not one combined blanket result;
- startup output and readiness/status;
- pass/fail/skip counts and exact exit codes;
- test mapping to REQ/SC identifiers;
- actual mutation cleanup and live-data integrity evidence;
- Playwright install/result or exact fallback error;
- MySQL probe/result or exact blocker;
- no DDL/DML from the migration, test, or startup path.

## Legacy URL Matrix for Validation

| Legacy URL | Required t13 check |
|---|---|
| `/`, `/index.php`, `index.php?beranda=1` | Landing/redirect behavior |
| `/auth/login_civitas.php` | GET/POST login and registration |
| `/auth/login_mitra.php` | GET/POST login and registration |
| `/auth/login_admin.php` | GET/POST shared admin login |
| `/auth/logout.php?role=` | Role-only logout |
| `/dashboard/dashboard_civitas.php` | Civitas dashboard |
| `/dashboard/dashboard_mitra.php` | Mitra dashboard |
| `/dashboard/dashboard_admin.php` | Faculty dashboard |
| `/dashboard/dashboard_manager.php` | Manager dashboard |
| `/dashboard/laporan.php` | Report scope/filters |
| `/actions/parking_operations.php` | POST operation |
| `/actions/proses.php`, `/actions/keluar.php` | Safe informational redirect |
| `/tools/tes_functions.php` | Demo page compatibility |
| `/tools/reset_session2.php` | Utility clears only non-role keys |

## Execution Preconditions

- t5 must complete Composer/CI4 scaffolding and t7/t8 must expose runnable endpoints.
- t13 may not invent a separate test framework or bypass `php spark test`.
- t13 must attempt Playwright independently of Docker/MySQL availability.
- t13 must not continue mutation tests if live MySQL is unavailable or isolation cannot be guaranteed.
- t13 must report per-axis gaps and exact commands/errors.

## Test Environment Evidence at Planning

- UTC preflight: `2026-12-02T20:41:13Z`
- PHP: `8.2.12`
- Composer: `2.8.12`
- `intl`: available
- `mbstring`: available
- `pdo_mysql`: available
- Node.js: `v24.11.1`
- npx: Playwright package CLI `1.65.2` resolved via `npx.cmd`
- Docker: unavailable
- Legacy test assets: none found
- MySQL: live probe was already verified read-only by upstream t2; no DDL/DML was run during t6

## Test Results

- Strategy artifact validation: PASS
- Docker check: NOT available
- Node check: available (`v24.11.1`)
- Playwright package CLI: resolved (`1.65.2`)
- PHP/Composer/extensions: `8.2.12`, `2.8.12`, `intl/mbstring/pdo_mysql` available
- Runtime test execution: not applicable for a planning task
