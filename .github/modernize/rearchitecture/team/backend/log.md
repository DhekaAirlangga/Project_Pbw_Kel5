## [t7] Migrated PARKIRKU backend flows to CI4
- Codebase/domain discoveries: CI4 routes can preserve the legacy `.php` URLs while handling them in native controllers; public auth pages are `/auth/civitas`, `/auth/mitra`, and `/auth/admin`. Role-specific context aliases must be synchronized separately from the active role.
- Wrong assumptions and corrections: Initial smoke probing guessed `/auth/login/civitas`; `php spark routes` exposed the registered canonical paths, and the final probes used the actual route table.
- Debugging dead-ends and what worked: `IncomingRequest::getSession()` is unavailable in this CI4 version; use `service('session')`. Controller view paths must match the existing `app/Views` tree exactly.
- Techniques/patterns worth reusing: Keep MySQL as the source of truth for scope and timestamps; preserve `FOR UPDATE` and DB-clock behavior. Use a CI4 role-context service for tab-separated roles and route aliases for legacy links.
- Learnings consumed: [architect/ci4-role-context-preservation, dba/mysql-migration-no-auto-run, pm/role-context-parity]

## [t10] Scanned Composer dependency CVEs
- Codebase/domain discoveries: The root lockfile contains 33 packages; Composer's audit command reported no advisories. The assessment tool's accepted ecosystems exclude Composer, so the built-in Composer advisory audit is a useful current cross-check.
- Wrong assumptions and corrections: Existing CVE artifacts referred to Composer 2.8.12 executable internals; the current user-approved toolchain is Composer 2.11.3, and those historical findings do not apply to the root lockfile package scan.
- Debugging dead-ends and what actually worked: `python` is unavailable in PATH; PowerShell's `ConvertFrom-Json` was sufficient for lockfile inventory. Composer audit and PHPUnit both ran successfully.
- Techniques/patterns worth reusing: Keep Composer executable/toolchain findings separate from application package findings; preserve the old numbered report and write a sequential report for a new scan scope.
- Learnings consumed: [backend/ci4-role-context-and-mysql-workflows]
