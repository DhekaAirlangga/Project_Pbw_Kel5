## [t4] Inventory PARKIRKU parity flows
- Codebase/domain discoveries: Member dashboards share one template but are role-specific; role contexts are separately stored and activated, so tab-isolation and role-only logout are observable product requirements. Reservation/parking status is also visible in both member and operator views.
- Wrong assumptions and corrections: `README.md` mentions `laporan.php` generically, but the actual linked report path is `dashboard/laporan.php`; no root-level `laporan.php` was found.
- Debugging dead-ends and what actually worked: No runtime/database validation was needed for this read-only inventory; matching homepage links, form actions, README scenarios, and handler behavior identified the compatibility surface.
- Techniques/patterns worth reusing for future tasks: Trace each form/action through its success, validation, and unauthorized branches; check role-scoped views and the logout query parameter separately from simple page navigation.
- Learnings consumed: []

## [t14] Assessed PARKIRKU parity evidence
- Codebase/domain discoveries: t13 provides public-route, invalid-auth, and service-level role-context evidence, but no isolated DB fixture for successful authenticated writes; account/profile/reservation/admin/report parity cannot be signed off based on route presence or implementation claims.
- Wrong assumptions and corrections: a protected-route redirect or passing role-context unit test does not prove authenticated dashboard content or actual multi-tab browser behavior.
- Debugging dead-ends and what actually worked: existing tester/architect/frontend artifacts supplied enough direct evidence to classify all scenarios without running unsafe writes against the existing database.
- Techniques/patterns worth reusing for future tasks: classify each requirement as verified, partial, or unverified; distinguish evidence gaps from confirmed failures; preserve explicit runtime blockers in the sign-off report.
- Learnings consumed: [pm/role-context-parity]

## [t14] Re-run PARKIRKU feature parity sign-off
- Re-evaluated S1–S11 and REQ-001–REQ-014 using `t14.1`, `t14.2`, POST-logout remediation, and fresh full-suite verification (`21/21` PHPUnit, `7/7` Playwright against `parkirku_ci4_fixture_t14_1`).
- Updated `tests/e2e/authenticated-role-context.spec.js` to verify both safe `GET /auth/logout` no-op redirect and POST `Keluar` role-only logout after the upstream `t12` remediation.
- Signed off `t14-pm.md` as `PASS` with non-blocking caveats recorded transparently.
