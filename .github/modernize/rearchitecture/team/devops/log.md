## [t3] Prepared PHP and CodeIgniter 4 toolchain
- Codebase/domain discoveries: PHP 8.2.12 and Composer 2.8.12 already resolve from PATH. CI4 framework v4.7.6 requires `intl` and `mbstring`; `intl` DLL was present but commented out in XAMPP's `php.ini`.
- Wrong assumptions and corrections: Initial PHP extension probes used malformed inline PHP quoting; replaced them with `php -m` checks. Composer itself works, but its diagnostic exits nonzero for advisories in its own bundled packages.
- Debugging dead-ends and what actually worked: Starting the CI4 dev server through `spark serve` spawns a child PHP built-in server. Stopping only the launcher left the child holding the temporary `public` directory; identified and stopped the exact listener PID before cleanup.
- Techniques/patterns worth reusing: Use Packagist package metadata plus a disposable `create-project` install and HTTP 200 probe to verify CI4 readiness without touching a brownfield worktree. Confirm extension activation in a fresh PHP process.
- Learnings consumed: []

## [t3.1] Composer 2.8.12 advisories remain blocked by version pin
- Codebase/domain discoveries: Composer 2.8.12's own PHAR bundles `symfony/filesystem` 5.4.45 and `symfony/process` 5.4.47; `composer diagnose` reports 11 advisories across these plus Composer itself, including five HIGH. No project `composer.json` or lockfile exists yet.
- Wrong assumptions and corrections: Removing `p4` from PATH reduces one advisory's exposure only; the two other Perforce-related command injection advisories have broader conditions and remain. `--no-plugins`/`--no-scripts` do not patch the vulnerable Composer binary.
- Debugging dead-ends and what actually worked: `appmod-cve-assessment` accepts only maven, nuget, or npm; Composer requires its LLM fallback. The supported evidence source was the Composer diagnostic plus public upstream advisories and embedded PHAR metadata.
- Techniques/patterns worth reusing: When a toolchain itself is in the vulnerable range but its exact version is pinned, do not manually edit/repack its signed binary or claim compensating controls as a patch; document the fixed upstream versions, keep the pin intact, and escalate the version conflict.
- Learnings consumed: [devops/ci4-php-runtime]

## [t3.1] Revalidated Composer advisory remediation on 2.11.3
- Codebase/domain discoveries: Composer 2.11.3 is now the active executable and `composer diagnose --no-interaction` exits 0 with its Composer version and bundled-dependency vulnerability checks reporting `OK`. The project still has no root Composer manifest/lockfile, so this is not a CI4 dependency audit.
- Wrong assumptions and corrections: The prior 2.8.12 finding is historical after the user-approved self-update; it must not be reported as the current Composer status or resolved by downgrading.
- Debugging dead-ends and what actually worked: `composer show --self --format=json` is not usable in the manifest-less project root; the global `composer diagnose` check directly verifies the active Composer release and dependencies.
- Techniques/patterns worth reusing: Re-run the active tool's security diagnostic after an explicitly approved toolchain update, then distinguish toolchain health from a not-yet-created project dependency graph.
- Learnings consumed: [devops/composer-pinned-advisories]

## [t3] Re-verified PHP, Composer, and CI4 after remediation
- Codebase/domain discoveries: PHP 8.2.12 and Composer 2.11.3 are active; `intl`, `mbstring`, `mysqli`, and `pdo_mysql` load from the active PHP configuration. A disposable CI4 v4.7.6 appstarter installed, exposed the Spark CLI, and returned HTTP 200 without creating or changing repository files.
- Wrong assumptions and corrections: The repo still has no CI4 manifest/scaffold, so disposable starter verification is evidence of toolchain readiness only—not a project build, project dependency audit, or migrated app startup.
- Debugging dead-ends and what actually worked: `unzip` and 7-Zip are absent, but Composer successfully extracted the archive through the enabled PHP zip extension.
- Techniques/patterns worth reusing: Verify the exact Composer command resolution and `diagnose` after toolchain remediation; smoke-test a pinned disposable CI4 starter with `php spark` plus an ephemeral HTTP server, then remove the temp directory.
- Learnings consumed: [devops/ci4-php-runtime, devops/composer-pinned-advisories]

## [t5] Created CI4 project scaffold and setup instructions
- Codebase/domain discoveries: The existing root `.env` uses `DB_*`; CI4's MySQL config can map these directly while preserving the database name, utf8mb4 charset, and unicode collation. The project had no app/public tree, so scaffold files were added only at missing paths; legacy PHP and user assets were left in place.
- Wrong assumptions and corrections: CI4 config fields are typed class properties and cannot call `env()` in their initializers; values must be applied in the config constructor after `parent::__construct()`. The standard appstarter database tests also require `sqlite3`, which is not enabled even though `pdo_sqlite` is.
- Debugging dead-ends and what actually worked: The first PHPUnit run failed in two starter-only SQLite tests and emitted a coverage warning without a coverage driver. Excluding only the starter database examples and removing unused coverage output made the remaining focused tests pass without connecting tests to live MySQL.
- Techniques/patterns worth reusing: Pin the framework through `composer.lock` while using a semver-compatible manifest constraint; use the CI4 public document root; keep database tests isolated and never point them at production data to satisfy scaffold tests.
- Learnings consumed: [devops/ci4-php-runtime, devops/composer-pinned-advisories]

## [t9.1] Corrected README database migration guidance
- Codebase/domain discoveries: The README contained conflicting setup and feature language; the historical SQL changes schema and also updates existing admin role data, so it must not be presented as a routine setup step.
- Wrong assumptions and corrections: Labeling the SQL as historical alone did not resolve the contradictory claim that reservations require the latest migration; explicitly state that required schema must already exist and that setup never applies schema changes.
- Debugging dead-ends and what actually worked: Five focused text assertions verified the setup prohibition, reference-only label, existing-schema assumption, and removal of the old migration-required statement; project tests also passed.
- Techniques/patterns worth reusing: For brownfield setup documentation, distinguish schema prerequisites from schema provisioning; require explicit separately approved procedures for schema mismatch, and never disguise an in-place data update as a harmless install step.
- Learnings consumed: [devops/ci4-env-backed-config]
