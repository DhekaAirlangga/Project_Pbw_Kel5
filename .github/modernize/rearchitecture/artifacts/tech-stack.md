# Existing Technology Stack

- Language/runtime: PHP, server-rendered HTML; repository profile identifies PHP only. README states PHP 7.4+; requested runtime environment is PHP 8.2.12.
- Framework: no application framework currently; CI4 is the requested target. No `composer.json` or Composer-managed dependencies were present at analysis time. Requested Composer environment: 2.8.12.
- Data access: PDO, MySQL, prepared statements; connection configured in `config/database.php` from `.env` variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
- Session: native PHP session; `tools/session.php` stores role-specific `auth_contexts` plus active role aliases; CSRF tokens in session are currently named for member, faculty-admin and manager forms.
- Frontend: HTML/CSS and browser JavaScript; no detected frontend package manager/build manifest. Existing CSS is in `assets/css/style.css` and `assets/css/member-dashboard.css`.
- Data store: MySQL/MariaDB, database defaults to `parkirku_up`, `utf8mb4`. Business timestamps and elapsed duration are computed in MySQL.
- Existing runtime workflow: README documents `php -S localhost:8000`; current PDO connection needs a reachable MySQL database.
- No CI4 package version can be observed from the current source because dependency manifest is absent. Scaffold task must select/verify a CI4 release compatible with PHP 8.2.12 and record exact resolved package versions; this analysis does not assume one.

## Upstream Artifacts Consumed

none — no dependency artifacts provided

## Evidence Mapping

none — no dependency artifacts provided
