# PARKIRKU — CI4 Implementation Guide

## Target Structure

Implement a real CI4 application; controllers must own HTTP orchestration, services the role/session and parking workflows, models the PDO-equivalent table access, and views the existing server-rendered presentation. Keep existing CSS, JS, logos, and unrelated images byte-for-byte; place browser-delivered files under `public/assets/`. Use `public/index.php` as the sole web entry point and `app/Config/Routes.php` for explicit routes.

Suggested boundaries:

- `app/Controllers`: `HomeController`, `AuthController`, `MemberDashboardController`, `FacultyAdminController`, `ManagerController`, `ReportController`, `ParkingOperationsController`, `LegacyRedirectController`.
- `app/Models`: `CivitasUserModel` (`users_civitas`), `MitraUserModel` (`users_mitra`), `AdminUserModel` (`users_admin`), `ParkingLocationModel` (`parking_locations`), `ParkingReservationModel` (`parking_reservations`); `parkir_log` remains an existing legacy table, not a new source of truth.
- `app/Services`: `RoleContextService`, `ParkingService`, profile/upload and reporting collaborators as needed. Keep multi-row reservation, start/finish and location-capacity decisions inside explicit DB transactions.
- `app/Views`: preserve the Indonesian copy, forms, DOM structure/classes and print styles; separate the shared Civitas/Mitra member page into view partials without redesigning it.
- `app/Config/Routes.php`: canonical CI4 routes plus explicit legacy `.php` aliases.
- `public/assets`: copy current styles and images, including profile uploads; protect and validate uploads and preserve current public image URLs.
- `writable`: CI4 cache/log/session runtime files only; never relocate or overwrite user images without a controlled copy.

Do not use a controller that `require`s the old PHP page, a legacy PHP endpoint as the CI4 front controller, or a duplicate in-memory database. The DB name, columns, enum values, foreign keys, existing records, and SQL timestamp semantics remain unchanged. Do not execute SQL migrations or reset/seed the live database during this migration.

## Route and Compatibility Map

Canonical routes are design targets; choose stable route names and keep them centralized in `Routes.php`.

| Existing URL / method | CI4 handler / canonical destination | Compatibility rule |
|---|---|---|
| `/`, `/index.php`, `/index.php?beranda=1` GET | `HomeController::index` (`/`) | Keep home and session-aware dashboard link behavior; `beranda=1` must show home rather than auto-forward. |
| `/auth/login_civitas.php` GET/POST | `AuthController::civitas` (`/auth/civitas`) | Preserve both form variants (`register_civitas`, `login_civitas`) and POST fields; alias old URL directly to handler so POST is not lost. |
| `/auth/login_mitra.php` GET/POST | `AuthController::mitra` (`/auth/mitra`) | Preserve registration/login variants and generated ID behavior. |
| `/auth/login_admin.php` GET/POST | `AuthController::admin` (`/auth/admin`) | One endpoint authenticates `manager` and `faculty_admin`; dispatch by role after verification. |
| `/auth/logout.php?role=…` GET | `AuthController::logout` (`/auth/logout/{role}` or `/auth/logout?role=`) | Clear only requested role context; redirect to home with existing success flash. |
| `/dashboard/dashboard_civitas.php` GET/POST | `MemberDashboardController` role `civitas` (`/dashboard/civitas`) | Preserve profile, image, reservation, card, history and fragment destinations. |
| `/dashboard/dashboard_mitra.php` GET/POST | `MemberDashboardController` role `mitra` (`/dashboard/mitra`) | Same shared UI/workflow, with Mitra-specific profile and identifier fields. |
| `/dashboard/dashboard_admin.php` GET | `FacultyAdminController::index` (`/dashboard/faculty-admin`) | Resolve active account from DB on each request; scope every query and action to assigned `location_id`. |
| `/dashboard/dashboard_manager.php` GET/POST | `ManagerController` (`/dashboard/manager`) | Keep location, capacity, admin create/reassign/enable-disable operations and their validation/transaction rules. |
| `/dashboard/laporan.php?role=…&location_id=…&status=…` GET | `ReportController::index` (`/reports`) | Faculty admin location is server-derived and cannot be overridden by query; manager may filter by location/status; retain print action. |
| `/actions/parking_operations.php` POST | `ParkingOperationsController::operate` (`/parking/operations`) | Keep start/finish operation names, reservation/location ownership check, CSRF, `FOR UPDATE`, server `NOW()`, and redirect feedback. |
| `/actions/proses.php` legacy GET/POST | Legacy handler redirect to home or role dashboard | Preserve explanatory error flash and role-directed redirect; do not re-enable old arbitrary vehicle insertion. |
| `/actions/keluar.php` legacy GET/POST | Legacy handler redirect to home or role dashboard | Preserve explanatory error flash and role-directed redirect; exit is performed only by authorized faculty-admin operation. |
| `/tools/tes_functions.php` GET | Optional CI4 demo route/view (`/tools/function-demo`) | Preserve only if included in compatibility acceptance; it is a learning/demo page, not an operational workflow. |
| `/tools/reset_session2.php` GET | Optional compatibility redirect | Legacy utility only clears `kendaraan`, `error` and `sukses` session keys; do not make it clear role contexts. |

