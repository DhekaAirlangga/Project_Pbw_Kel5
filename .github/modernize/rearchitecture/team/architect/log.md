## [t1] Defined PARKIRKU CI4 migration blueprint
- Codebase/domain discoveries: current code is native PHP/PDO with inline request handling and HTML; `member_dashboard.php` serves both Civitas/Mitra wrappers; recent uncommitted changes add reservation lifecycle, faculty-admin assignment, DB-scoped authorization and role-context preservation.
- Non-obvious behavior: legacy `tools/session.php` maps four role contexts and restores each by route; logout clears one role. Reservation start/finish and location-capacity operations use MySQL clock, transactions and row locks.
- Wrong assumptions/corrections: there is no current Composer manifest or CI4 structure; CI4 must become the real runtime handler rather than include old endpoints. Current uncommitted source and profile images are outside this task's edit scope.
- Reusable pattern: keep legacy path aliases routed into native CI4 handlers, but preserve schema/SQL semantics and role-specific sessions; derive faculty-admin scope from an active DB account on each operation.
- Learnings consumed: [(none)]
