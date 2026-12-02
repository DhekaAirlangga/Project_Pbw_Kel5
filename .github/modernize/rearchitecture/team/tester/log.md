2026-12-02T20:38:36Z — architect [t1]: Downstream architecture contract: implement application behavior natively in CI4 under `app/` and `public/`; route legacy `.php` URLs to CI4 handlers rather than including legacy endpoints. Preserve MySQL schema/data and SQL timing/transaction behavior. Port role-keyed sessions with route-specific context activation, role-only logout, and DB-verified faculty-admin scope.
2026-12-02T21:23:57Z — backend [t7]: Authenticated MySQL mutation workflows remain unverified; no isolated test database was provided. Avoid writes to live records; validate mutations only with an isolated fixture if available and report the gap explicitly.

## [t13] Focused regression, startup, and runtime validation
- Added PHPUnit feature coverage for legacy/public routes, invalid auth, and separate role contexts.
- Expanded PHPUnit environment to use the existing `parkirku_up` MySQL database for read-only feature tests; no migrations or writes.
- Added and ran Playwright browser flows for public/legacy entry and invalid Civitas login.
- Findings: Docker unavailable, live MySQL available/read-only, Playwright Chromium available, startup and HTTP routes pass.
- Live authenticated MySQL mutations remain blocked because no isolated test database or rollback fixture was available.
- Learnings consumed: [teamlead/test-design-per-capability, devops/ci4-php-runtime, dba/mysql-migration-no-auto-run, security/get-logout-csrf, backend/ci4-role-context-and-mysql-workflows, pm/role-context-parity]
