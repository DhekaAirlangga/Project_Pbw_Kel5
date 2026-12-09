# t9 — CI4 Architecture Conformance Review (Post-Remediation)

## Verdict

The runtime migration follows the approved CI4 structure and the key cutover invariants: HTTP requests are routed to CI4 controllers, old PHP handlers are not included, role context is route-activated, and MySQL query/transaction semantics are retained. The README migration-guidance issue from the initial review is resolved. No blocking finding remains; two non-blocking architecture alignment findings remain unchanged below. This is not the independent startup/build smoke review assigned to t11.

## Findings

### RESOLVED — README previously gave contradictory database migration instructions

- Remediation evidence: README setup now requires an already-prepared PARKIRKU database, states startup does not migrate or alter schema/data, labels historical SQL reference-only, explicitly prohibits importing schema/migration SQL and running `php spark migrate`, and notes reservation tables/columns must already exist.
- Verification: five focused README assertions passed. No database migration or write was executed.

### WARNING — Parking/manager persistence bypasses the declared Model layer (unchanged)

- Evidence: `app/Services/ParkingService.php:17-19` and `app/Services/ManagerService.php:12-14` retain a raw `BaseConnection`; their workflow methods issue the location, reservation, admin, and reporting SQL directly. The table Models exist under `app/Models/`, but the two operational services do not use them. `AuthService` does use the user Models.
- Impact: the implementation differs from `architecture_index.md#Target Structure`, which allocates table access to Models and workflow logic to Services; persistence concerns and transaction code are less consistently separated.
- Mitigation: either move table-specific access into the existing Models while keeping multi-row transactions/orchestration in Services, or record an explicit architecture decision allowing these DB-backed Services to act as repositories. This is not evidence that the present SQL behavior is incorrect.

### LOW — Legacy parking operation route advertises GET (unchanged)

- Evidence: `app/Config/Routes.php:33` maps both GET and POST to `actions/parking_operations.php`; `app/Controllers/ParkingOperations.php:12-15` rejects non-POST requests with HTTP 403. The approved route contract is POST-only.
- Impact: an unsupported method is registered and returns a denial instead of being rejected at route matching.
- Mitigation: register only POST for the legacy alias, consistent with the canonical `/parking/operations` route.

## Conformance Evidence

- Standard CI4 layers are present: `app/Controllers/`, `app/Models/`, `app/Services/`, `app/Views/`, `app/Config/Routes.php`, and `public/index.php`/`public/assets/`.
- `app/Config/Routing.php` disables auto-routing; `php spark routes` shows the explicit canonical and legacy aliases, and the global `csrf` before-filter is active.
- Search of `app/Controllers`, `app/Services`, and `app/Models` found no `require`/`include` of legacy handlers, native `$_SESSION`/`session_start`, PDO construction, or direct `header()` redirects. Legacy operational PHP files remain outside `public/`; only `public/index.php` is a PHP web entry point.
- `RoleContextService` stores role-keyed contexts and synchronizes compatibility aliases; member, Manager, Faculty Admin, report, and parking controllers activate their route role. Protected admin operations reload active role/location data from MySQL.
- Parking and Manager services preserve MySQL time operations and locking/transaction patterns, including `NOW()`, `DATE_ADD`, `TIMESTAMPDIFF`, `FOR UPDATE`, and transaction boundaries.
- The frontend report describes the existing views/assets integrated through CI4; no asset or source files were changed in this review.

## Test Results

- Command: `composer test --no-interaction`
  - Passed: 7; Failed: 0; Skipped: 0; Assertions: 21.
- Command: `php spark routes`
  - Passed: command exit 0; canonical and legacy handlers are registered and CI4 reports the CSRF filter. The route listing also reconfirms the legacy parking alias accepts GET and POST, contrary to the POST-only contract.
- Command: focused PowerShell assertions against `README.md`
  - Passed: 5; Failed: 0; Skipped: 0.
- Command: `git diff --check`
  - Passed: exit 0.
- Runtime build/startup: not repeated; independently verified by t11.
- Database: no migrations, resets, destructive SQL, or data writes were performed by this review. Live MySQL write-flow validation remains outside this architecture review.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t1-architect.md` — approved CI4 migration scope and invariants.
- `.github/modernize/rearchitecture/artifacts/architecture_index.md` — target layer boundaries, route/session contracts, and implementation guide.
- `.github/modernize/rearchitecture/artifacts/migration_boundary.yaml` — runtime rewrite scope and rules permitting unreachable legacy PHP source.
- `.github/modernize/rearchitecture/artifacts/t7-backend.md` and `t7-backend-implementation.md` — backend implementation claims, route/session/data evidence, and limitations.
- `.github/modernize/rearchitecture/artifacts/t8-frontend.md` — view and public asset integration claims.
- `.github/modernize/rearchitecture/artifacts/t9.1-devops.md` — database setup guidance remediation and its focused verification report.
- `.github/modernize/rearchitecture/artifacts/t11-architect.md` — independent full-source syntax, dependency, test, and startup evidence.

## Evidence Mapping

- `architecture_index.md#Target Structure` → current CI4 layer inventory; direct DB access in `ParkingService`/`ManagerService` is the recorded boundary deviation.
- `architecture_index.md#Route and Compatibility Map` → `app/Config/Routes.php` and current `php spark routes`; legacy parking GET registration remains the POST-only contract deviation.
- `architecture_index.md#Session, Authorization, and CSRF Invariants` → `RoleContextService`, protected controllers, `app/Config/Filters.php`, and route listing confirm route-based role activation, DB revalidation, and global CSRF.
- `migration_boundary.yaml::{runtime_reachable,must_rewrite,legacy_allowed_to_remain}` → standard CI4 entry/layers exist; legacy sources are retained outside `public/` and are not included by CI4 runtime handlers.
- `t7-backend.md#Implementation` and `t8-frontend.md#Status` → implementations and their reported test/UI coverage are independently supported by current route inspection and the passing unit-test command.
- `t9.1-devops.md#Summary` and `#Test Results` → README's no-migration/setup guidance is now consistent with the preserved-schema requirement; the current five focused assertions pass.
- `t7-backend.md#Safety and Limitations` → no schema/data mutation was executed during this review; database write flows remain unverified here.
