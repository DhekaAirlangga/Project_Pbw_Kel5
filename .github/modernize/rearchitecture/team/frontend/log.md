## [t8] Migrated PARKIRKU UI templates and assets to CI4
- Reused original CSS and image files by copying into `public/assets`; source assets remained untouched and all nine copied files matched SHA-256.
- CI4 views are grouped by page under `home/`, `auth/`, `member/`, `dashboard/`, `reports/`, and `tools/`; page forms use `csrf_field()` and CI4 URL helpers, with legacy field/form names retained.
- The member template now matches the backend's `member/dashboard` view name; the view data and canonical route keys were communicated upstream.
- An early home-page request exposed a concurrent backend `IncomingRequest::getSession()` error; backend corrected it, and final root/auth/function-demo canonical/legacy HTTP checks returned 200.
- Final validation passed: composer test 7 tests/21 assertions, lint 17 view files, all nine public asset hashes match, and blank invalid registration returned the validation error with a valid CI4 CSRF token.
- Learnings consumed: (none).
