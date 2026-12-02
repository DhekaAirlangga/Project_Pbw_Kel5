# t5 — CI4 Project Structure, Dependencies, and Setup

## Summary

Added a standard CodeIgniter 4.7.6 foundation using PHP 8.2, Composer 2.11.3, and a committed Composer lockfile. The project now boots through `public/index.php`; run locally with `php spark serve --host 127.0.0.1 --port 8080` and open `http://127.0.0.1:8080/`.

The root route currently renders the CI4 starter page as a scaffold smoke target. Migrated PARKIRKU routes, controllers, flows, and original asset relocation remain for the dependent backend/frontend tasks; this scaffold does not claim feature parity. Existing root `.env`, legacy PHP endpoints, original assets/images, SQL files, and unrelated worktree changes were preserved.

## Deliverables

- `composer.json` / `composer.lock` — PHP `^8.2`, CodeIgniter `^4.7.6` locked to v4.7.6, required PHP extensions, and a PHPUnit test command.
- `app/` — standard CI4 config, controller/model/view directories, and application service directory.
- `public/index.php` / `public/.htaccess` — CI4 front controller and rewrite entry; `public/assets/` is ready for the frontend asset migration.
- `spark`, `writable/`, `phpunit.dist.xml`, `preload.php`, `tests/` — CI4 CLI/runtime/test scaffolding.
- `app/Config/Database.php` — reads the existing `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` values; preserves MySQLi, `utf8mb4`, and `utf8mb4_unicode_ci`. The PHPUnit database group remains an isolated in-memory test config.
- `app/Config/App.php` — configurable `app.baseURL` and clean URLs.
- `app/Config/Filters.php` — enables CI4 CSRF globally for requests.
- `.env.example`, `.gitignore`, `README.md` — CI4 setup, document-root, runtime, dependency, and database-preservation instructions. `.env.example` retains legacy environment keys and adds CI4 settings.

No CI4 migration, schema import, seeder, reset, drop, truncate, or other database write was run. A read-only `php spark db:table parking_locations` check confirmed the configured MySQL connection can access the existing application table.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t1-architect.md` and `architecture_index.md` — CI4 target paths, front-controller and routing expectations, CSRF/session invariants, and compatibility boundary.
- `.github/modernize/rearchitecture/artifacts/t2-dba.md` — existing MySQL connection settings, charset/collation, schema/data preservation safeguards.
- `.github/modernize/rearchitecture/artifacts/t3-devops.md` — active PHP 8.2.12 and CI4 v4.7.6 readiness evidence.
- `.github/modernize/rearchitecture/artifacts/t3.1-devops.md` — approved Composer 2.11.3 and clean toolchain advisory status.
- `.github/modernize/rearchitecture/artifacts/t6-teamlead.md` — focused validation and no-data-mutation requirements.

## Evidence Mapping

- `t1-architect.md#Target Structure` and `architecture_index.md#Session, Authorization, and CSRF Invariants` → `app/`, `public/`, explicit Routes config, and enabled CI4 CSRF filter.
- `t2-dba.md#Database Configuration` and `t2-dba.md#No-Data-Change Safeguards` → env-backed MySQL config, UTF-8 settings, read-only table probe, and no schema/data mutation.
- `t3-devops.md#Post-Remediation Revalidation` → exact CI4 v4.7.6 runtime scaffold and installed Composer dependencies.
- `t3.1-devops.md#Result` → Composer 2.11.3 project dependency audit passes without advisories.
- `t6-teamlead.md#Testing Strategy` → CI4 CLI, focused PHPUnit suite, route/filter inspection, and runtime HTTP probe.

## Test Results

- `composer validate --strict --no-interaction`: passed.
- `composer audit --no-interaction`: passed; no dependency advisories.
- `php spark`: passed; CI4 v4.7.6 commands loaded.
- `php spark config:check App`, `Database`, and `Filters`: passed.
- `php spark routes` and `php spark filter:check GET /`: passed; `/` is routed to CI4 and the CSRF filter is active.
- `composer test --no-interaction`: passed; 3 tests, 4 assertions, 0 failures. Two appstarter demonstration database tests under `tests/database` are excluded because `sqlite3` is not loaded in this PHP installation (PDO SQLite is present); no live/test MySQL database is substituted for SQLite.
- `php -l` across `app/`, `public/`, and `tests/`: passed; 64 PHP files, 0 syntax failures.
- `php spark db:table parking_locations`: passed as a read-only configured-MySQL connectivity check; no database writes or migrations were executed.
- `php spark serve --host 127.0.0.1 --port 8080` + HTTP GET `/`: passed; HTTP 200.
- Endpoint contract script discovery: none of `api-test.sh`, `api-check.sh`, `smoke.sh`, `health-check.sh`, or `test-api.sh` exists in the project root.

## Issues and Handoff

- PHP extension `sqlite3` is not enabled. The generated, demo-only SQLite database tests are excluded from the project test suite; re-enable `sqlite3` or replace those examples with focused project tests if needed. No application database was modified.
- MySQL was reachable for a read-only table check. Runtime behavior of migrated business flows is not in this scaffold scope and must be validated after t7/t8 wire the CI4 application.
- Point Apache's document root at `public/`; do not serve the repository root or execute legacy endpoints directly. The old PHP files and original assets remain untouched for their migration owners.
