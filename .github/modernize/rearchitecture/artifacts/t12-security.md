# t12 — Security Audit: Authentication, Roles, CSRF, Dependencies

## Summary

Reviewed the CI4 authentication and authorization boundaries, role-context isolation, faculty-admin scoping, CSRF controls, legacy routes, and locked Composer dependencies. The review found one LOW-severity issue: logout performs a session-changing action over GET and is therefore vulnerable to cross-site logout. No application source, configuration, or dependency files were changed.

## Findings

### LOW — Logout changes session state over GET

- **Evidence:** `app/Config/Routes.php:9,25` registers canonical and legacy logout routes as GET; `app/Controllers/Auth.php:39-52` removes role context; logout links use GET in `app/Views/dashboard/faculty_admin.php:3` and `app/Views/dashboard/manager.php:7`.
- **Risk:** A third-party site can cause a logged-in user’s active role context to be cleared by navigating or embedding the logout URL. This is cross-site logout rather than account takeover or privilege escalation.
- **CSRF context:** The global CI4 CSRF filter at `app/Config/Filters.php:65-68` protects unsafe methods; it does not require a token for GET.
- **Suggested remediation:** Make logout POST-only, include `csrf_field()` in logout forms, and decide explicitly how GET legacy logout links should redirect or be denied without changing session state.
- **Owning roles:** backend (route/handler) and frontend (logout forms).

## Verified Security Controls

- Member dashboard handlers require the matching Civitas or Mitra context (`app/Controllers/MemberDashboard.php:14-36`).
- `RoleContextService` stores Manager, Faculty Admin, Civitas, and Mitra contexts separately (`app/Services/RoleContextService.php:16,25-80`); authentication and role-specific dashboard handlers activate the corresponding role context.
- Faculty Admin operations reload the administrator from the database, and parking/report operations scope records to the assigned location (`app/Controllers/FacultyAdmin.php:12-29`, `app/Controllers/ParkingOperations.php:13-47`, `app/Controllers/Reports.php:29-35`).
- CI4 global CSRF filtering is enabled. State-changing forms include CI4 CSRF tokens; Manager/Parking operations also validate their role-specific session tokens.
- Improved auto-routing is disabled (`app/Config/Routing.php:78-79`). Registered routes are explicit; protected dashboards/reports redirect to their role-specific sign-in, and guarded parking operations deny unauthenticated access.
- Legacy `.php` aliases dispatch through CI4 route handlers. Informational entry/exit aliases redirect rather than executing legacy PHP endpoints.

## Dependency Posture

- Project lockfile: 33 Composer packages. `composer.json` requires `codeigniter4/framework ^4.7.6`; the lockfile resolves CI4 4.7.6 and PHPUnit 10.5.67.
- Runtime versions verified in the Composer test output: PHP 8.2.12; Composer version 2.11.3 was reported by the dependency audit context.
- `composer audit --locked --format=json` reported no advisories, abandoned packages, filter findings, or cooldown findings.
- The prior Composer 2.8.12 executable advisories recorded in the historical portion of `cve-fix-summary.md` concern Composer’s embedded toolchain, not packages in the current `composer.lock`; the current project lock audit is clean.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t7-backend.md` and `t7-backend-implementation.md` — implementation scope, route/session behavior, and existing security validation evidence.
- `.github/modernize/rearchitecture/artifacts/t8-frontend.md` — form CSRF coverage, view actions, and logout-link integration context.
- `.github/modernize/rearchitecture/artifacts/t10-backend.md` — current Composer scan scope/result and distinction from historical executable findings.
- `.github/modernize/rearchitecture/artifacts/cve-fix-summary.md` and `final-cve-report.json` — current lockfile advisory evidence and preserved legacy Composer assessment history.

## Evidence Mapping

- `t7-backend.md#Implementation` / `#Runtime Verification` → review confirms role contexts, explicit routes, CSRF filtering, and protected-route behavior; GET logout is reported above.
- `t8-frontend.md#Test Results` → CSRF-bearing state-changing forms and UI logout actions were included in the review; logout action remains a GET link.
- `t10-backend.md#Scan Details` / `#Findings and Limitations` → `composer audit --locked` independently re-run with no current lockfile advisories; Composer executable history kept out of the package findings.

## Test Results

- Command: `composer audit --locked --format=json`
  - Passed: 1 audit; advisories: 0.
- Command: `composer test --no-interaction`
  - Passed: 7 tests; Failed: 0; Skipped: 0; Assertions: 21.
- No live MySQL write flows, migrations, seeds, resets, or destructive operations were run.

## Limitations

- The authenticated database-backed mutation workflows and multi-tab behavior were not dynamically exercised; existing focused tests and prior t7 runtime evidence were reviewed.
- Review did not perform a full penetration test or dynamic cross-site browser test.
