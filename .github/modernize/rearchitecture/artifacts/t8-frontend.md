# t8 — CI4 Views and Public Assets

## Status

Frontend templates and static asset copies are implemented and rendered through CI4. Final syntax, PHPUnit, asset integrity, canonical/legacy route, and focused form checks passed.

## Deliverables

- Added native CI4 views: `app/Views/home/index.php`, `app/Views/auth/{civitas,mitra,admin}.php`, `app/Views/member/dashboard.php`, `app/Views/dashboard/{faculty_admin,manager}.php`, `app/Views/reports/index.php`, and `app/Views/tools/function_demo.php`.
- Copied all 9 original CSS/image files from `assets/` into `public/assets/` without overwriting an existing destination or changing source assets.
- Preserved PARKIRKU styling classes and key Indonesian copy, legacy form names, member role split, password visibility controls, profile/photo controls, dynamic Code 39 digital pass, reservation/history UI, Faculty Admin operations, Manager location/Admin controls, report filters and print behavior. Forms use CI4 CSRF fields plus the existing parking/manager role tokens and canonical CI4 URL helpers.
- Matched the member template path to `MemberDashboard::show()` (`view('member/dashboard')`) and shared the view data/route contract with backend.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t1-architect.md` and `architecture_index.md` — target view/asset placement, required legacy UI/URLs, role-context and CSRF constraints.
- `.github/modernize/rearchitecture/artifacts/t1-architect.md` linked unit contracts: `units/home/behavior.yaml`, `units/civitas-auth/behavior.yaml`, `units/mitra-auth/behavior.yaml`, `units/civitas-dashboard/behavior.yaml`, and `units/function-demo/behavior.yaml` — visible branches, expected form modes, and optional demo route behavior.
- `.github/modernize/rearchitecture/artifacts/t2-dba.md` — read-only MySQL check and no-schema/data-change safeguards.
- `.github/modernize/rearchitecture/artifacts/t4-pm.md` — S1–S11 and REQ-001–REQ-012 user-visible flows and parity criteria.
- `.github/modernize/rearchitecture/artifacts/t5-devops.md` — CI4 4.7.6 scaffold and public front-controller/assets paths.
- `.github/modernize/rearchitecture/artifacts/t6-teamlead.md` — runtime/route and test evidence expectations.

## Evidence Mapping

- `t1-architect.md#Target Structure` and `#Data and Presentation Invariants` → the new `app/Views/` templates and public asset copies preserve styles/classes, member pass and legacy form-field names.
- `t1-architect.md#Route and Compatibility Map` → templates post to CI4 auth, dashboard, report and parking-operation URLs; legacy route aliases remain the backend/router responsibility.
- `t1-architect.md#Session, Authorization, and CSRF Invariants` → role-specific dashboard/logout destinations and CI4 `csrf_field()` in state-changing forms.
- `t4-pm.md#S1` → home view contains the public sections and links for Civitas, Mitra, Admin, reporting and function demo.
- `t4-pm.md#S2–S11` → auth, member, Faculty Admin, Manager and report views retain the corresponding visible forms/actions.
- `t6-teamlead.md#Acceptance Criteria` → final canonical/legacy route and form probes passed; DB-backed mutation flows were not exercised against live records.

## Test Results

- Command: `composer test --no-interaction`
  - Passed: 7 tests; Failed: 0; Skipped: 0; Assertions: 21.
- Command: `php -l` across `app/Views/**/*.php`
  - Passed: 17 files; Failed: 0.
- Command: public asset SHA-256 comparison
  - Passed: 9 files; Missing: 0; Mismatches: 0.
- Command: `php spark routes`
  - Passed: canonical and legacy aliases are registered, including GET/POST form aliases.
- Runtime smoke: `GET http://127.0.0.1:8091/?beranda=1` — passed, HTTP 200; hero copy and `/assets/css/style.css` reference found.
- Auth/function-demo view smoke: GET `/auth/civitas`, `/auth/mitra`, `/auth/admin`, `/tools/tes_functions.php` — all HTTP 200 with expected form/demo markers. Legacy PHP auth and function-demo aliases also return HTTP 200.
- CSRF form smoke: blank Civitas registration POST with its session CSRF token — HTTP 200 and the expected required-field validation message. The AuthService validation path returns before any database insert for this invalid input.
- MySQL: `php spark db:table parking_locations` passed as a read-only table inspection/connectivity check. No row mutation was performed.
- MySQL mutations, migrations, schema changes, and data resets: none performed.

## Integration Notes

An earlier home-page smoke attempt exposed an unsupported `IncomingRequest::getSession()` call in a concurrent backend edit. Backend corrected it before final verification; the subsequent homepage/auth/legacy route checks passed. The member template uses the backend's `member/dashboard` view name. Authenticated dashboard mutations were not exercised against the live database; test those with an approved isolated fixture/database to avoid creating or changing real accounts/reservations.

## Run Entry

Use the CI4 public front controller: `http://127.0.0.1:8080/` with `php spark serve --host 127.0.0.1 --port 8080`; web server document roots should target `public/`.
