# Isolated MySQL Fixture Environment Overrides

PARKIRKU's `.env` loading can override a process `DB_NAME`; verify the selected database and use the explicit safe overrides documented here.

## What Happened

For PARKIRKU task t14.1, setting only `DB_NAME=parkirku_ci4_fixture_t14_1` did not redirect the default PHP/Spark connection; a read-only check still selected `parkirku_up`. Running PHP with `-d variables_order=EGPCS` made the process value visible in `$_ENV`, and Spark then selected the isolated fixture. PHPUnit's dotted `database.tests.*` overrides selected the fixture through CI4's `tests` group without a project configuration edit.

## Takeaway

Before any integration test that can write, verify `SELECT DATABASE()` on the exact connection the app/test will use. For this PARKIRKU setup, use `database.tests.database=parkirku_ci4_fixture_t14_1` for PHPUnit. For a manually started default connection, set `DB_NAME` and run PHP with `-d variables_order=EGPCS`; do not assume setting `DB_NAME` alone is safe.

## History
- 2026-12-03 (PARKIRKU/t14.1): initial