Use explicit old-path routes including `.php`; ensure the public rewrite sends missing legacy paths to CI4. Do not leave an executable legacy endpoint taking precedence over the CI4 route. The CI4 landing/dashboard paths and legacy aliases must not duplicate business logic.

## Session, Authorization, and CSRF Invariants

1. Reproduce the four-key context map `auth_contexts[manager|faculty_admin|civitas|mitra]` and the legacy aliases `_active_auth_role`, `auth_role`, and `user_data` through CI4's Session service. Port the behavior in `tools/session.php`: sync legacy active state into the map, activate a requested role from its stored context, save a role context after login/register, and clear only the selected role on logout.
2. Explicitly activate the role from the route (not a single global role assumed for every tab). Authentication/authorization must use the route's role and corresponding context. Keep each role context across browser tabs and prevent logging out one role from erasing other role contexts.
3. Re-query `users_admin` for `active`, `role`, and `location_id` on protected admin/report/action requests. Never trust a session-supplied faculty ID; faculty admin reads and writes are constrained by assigned `location_id`.
4. Preserve safe password verification and hashing. Do not put password hashes into session context.
5. Enable CI4 CSRF protection for state-changing requests and emit CI4 token fields in migrated forms. Preserve validation semantics of legacy `profile_token`, `parking_csrf`, and `manager_csrf` during compatibility; make token regeneration/rotation compatible with redirect-after-post and the CI4 CSRF filter.
6. Preserve one-time `sukses`/`error` messages across POST-redirect-GET. Keep query/fragment redirects (`#profile`, `#parking-location`, `#reservations`) where possible.

## Data and Presentation Invariants

- Preserve schema from `database/schema.sql` and the applied historical migrations. This migration adds no tables/columns and runs no SQL migration. Existing schema scripts are reference material only; never import them over a populated DB.
- Preserve DB-side clock rules (`NOW`, `DATE_ADD`, `TIMESTAMPDIFF`), status casing/enums, expiration window (30 minutes), reservation and plate duplicate checks, capacity checks, and exact accounting rule (ceil elapsed seconds / 3600, minimum one hour; rates and ten-hour discount from `tools/functions.php`).
- Preserve transaction/locking boundaries in `dashboard/member_dashboard.php`, `dashboard/dashboard_manager.php`, and `actions/parking_operations.php`; keep row locking for capacity/location/reservation mutations.
- Preserve role-specific UI output and the existing CSS/assets, labels, printable report and digital card/barcode. Use CI4 escaping and route helpers without changing visible copy/layout.
- Profile upload: allow current JPEG/PNG/WEBP and 3 MB limit, retain URL compatibility for existing `assets/images/profiles/...` values, and avoid deleting files outside the profile upload directory.

## Implementation Guide

This index is not the full contract. Do not implement from this file alone; follow the artifact paths below.

### Global artifacts

- `unit_graph.yaml` — all roles: unit boundaries, source evidence, route methods and shared references; find assigned unit by `name`.
- `migration_boundary.yaml` — all roles: exact runtime rewrite scope; use `must_rewrite`/`copy_as_is`; source anchors are evidence, not rewrite targets.
- `wire_contracts.yaml` — controllers/models: route form/query, response/redirect, SQL and transaction contracts; filter by `unit`.
- `shared_modules.yaml` — workers that touch helpers/session/data access: filter `used_by_units`; use only listed `fields`.
- `cross_unit_state.yaml` — auth/dashboard/report workers: filter flows where `writer.unit` or `reader.unit` is your unit; preserve `must_preserve` state.

### Per-unit contract

For each unit `<name>`, read all of:

- `units/<name>/behavior.yaml` — preserved side effects, branches, error/redirect outcomes and transaction semantics.
- `units/<name>/bindings.yaml` — routes, HTTP methods, session/config/CSRF bindings to recreate.
- `units/<name>/unit_decomposition.yaml` — advisory only; `commit: false` means no split is mandated.

