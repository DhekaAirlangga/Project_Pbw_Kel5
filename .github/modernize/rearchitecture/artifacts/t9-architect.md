# t9 — CI4 Architecture Conformance Review

## Verdict

The runtime migration follows the approved CI4 structure and the key cutover invariants: HTTP requests are routed to CI4 controllers, old PHP handlers are not included, role context is route-activated, and MySQL query/transaction semantics are retained. The architecture review is **conditionally conformant**: one HIGH documentation inconsistency needs correction before setup guidance is final; two lower-severity architecture alignment items are recorded below. This is not the independent startup/build smoke review assigned to t11.

## Findings

### HIGH — README gives contradictory database migration instructions

- Evidence: `README.md:42` warns against running migrations; `README.md:251` lists the SQL migration as a schema-changing operation; `README.md:317` says “Fitur reservasi membutuhkan migration database terbaru.”
- Impact: an installer may run a schema migration against an existing database, contrary to the approved preservation requirement and potentially affecting existing data/schema.
- Mitigation: explicitly say the required schema is expected to exist already; label historical SQL under `database/migrations/` as reference-only and remove the instruction implying that the application requires users to run it. Do not execute it as part of this correction.

### WARNING — Parking/manager persistence bypasses the declared Model layer

- Evidence: `app/Services/ParkingService.php:17-19` and `app/Services/ManagerService.php:12-14` retain a raw `BaseConnection`; their workflow methods issue the location, reservation, admin, and reporting SQL directly. The table Models exist under `app/Models/`, but the two operational services do not use them. `AuthService` does use the user Models.
- Impact: the implementation differs from `architecture_index.md#Target Structure`, which allocates table access to Models and workflow logic to Services; persistence concerns and transaction code are less consistently separated.
- Mitigation: either move table-specific access into the existing Models while keeping multi-row transactions/orchestration in Services, or record an explicit architecture decision allowing these DB-backed Services to act as repositories. This is not evidence that the present SQL behavior is incorrect.

### LOW — Legacy parking operation route advertises GET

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

## Verification

- Command: `composer test --no-interaction`
  - Passed: 7; Failed: 0; Skipped: 0; Assertions: 21.
- Command: `php spark routes`
  - Passed: explicit canonical/legacy route registration and global CSRF filter confirmed.
- Runtime build/startup: not repeated; owned by the subsequent t11 smoke-test task.
- Database: no migrations, resets, destructive SQL, or data writes were performed by this review. Live MySQL write-flow validation remains outside this architecture review.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t1-architect.md` — approved CI4 migration scope and invariants.
- `.github/modernize/rearchitecture/artifacts/architecture_index.md` — target layer boundaries, route/session contracts, and implementation guide.
- `.github/modernize/rearchitecture/artifacts/migration_boundary.yaml` — runtime rewrite scope and rules permitting unreachable legacy PHP source.
- `.github/modernize/rearchitecture/artifacts/t7-backend.md` and `t7-backend-implementation.md` — backend implementation claims, route/session/data evidence, and limitations.
- `.github/modernize/rearchitecture/artifacts/t8-frontend.md` — view and public asset integration claims.

## Evidence Mapping

- `architecture_index.md#Target Structure` → current CI4 layer inventory; direct DB access in `ParkingService`/`ManagerService` is the recorded boundary deviation.
- `architecture_index.md#Route and Compatibility Map` → `app/Config/Routes.php` and `php spark routes`; legacy parking GET registration is the POST-only contract deviation.
- `architecture_index.md#Session, Authorization, and CSRF Invariants` → `RoleContextService`, protected controllers, `app/Config/Filters.php`, and route listing confirm route-based role activation, DB revalidation, and global CSRF.
- `migration_boundary.yaml::{runtime_reachable,must_rewrite,legacy_allowed_to_remain}` → standard CI4 entry/layers exist; legacy sources are retained outside `public/` and are not included by CI4 runtime handlers.
- `t7-backend.md#Implementation` and `t8-frontend.md#Status` → implementations and their reported test/UI coverage are independently supported by current route inspection and the passing unit-test command.
- `t7-backend.md#Safety and Limitations` → this review executed no schema/data mutation; `README.md:317` remains inconsistent with the preserved-schema/no-migration requirement.
