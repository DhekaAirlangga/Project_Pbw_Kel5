# t13 — PARKIRKU Focused Runtime Validation

## Summary

The CI4 application started successfully on PHP 8.2.12 at `http://127.0.0.1:8080/`. Read-only MySQL connectivity passed and the canonical/legacy route set returned the expected 200/302 statuses. PHPUnit and Playwright browser validation passed after test-code fixes.

Live authenticated write workflows remain explicitly unverified because no isolated test database or rollback fixture was available; no migration, seed, reset, DDL, or DML was executed.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t6-teamlead.md` — approved critical journeys and per-capability fallback contract.
- `.github/modernize/rearchitecture/artifacts/t9-architect.md` — route, session, and architecture conformance evidence.
- `.github/modernize/rearchitecture/artifacts/t9.1-devops.md` — no-migration setup requirements.
- `.github/modernize/rearchitecture/artifacts/t11-architect.md` — prior startup, route, syntax, and PHPUnit evidence.
- `.github/modernize/rearchitecture/artifacts/t12-security.md` — known LOW-severity GET logout finding and security boundaries.

## Evidence Mapping

- `t6-teamlead.md#Legacy URL Matrix` → `/`, canonical auth routes, legacy auth routes, protected dashboard/report aliases, and function demo were exercised.
- `t6-teamlead.md#Test Data Strategy` → existing `parkirku_up` was used read-only; mutation tests were not invented or run against live data.
- `t6-teamlead.md#Critical Journeys` → public entry, invalid authentication, role-context isolation, and protected-route denial are covered.
- `t9-architect.md#Conformance Evidence` → actual explicit routes, role-context service, and MySQL-backed handlers were exercised by PHPUnit/HTTP/browser tests.
- `t12-security.md#LOW — Logout changes session state over GET` → this remains an upstream finding; runtime validation did not modify the source to remediate it.

## Test Artifacts Added

- `tests/Feature/LegacyRouteFeatureTest.php` — public canonical/legacy entry and unauthenticated dashboard redirects.
- `tests/Feature/AuthenticationFeatureTest.php` — missing and invalid Civitas/Mitra/Admin authentication without session creation.
- `tests/Feature/RoleContextFeatureTest.php` — separate role-context activation and protected-route denial.
- `tests/e2e/parkirku.spec.js` — public/legacy browser entry and invalid Civitas login.
- `phpunit.dist.xml` — existing test configuration now parameterizes MySQL test access to `localhost/parkirku_up`, no migration or seed setup.
- `package.json` and `package-lock.json` — Playwright test dependency and `test:e2e` script.

## Environment

- UTC start: `2026-12-02T21:41:55.4077194Z`
- UTC end: `2026-12-02T21:48:15.6984288Z`
- PHP: 8.2.12
- Composer: 2.11.3
- Node.js: v24.11.1
- Docker: unavailable (`docker` command missing)
- Playwright: available; Chromium and headless shell installed; Playwright test dependency 1.65.2
- MySQL: available at `localhost:3306/parkirku_up`; read-only table inspection succeeded

## Runtime Verdict

```text
environment:
  docker: UNAVAILABLE — docker command missing
  node: AVAILABLE — v24.11.1
  playwright: AVAILABLE — Chromium installed and 2 browser tests passed
  infra-tier: FALLBACK(Existing MySQL, read-only) — Docker unavailable and no isolated test database/rollback fixture was available
  browser-tier: PRIMARY(Playwright) — Chromium headless flows passed
startup: PASS — php spark serve --host 127.0.0.1 --port 8080, / returned HTTP 200
integration: PASS — exit_code: 0, passed: 12, failed: 0, skipped: 0, scope: PHPUnit feature/unit plus read-only MySQL probe
e2e: PASS — exit_code: 0, passed: 2, failed: 0, flows: public/legacy entry and invalid Civitas login, boundary: real browser/CI4 HTTP
overall: NEEDS_SIGNOFF — all startup and available read-only/browser validation passed; live authenticated MySQL mutation and isolated-database coverage remain blocked
```

## Test Results

### Canonical PHPUnit Suite
- Command: `composer test --no-interaction`
- Exit code: 0
- Passed: 12
- Failed: 0
- Skipped: 0
- Assertions: 53

### Playwright Browser Suite
- Command: `npx.cmd playwright test tests/e2e/parkirku.spec.js --reporter=line --workers=1`
- Exit code: 0
- Passed: 2
- Failed: 0
- Flows: public/legacy entry; invalid authentication does not reach a member dashboard

### HTTP Route Smoke
- Command: `curl.exe` probes against `http://127.0.0.1:8080`
- Passed: 15 expected route outcomes
- 200: `/`, `/index.php`, Civitas/Mitra/Admin auth pages, three legacy login aliases, function demo
- 302: four protected dashboard aliases and the report alias

### MySQL Read-Only Probe
- Command: `php spark db:table parking_locations`
- Exit code: 0
- Returned six active location rows and did not execute DDL/DML.

### Route and PHP Verification
- `php spark routes`: exit 0; canonical and legacy routes registered.
- PHP lint of three new feature test files: exit 0.

## Known Gaps and Blockers

- Live authenticated reservation/profile/admin/manager mutation flows were not run because no isolated test database or rollback fixture was available.
- Docker infrastructure parity is unavailable, but read-only MySQL and Playwright remained independently available.
- The upstream LOW-severity GET logout finding remains in t12 and was not changed because this tester role cannot modify production source.
- No MySQL schema/data migration, reset, seed, drop, truncate, or mutation was executed.

## Issues Found

| Severity | Description | Escalated To |
|---|---|---|
| INFO | Authenticated mutation journeys lack isolated database validation | PM sign-off / DBA and backend follow-up |
| LOW | Upstream GET logout remains cross-site-logout-capable | Backend/frontend remediation already identified by t12 |

## [DONE] Conditions

- Startup: PASS
- PHPUnit integration: PASS
- Playwright E2E: PASS
- Mutation coverage: BLOCKED by unavailable isolation
- Overall: NEEDS_SIGNOFF