| Unit | External trigger | Required per-unit artifacts (behavior / bindings / advisory splits) |
|---|---|---|
| `home` | GET `/` and legacy `/index.php` | [`behavior.yaml`](./units/home/behavior.yaml), [`bindings.yaml`](./units/home/bindings.yaml), [`unit_decomposition.yaml`](./units/home/unit_decomposition.yaml) |
| `civitas-auth` | GET/POST `/auth/login_civitas.php` | [`behavior.yaml`](./units/civitas-auth/behavior.yaml), [`bindings.yaml`](./units/civitas-auth/bindings.yaml), [`unit_decomposition.yaml`](./units/civitas-auth/unit_decomposition.yaml) |
| `mitra-auth` | GET/POST `/auth/login_mitra.php` | [`behavior.yaml`](./units/mitra-auth/behavior.yaml), [`bindings.yaml`](./units/mitra-auth/bindings.yaml), [`unit_decomposition.yaml`](./units/mitra-auth/unit_decomposition.yaml) |
| `admin-auth` | GET/POST `/auth/login_admin.php` | [`behavior.yaml`](./units/admin-auth/behavior.yaml), [`bindings.yaml`](./units/admin-auth/bindings.yaml), [`unit_decomposition.yaml`](./units/admin-auth/unit_decomposition.yaml) |
| `logout` | GET `/auth/logout.php?role=` | [`behavior.yaml`](./units/logout/behavior.yaml), [`bindings.yaml`](./units/logout/bindings.yaml), [`unit_decomposition.yaml`](./units/logout/unit_decomposition.yaml) |
| `civitas-dashboard` | GET/POST `/dashboard/dashboard_civitas.php` | [`behavior.yaml`](./units/civitas-dashboard/behavior.yaml), [`bindings.yaml`](./units/civitas-dashboard/bindings.yaml), [`unit_decomposition.yaml`](./units/civitas-dashboard/unit_decomposition.yaml) |
| `mitra-dashboard` | GET/POST `/dashboard/dashboard_mitra.php` | [`behavior.yaml`](./units/mitra-dashboard/behavior.yaml), [`bindings.yaml`](./units/mitra-dashboard/bindings.yaml), [`unit_decomposition.yaml`](./units/mitra-dashboard/unit_decomposition.yaml) |
| `faculty-admin-dashboard` | GET `/dashboard/dashboard_admin.php` | [`behavior.yaml`](./units/faculty-admin-dashboard/behavior.yaml), [`bindings.yaml`](./units/faculty-admin-dashboard/bindings.yaml), [`unit_decomposition.yaml`](./units/faculty-admin-dashboard/unit_decomposition.yaml) |
| `manager-dashboard` | GET/POST `/dashboard/dashboard_manager.php` | [`behavior.yaml`](./units/manager-dashboard/behavior.yaml), [`bindings.yaml`](./units/manager-dashboard/bindings.yaml), [`unit_decomposition.yaml`](./units/manager-dashboard/unit_decomposition.yaml) |
| `parking-report` | GET `/dashboard/laporan.php` | [`behavior.yaml`](./units/parking-report/behavior.yaml), [`bindings.yaml`](./units/parking-report/bindings.yaml), [`unit_decomposition.yaml`](./units/parking-report/unit_decomposition.yaml) |
| `parking-operation` | POST `/actions/parking_operations.php` | [`behavior.yaml`](./units/parking-operation/behavior.yaml), [`bindings.yaml`](./units/parking-operation/bindings.yaml), [`unit_decomposition.yaml`](./units/parking-operation/unit_decomposition.yaml) |
| `legacy-entry-redirect` | GET/POST `/actions/proses.php` | [`behavior.yaml`](./units/legacy-entry-redirect/behavior.yaml), [`bindings.yaml`](./units/legacy-entry-redirect/bindings.yaml), [`unit_decomposition.yaml`](./units/legacy-entry-redirect/unit_decomposition.yaml) |
| `legacy-exit-redirect` | GET/POST `/actions/keluar.php` | [`behavior.yaml`](./units/legacy-exit-redirect/behavior.yaml), [`bindings.yaml`](./units/legacy-exit-redirect/bindings.yaml), [`unit_decomposition.yaml`](./units/legacy-exit-redirect/unit_decomposition.yaml) |
| `function-demo` | GET `/tools/tes_functions.php` | [`behavior.yaml`](./units/function-demo/behavior.yaml), [`bindings.yaml`](./units/function-demo/bindings.yaml), [`unit_decomposition.yaml`](./units/function-demo/unit_decomposition.yaml) |
| `session-reset-utility` | GET `/tools/reset_session2.php` | [`behavior.yaml`](./units/session-reset-utility/behavior.yaml), [`bindings.yaml`](./units/session-reset-utility/bindings.yaml), [`unit_decomposition.yaml`](./units/session-reset-utility/unit_decomposition.yaml) |

### Completion evidence required from implementation workers

Report artifact paths read; the `must_preserve` branches/effects implemented; any unresolved/deferred contract; build/test command and result; runtime URL/status; confirmation that data/schema were not reset/migrated; and confirmation old `.php` URLs reach CI4.

## Upstream Artifacts Consumed

none — no dependency artifacts provided

## Evidence Mapping

none — no dependency artifacts provided
