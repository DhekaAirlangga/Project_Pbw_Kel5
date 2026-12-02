# t3 — PHP and CodeIgniter 4 Toolchain Preparation

## Post-Remediation Revalidation

**Current status: READY.** This section is authoritative for the active environment and supersedes the historical Composer 2.8.12 status below. On 2026-12-02, the active PHP CLI resolved to `C:\xampp\php\php.exe` at PHP 8.2.12 and Composer resolved to `C:\composer\composer.bat` at Composer 2.11.3. The active `php.ini` is `C:\xampp\php\php.ini`; `intl`, `mbstring`, `mysqli`, and `pdo_mysql` are enabled. `composer diagnose --no-interaction` exited 0 and reported the Composer version and bundled dependency vulnerability check as `OK`.

A disposable CodeIgniter 4 appstarter v4.7.6 installed successfully under the system temp directory. Composer resolved framework v4.7.6, whose requirements include PHP `^8.2`, `ext-intl`, and `ext-mbstring`; the install reported no security vulnerability advisories. `php spark` listed CI4 commands successfully, and the starter returned HTTP 200 from its front controller. The temporary app and server process were removed afterward.

The PARKIRKU repository still has no root `composer.json`, `composer.lock`, `spark`, `app/Config/App.php`, or `public/index.php` at this check. Therefore this verifies toolchain readiness and a clean disposable CI4 starter, **not** the application's eventual dependency graph or migrated app. MySQL was not contacted and no database/schema/data changes were made. Composer diagnose noted that neither `unzip` nor 7-Zip is installed, but archive extraction succeeded using the available PHP zip extension.

## Initial Target Environment Preparation (Historical Snapshot Before Composer Update)

- **Status:** READY
- **Preparation actions taken:** Confirmed the active PHP and Composer installations. Enabled the already-installed `intl` extension in `C:\xampp\php\php.ini`; a byte-preserving backup is at `C:\xampp\php\php.ini.pre-ci4-toolchain`. Verified a disposable CodeIgniter starter install, CLI, and HTTP response, then removed the temporary project.
- **Requested target versions:** PHP 8.2.12; Composer 2.8.12; CodeIgniter 4.
- **Installed/verified versions:** PHP 8.2.12; Composer 2.8.12; CodeIgniter framework and appstarter v4.7.6 resolved from Packagist. The project itself has not yet been scaffolded and has no Composer manifest.
- **Active defaults:** `php` resolves to `C:\xampp\php\php.exe`; `composer` resolves to `C:\composer\composer.bat`. PHP configuration loads from `C:\xampp\php\php.ini`.
- **Command-resolution evidence:** `php --version` reported PHP 8.2.12; `composer --version --no-interaction` reported Composer 2.8.12 and PHP binary `C:\xampp\php\php.exe`. `php -m` listed `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `curl`, `dom`, `json`, and `xml`.
- **Planned build/test commands:** From the project root, `composer install`, `php spark`, and `php spark serve --host 127.0.0.1 --port 8080` resolve through the active PATH. After the CI4 scaffold exists, use its normal Composer scripts and `php spark`; no alternate PHP executable or environment activation is required.
- **Exact activation:** None needed in a new shell: PHP and Composer are already on PATH. The required extension is enabled persistently in `C:\xampp\php\php.ini` as `extension=intl`; verify with `php -m`. Do not replace PHP or Composer with another version without an approved target change.
- **Missing tools:** None for the CI4 runtime smoke check. `pdo_mysql` and `mysqli` are enabled.
- **Blockers/risks:** `composer diagnose --no-interaction` exited 1 because its security check found 11 advisories across `composer/composer`, `symfony/filesystem`, and `symfony/process`; it also reports Composer 2.11.3 as current stable. The requested Composer 2.8.12 was intentionally retained. The appstarter install's dependency audit reported no vulnerable packages. See the coordinator notification. This task did not connect to or alter application data.
- **MySQL availability:** A MySQL 8.4.3 `mysqld.exe` listener was present on port 3306. Database credentials, schema connectivity, and app-level queries were not tested here.
- **Downstream implications:** Runtime and CI4 starter prerequisites are ready. CI4 v4.7.6 requires PHP `^8.2`, `intl`, and `mbstring`; all are now satisfied. Use the existing MySQL schema without reset/drop operations. The Composer advisory risk remains until an authorized version change is made.

## Initial Validation Evidence (Historical: Composer 2.8.12)

The disposable starter resolved `codeigniter4/appstarter` v4.7.6 and `codeigniter4/framework` v4.7.6 using Composer 2.8.12. `php spark` listed the CI4 commands successfully; `php spark serve` returned HTTP 200 for `/`. The temporary directory was removed. No files outside the task artifact/log/learning were changed in the repository; the pre-existing uncommitted changes remain.

## Initial Test Results (Historical: Composer 2.8.12)

- **Commands/checks executed:** `php --version`; `composer --version --no-interaction`; `composer show codeigniter4/framework --all --no-interaction`; `composer create-project codeigniter4/appstarter <temp> --no-interaction --no-dev`; `php spark`; `php spark serve --host 127.0.0.1 --port 8095` + `Invoke-WebRequest http://127.0.0.1:8095/`; `composer diagnose --no-interaction`.
- **Passed:** 6 checks (requested runtime versions; CI4 framework metadata; starter install; CI4 CLI; HTTP startup/200 response; required PHP extensions).
- **Failed:** 1 diagnostic command (`composer diagnose`, exit 1) due to advisories across `composer/composer`, `symfony/filesystem`, and `symfony/process`; this is a reported risk, not a PHP/CI4 startup failure.
- **Skipped:** 0.
- **Failure details:** `composer diagnose` identified 11 advisories affecting 3 packages in the Composer installation; the detailed advisories were printed by the command. The appstarter dependency audit found no advisories. The mandated Composer version was not changed.
- **Database:** MySQL listener detected, but app-specific DB connection/query validation was not part of this toolchain task.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t3.1-devops.md` — Composer 2.11.3 remediation evidence and the expected clean Composer diagnostic.

## Evidence Mapping

- `t3.1-devops.md#Result` → active Composer 2.11.3 and clean `composer diagnose --no-interaction` are independently reconfirmed in `Post-Remediation Revalidation`.

## Test Results

- `php --version`, `php --ini`, `php -m`: passed; PHP 8.2.12, active config `C:\xampp\php\php.ini`, `intl`/`mbstring`/MySQL extensions enabled.
- `composer --version --no-interaction`: passed; Composer 2.11.3 using `C:\xampp\php\php.exe`.
- `composer diagnose --no-interaction`: passed; exit code 0; Composer and bundled dependency vulnerability checks `OK`.
- `composer create-project codeigniter4/appstarter <temp> 4.7.6 --no-interaction --no-dev` and `composer show codeigniter4/framework`: passed; CI4 framework v4.7.6 installed and package requirements satisfied.
- `php spark`: passed; CI4 v4.7.6 CLI loaded and listed commands.
- `php -S 127.0.0.1:<ephemeral-port> -t public` + HTTP GET `/`: passed; HTTP 200, response body length 17,243 bytes.
- Temporary install cleanup: passed; temp app removed and temporary PHP server stopped.
- Passed: 7 validation groups. Failed: 0. Skipped: project dependency install/audit and project app startup, because the CI4 scaffold/manifest does not yet exist in the repository; MySQL connectivity was not in scope.
