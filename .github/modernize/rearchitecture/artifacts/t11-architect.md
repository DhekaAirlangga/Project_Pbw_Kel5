# t11 — Independent CI4 Build and Startup Smoke Test

## Summary

The CodeIgniter 4 application boots on PHP 8.2.12 and serves the canonical and legacy pages at `http://127.0.0.1:8080/`. All 13 HTTP checks returned the expected status. Composer metadata/dependency checks, the project's PHPUnit suite, and PHP syntax validation across all 113 non-vendored project PHP files passed.

This PHP/Composer project has no declared `build` script or generated application bundle. The full-source syntax lint is the build-equivalent check; Composer's lock/platform dry run confirms the complete dependency graph without changing installed packages.

## Build Verification

- PHP: 8.2.12; Composer: 2.11.3.
- `composer validate --strict` — exit 0.
- `composer install --dry-run --no-interaction --no-scripts` — exit 0; lockfile is installable on this platform; nothing to install/update/remove.
- PHP syntax lint across `app`, `public`, tests, legacy PHP and other project source (excluding `vendor`, `writable`, `build`, and `builds`) — 113 files, 0 syntax failures, exit 0.
- `composer test --no-interaction` — exit 0; 7 passed, 0 failed, 0 skipped; 21 assertions.
- `php spark routes` — exit 0; CI4 canonical and legacy routes registered, including expected POST aliases.

## Startup and HTTP Verification

- Start command: `php spark serve --host 127.0.0.1 --port 8080`
- Startup log confirmed CI4 4.7.6 and PHP's development server bound to `127.0.0.1:8080`; approximate process startup was 1 second from the CI4 server-start line to the PHP server-start line.
- Readiness: `GET /` returned HTTP 200.
- Base URL: `http://127.0.0.1:8080/`
- Expected HTTP results:

| Route | Status |
|---|---:|
| `/` | 200 |
| `/auth/civitas`, `/auth/mitra`, `/auth/admin` | 200 |
| `/auth/login_civitas.php`, `/auth/login_mitra.php`, `/auth/login_admin.php` | 200 |
| `/tools/tes_functions.php` | 200 |
| `/dashboard/dashboard_civitas.php`, `/dashboard/dashboard_mitra.php`, `/dashboard/dashboard_admin.php`, `/dashboard/dashboard_manager.php`, `/dashboard/laporan.php` | 302 (unauthenticated redirect) |

- HTTP probes: 13 passed, 0 failed; individual responses completed in approximately 0.095–0.133 seconds.
- MySQL: `php spark db:table parking_locations` connected to `parkirku_up` and returned the existing table read-only. No schema or data changes were attempted.
- Validation server stopped after probes.

## Smoke Test Verdict
- install_command: `n/a for non-JS/TS`
- install_returncode: n/a
- build_command: `$files=Get-ChildItem -Path . -Recurse -File -Filter '*.php' | Where-Object { $_.FullName -notmatch '\\(vendor|writable|build|builds)\\' }; $lintFail=0; foreach($f in $files){ php -l $f.FullName *> $null; if($LASTEXITCODE -ne 0){ Write-Output "LINT_FAIL $($f.FullName)"; $lintFail++ } }; Write-Output "php_files=$($files.Count) lint_failures=$lintFail"; if($lintFail -gt 0){exit 1}`
- returncode: 0
- covers_all_modules: yes
- startup_http_status: 200
- test_script_present: n/a
- test_returncode: 0

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t7-backend.md` — implementation scope and prior route/startup evidence to independently recheck.
- `.github/modernize/rearchitecture/artifacts/t7-backend-implementation.md` — PHP/CI4 test commands, route behavior and previous runtime evidence.
- `.github/modernize/rearchitecture/artifacts/t8-frontend.md` — public view paths, static asset integration and expected login/legacy-route behavior.
- `.github/modernize/rearchitecture/artifacts/t10-backend.md` — current PHP/Composer versions and dependency audit context.
- `.github/modernize/rearchitecture/artifacts/t6-teamlead.md` — validation policy, startup command and legacy URL matrix.
- `.github/modernize/rearchitecture/learnings/architect/ci4-role-context-preservation.md` — role route/context behavior was treated as existing architecture, not altered.

## Evidence Mapping

- `t7-backend.md#Implementation` and `t7-backend-implementation.md#Runtime Verification` → `php spark routes` and current canonical/legacy HTTP startup probes recorded above.
- `t8-frontend.md#Test Results` → current public auth/login/function-demo pages were re-probed; expected 200 responses recorded above.
- `t10-backend.md#Scan Details` and `#Test Results` → active PHP/Composer versions independently confirmed; Composer validation and dependency lock dry run passed.
- `t6-teamlead.md#Legacy URL Matrix` → public/login/demo paths returned expected 200s and unauthenticated dashboard/report aliases returned expected 302s.

## Test Results

- Command: `composer validate --strict`
  - Passed: 1 validation; Failed: 0.
- Command: `composer install --dry-run --no-interaction --no-scripts`
  - Passed: lock/platform check; Failed: 0; Skipped: 0.
- Command: `composer test --no-interaction`
  - Passed: 7; Failed: 0; Skipped: 0; Assertions: 21.
- Command: PHP syntax lint across project PHP outside generated/dependency directories
  - Passed: 113 files; Failed: 0.
- Command: `php spark db:table parking_locations`
  - Passed: read-only MySQL connectivity/table inspection; Failed: 0.
- HTTP route probes: 13 expected statuses; Failed: 0.

## Findings and Limitations

- No application source or user assets were changed by this task.
- No conventional application build command is declared for this PHP project; syntax lint is the full-source parse/compile check, and Composer dry-run validates dependencies without modifying them.
- Live authenticated mutation workflows are outside this smoke check; no database DDL/DML, migration, reset, seed, or user-data changes were performed.
