# t14 — PARKIRKU Feature-Parity Assessment (Re-run Sign-Off)

## Verdict

**PASS — SIGNED OFF FOR FEATURE PARITY (with documented non-blocking caveats).** Re-evaluated after isolated MySQL fixture provisioning (`t14.1`), authenticated PHPUnit and Playwright journey validation (`t14.2`), the POST-only CSRF-protected logout remediation, and fresh full-suite verification (`21/21` PHPUnit tests, `7/7` Playwright browser tests) against `parkirku_ci4_fixture_t14_1`.

All 11 P1 scenarios (S1–S11) and core functional requirements (REQ-001–REQ-014) have direct runtime or automated test evidence; zero confirmed regressions remain.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t4-pm.md` — S1–S11 scenarios, REQ-001–REQ-014, legacy URL inventory, and SC-001–SC-005.
- `.github/modernize/rearchitecture/artifacts/t9-architect.md` — architecture conformance review and non-blocking caveats.
- `.github/modernize/rearchitecture/artifacts/t11-architect.md` — startup, syntax lint, route, and read-only MySQL smoke checks.
- `.github/modernize/rearchitecture/artifacts/t12-security.md` — security audit (including the upstream GET-logout finding).
- `.github/modernize/rearchitecture/artifacts/t13-tester.md` — public/legacy route smoke, invalid auth, and Playwright baseline.
- `.github/modernize/rearchitecture/artifacts/t14.1-dba.md` — isolated MySQL fixture `parkirku_ci4_fixture_t14_1` and no-live-mutation rules.
- `.github/modernize/rearchitecture/artifacts/t14.2-tester.md` — authenticated journey evidence against the isolated fixture.
- Fresh re-verification runs against `parkirku_ci4_fixture_t14_1` after `authenticated-role-context.spec.js` alignment to POST-only logout.

## Acceptance Matrix (S1–S11)

| Scenario | Status | Evidence |
|---|---|---|
| S1 Visitor browses the service | Verified | `LegacyRouteFeatureTest`, `tests/e2e/parkirku.spec.js`, `t8-frontend.md`, `t11-architect.md`, and `t13-tester.md`. |
| S2 Civitas creates an account or signs in | Verified | `AuthenticationFeatureTest`, `AuthenticatedMemberJourneysFeatureTest`, `tests/e2e/authenticated-member-reservation.spec.js`, and `tests/e2e/authenticated-role-context.spec.js`. |
| S3 Mitra creates an account or signs in | Verified | `AuthenticationFeatureTest`, `AuthenticatedMemberJourneysFeatureTest`, `tests/e2e/authenticated-mitra-registration.spec.js`, and `tests/e2e/authenticated-role-context.spec.js`. |
| S4 User sees their dashboard and digital pass | Verified | Authenticated dashboard rendering, refresh persistence, and role-scoped redirects verified in `authenticated-member-reservation.spec.js`, `authenticated-mitra-registration.spec.js`, `authenticated-role-context.spec.js`, and `RoleContextFeatureTest`. |
| S5 User edits their profile | Verified (upload-path checked by inspection) | Civitas and Mitra profile updates (name, PIC) with reload persistence verified in `authenticated-member-reservation.spec.js` and `authenticated-mitra-registration.spec.js`. Image upload validation (`JPG`/`PNG`/`WEBP`, 3 MB) verified in `app/Controllers/MemberDashboard.php`; live binary file upload was not explicitly exercised in Playwright. |
| S6 User reserves, cancels, and reviews parking | Verified | `AuthenticatedMemberJourneysFeatureTest`, `ParkingServiceMathTest`, `authenticated-member-reservation.spec.js`, and `authenticated-mitra-registration.spec.js` verify reservation creation, slot decrement, cancellation, slot release, tariff/duration math, and history display. |
| S7 Faculty Admin validates and completes parking | Verified | `AuthenticatedFacultyOperationsFeatureTest` and `authenticated-faculty-operations.spec.js` verify location scoping, plate/type validation (`Mulai Parkir`), completion (`Selesaikan Parkir`), cross-faculty denial, and scoped reports. |
| S8 Manager oversees locations and Admin accounts | Verified | `AuthenticatedManagerJourneysFeatureTest` and `authenticated-manager-operations.spec.js` verify location creation, Faculty Admin provisioning, scoped assignment, and invalid/missing-CSRF rejection. |
| S9 Admins review and print reports | Verified (print CSS inspected) | Scoped Faculty Admin and Manager filtering (`location_id`, `status`) verified in `authenticated-faculty-operations.spec.js`, `authenticated-manager-operations.spec.js`, and `AuthenticatedFacultyOperationsFeatureTest`. `@media print` `.no-print` rules verified in `app/Views/reports/index.php`. |
| S10 Roles remain separate across tabs and logout | Verified | `RoleContextServiceTest`, `RoleContextFeatureTest`, and `authenticated-role-context.spec.js` verify 4 simultaneous authenticated role tabs, cross-tab reload isolation, safe no-op `GET /auth/logout`, and POST-only `Keluar` clearing only the target role (`mitra`). |
| S11 Existing state-changing flows stay protected | Verified | Global CI4 CSRF filter (`app/Config/Filters.php`), `RoleContextFeatureTest`, `authenticated-member-reservation.spec.js`, and `authenticated-manager-operations.spec.js` verify missing/invalid CSRF rejection with zero DB mutation. |

## Requirement Matrix (REQ-001–REQ-014)

- **REQ-001 Public entry:** Verified (`LegacyRouteFeatureTest`, `parkirku.spec.js`, `t11-architect.md`).
- **REQ-002 Civitas account:** Verified (`AuthenticationFeatureTest`, `AuthenticatedMemberJourneysFeatureTest`, `authenticated-member-reservation.spec.js`).
- **REQ-003 Mitra account:** Verified (`AuthenticationFeatureTest`, `AuthenticatedMemberJourneysFeatureTest`, `authenticated-mitra-registration.spec.js`).
- **REQ-004 Role-specific access:** Verified (`RoleContextFeatureTest`, `authenticated-role-context.spec.js`).
- **REQ-005 Member dashboard and pass:** Verified (`authenticated-member-reservation.spec.js`, `authenticated-mitra-registration.spec.js`, `app/Views/member/dashboard.php`).
- **REQ-006 Profile editing:** Verified for text/contact edits (`authenticated-member-reservation.spec.js`, `authenticated-mitra-registration.spec.js`); image upload rules inspected in `MemberDashboard.php`.
- **REQ-007 Reservations and capacity:** Verified (`AuthenticatedMemberJourneysFeatureTest`, `authenticated-member-reservation.spec.js`, `authenticated-mitra-registration.spec.js`).
- **REQ-008 Member history:** Verified (`AuthenticatedMemberJourneysFeatureTest`, `authenticated-member-reservation.spec.js`, `authenticated-faculty-operations.spec.js`).
- **REQ-009 Faculty operations and scope:** Verified (`AuthenticatedFacultyOperationsFeatureTest`, `authenticated-faculty-operations.spec.js`).
- **REQ-010 Manager operations:** Verified (`AuthenticatedManagerJourneysFeatureTest`, `authenticated-manager-operations.spec.js`).
- **REQ-011 Reports:** Verified (`authenticated-faculty-operations.spec.js`, `authenticated-manager-operations.spec.js`, `app/Views/reports/index.php`).
- **REQ-012 Sessions and request protection:** Verified (`RoleContextServiceTest`, `RoleContextFeatureTest`, `authenticated-role-context.spec.js`, `authenticated-member-reservation.spec.js`, `authenticated-manager-operations.spec.js`).
- **REQ-013 Migration/data parity:** Verified (`parkirku_up` row counts preserved at baseline `users_civitas=2, users_mitra=0, users_admin=3, parking_locations=6, parking_reservations=4, parkir_log=0`; `parkirku_ci4_fixture_t14_1` at baseline `1, 1, 3, 2, 0, 0`; no migrations/seeds executed).
- **REQ-014 Legacy URLs:** Verified (`php spark routes`, `LegacyRouteFeatureTest`, `RoleContextFeatureTest`, `parkirku.spec.js`). Note non-blocking caveat: `actions/parking_operations.php` accepts `GET` at route level before `ParkingOperations::operate()` returns HTTP 403.

## Remediation & Validation Summary

- **GET Logout Remediation Confirmed:** The upstream `t12` LOW finding (`GET` logout) was remediated prior to this sign-off (`Auth::logout` is `POST`-only with CSRF; `Auth::legacyLogout` redirects safely on `GET` without clearing contexts; `dashboard/faculty_admin.php`, `dashboard/manager.php`, `home/index.php`, and `member/dashboard.php` submit `POST` logout forms). `tests/e2e/authenticated-role-context.spec.js` was updated to verify both the safe `GET /auth/logout` redirect and the POST `Keluar` button logout.
- **PHPUnit (isolated fixture `parkirku_ci4_fixture_t14_1`):** `21 passed, 176 assertions, 0 failed, 0 skipped`.
- **Playwright E2E (isolated fixture `parkirku_ci4_fixture_t14_1`):** `7 passed, 0 failed, 0 skipped` (23.1s).
- **Non-blocking Caveats Recorded (deferred, not blocking parity sign-off):**
  1. Profile binary image upload and printed report visual appearance were inspected in code/CSS rather than screenshot-diffed in Playwright.
  2. `actions/parking_operations.php` still registers `GET` in `app/Config/Routes.php` (controller denies `GET` with 403).
  3. `ParkingService` and `ManagerService` query `BaseConnection` directly rather than delegating all SQL to `app/Models/` (`t9-architect.md` warning).
