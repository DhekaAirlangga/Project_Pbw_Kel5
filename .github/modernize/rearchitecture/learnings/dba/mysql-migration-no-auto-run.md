# MySQL Migration No Auto-Run

PARKIRKU’s checked-in SQL scripts have distinct fresh-install and historical-upgrade semantics; never wire them into CI4 startup or rerun unconditionally.

## What Happened

For PARKIRKU task t2, the current `database/schema.sql` and ordered SQL files under `database/migrations/` were compared with live MySQL metadata using read-only `SHOW TABLES`, `SHOW COLUMNS`, and FK metadata queries. The live schema has the same six tables, while old migrations use unconditional `ALTER TABLE` statements and the newest migration also remaps existing admin roles and assigns old Petugas rows to a default location. Some historical column nullability differs from the current snapshot.

## Takeaway

When migrating the application framework without a database migration mandate, keep existing MySQL tables/data authoritative and do not call schema SQL, framework migrators, seeders, or auto-sync at startup. Treat the live database version as unknown until inspected read-only; scripts that look additive can still fail on rerun or modify existing role data.

## History
- 2026-12-03 (PARKIRKU/t2): initial
