## [t1] Defined PARKIRKU CI4 migration blueprint
- Codebase/domain discoveries: current code is native PHP/PDO with inline request handling and HTML; `member_dashboard.php` serves both Civitas/Mitra wrappers; recent uncommitted changes add reservation lifecycle, faculty-admin assignment, DB-scoped authorization and role-context preservation.
- Non-obvious behavior: legacy `tools/session.php` maps four role contexts and restores each by route; logout clears one role. Reservation start/finish and location-capacity operations use MySQL clock, transactions and row locks.
- Wrong assumptions/corrections: there is no current Composer manifest or CI4 structure; CI4 must become the real runtime handler rather than include old endpoints. Current uncommitted source and profile images are outside this task's edit scope.
- Reusable pattern: keep legacy path aliases routed into native CI4 handlers, but preserve schema/SQL semantics and role-specific sessions; derive faculty-admin scope from an active DB account on each operation.
- Learnings consumed: [(none)]

## [t9] Reviewed CI4 implementation architecture
- Codebase/domain discoveries: CI4 owns the public PHP entry point and explicit routing; legacy PHP sources remain outside `public/` and CI4 handlers do not include them. Role-keyed contexts and DB-based admin validation are present.
- Wrong assumptions and corrections: the README is only partially modernized; later sections still describe native-PHP structure and imply a database migration is required, contradicting the no-migration safeguard.
- Reusable pattern: compare runtime entry and route bindings directly to the architecture contract; review direct DB dependencies in workflow services separately from whether the resulting SQL preserves MySQL semantics.
- Learnings consumed: [architect/ci4-role-context-preservation]

## [t11] Independently smoke-tested CI4 build and startup
- Codebase/domain discoveries: there is no declared PHP build script; a Composer lock/platform dry run plus syntax lint over 113 non-vendored project PHP files checks dependency and source readiness. CI4 4.7.6 binds on `127.0.0.1:8080`; homepage/auth/legacy entry pages return 200 and unauthenticated dashboard/report paths redirect with 302.
- Wrong assumptions and corrections: CI4 homepage and login startup did not require a live database, but the explicit read-only table inspection confirmed the configured MySQL connection was available.
- Debugging dead-ends and what worked: PowerShell 5.1 did not support `Get-Date -AsUTC`; `[DateTime]::UtcNow` provided the needed UTC timestamp. The prior try to get UTC caused no project changes.
- Techniques/patterns worth reusing: use `composer install --dry-run --no-scripts` to validate lock/platform compatibility without altering installed packages; probe route status without following redirects so protected-route behavior remains observable.
- Learnings consumed: [architect/ci4-role-context-preservation]

## [t9] Re-reviewed CI4 architecture after README remediation
- Codebase/domain discoveries: README now explicitly requires a pre-existing schema, prohibits migration/reset commands, and labels historical SQL reference-only; focused assertions all pass. Existing non-blocking architecture findings remain: ParkingService/ManagerService own raw DB access and the legacy parking alias still registers GET although the contract is POST-only.
- Wrong assumptions and corrections: the README findings are already committed and do not appear in the worktree diff; unrelated `board.md` and `project-profile.yaml` modifications were left untouched.
- Debugging dead-ends and what actually worked: an initial combined PowerShell assertion expression printed the full README and failed due to array-expression behavior; replacing it with ordered booleans and exact `.Contains()` checks produced a clear 5/5 result.
- Techniques/patterns worth reusing: verify documentation remediation with exact phrase assertions plus `git diff --check`; confirm unresolved route contracts directly against `php spark routes`.
- Learnings consumed: [architect/ci4-role-context-preservation]
