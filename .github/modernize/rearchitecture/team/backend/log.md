## [t7] Migrated PARKIRKU backend flows to CI4
- Codebase/domain discoveries: CI4 routes can preserve the legacy `.php` URLs while handling them in native controllers; public auth pages are `/auth/civitas`, `/auth/mitra`, and `/auth/admin`. Role-specific context aliases must be synchronized separately from the active role.
- Wrong assumptions and corrections: Initial smoke probing guessed `/auth/login/civitas`; `php spark routes` exposed the registered canonical paths, and the final probes used the actual route table.
- Debugging dead-ends and what worked: `IncomingRequest::getSession()` is unavailable in this CI4 version; use `service('session')`. Controller view paths must match the existing `app/Views` tree exactly.
- Techniques/patterns worth reusing: Keep MySQL as the source of truth for scope and timestamps; preserve `FOR UPDATE` and DB-clock behavior. Use a CI4 role-context service for tab-separated roles and route aliases for legacy links.
- Learnings consumed: [architect/ci4-role-context-preservation, dba/mysql-migration-no-auto-run, pm/role-context-parity]
