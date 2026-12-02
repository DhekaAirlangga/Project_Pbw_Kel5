# CI4 Environment-Backed Configuration

Use the CI4 Config constructor to apply runtime environment values; PHP typed class-property initializers must remain constant expressions.

## What Happened

For Project_Pbw_Kel5 task t5, putting `env()` calls directly in `Config\App::$baseURL` and `Config\Database::$default` caused a PHP 8.2 fatal error during CLI boot. CI4 configuration properties are initialized before ordinary runtime code, so environment lookups belong in `__construct()` after `parent::__construct()`. Mapping the existing `DB_*` values there retained the legacy database settings without changing `.env` or schema/data.

## Takeaway

Keep typed config properties constant-safe, then merge environment-derived overrides in the config constructor. For database tests, retain a separate in-memory test group and do not route framework example tests to the live PARKIRKU database.

## History

- 2026-12-02 (Project_Pbw_Kel5/t5): initial
