# Playwright and MySQL Feature Validation

PARKIRKU authenticated write journeys must use a DBA-approved isolated MySQL fixture; use live MySQL only for strictly read-only validation when no fixture exists.

## What Happened

During Project_Pbw_Kel5 task t13, the PHPUnit test environment initially fell back to SQLite3 and live HTTP feature tests could not bind to the existing MySQL schema. Parameterizing the existing `phpunit.dist.xml` test database entries to `parkirku_up` restored MySQL reads while keeping new tests mutation-free.

For t14.2, a DBA-provisioned fixture enabled authenticated writes. PHPUnit journey tests checked `SELECT DATABASE()` before opening rollback transactions; E2E cleanup checked the fixture database before deleting rows with unique generated identifiers. The fixture used unprefixed tables, so `database.tests.DBPrefix` had to be explicitly empty. The fixture’s `users_civitas.npm` column is `varchar(20)`: longer generated identifiers were truncated by MySQL and could not be cleaned up by their original full identifier. Keep generated IDs within the schema limit and bound cleanup patterns accordingly.

The browser suite exercised both Civitas and Mitra registration/profile/reservation flows. Mitra cleanup looks up the test-generated `.invalid` email in the confirmed fixture before deleting only its reservation and account rows.

CI4 rejected missing-CSRF requests in the browser, but its configured redirect made the final navigation response HTTP 200 while rendering “The action you requested is not allowed.” Assert the rejection message and verify no write persisted instead of asserting an HTTP 403 final response. Use MySQL `NOW()` in timestamp fixtures to avoid PHP/MySQL timezone skew.

## Takeaway

For authenticated writes, require a dedicated fixture and prove the selected database with `SELECT DATABASE()` before mutation. Use rollback transactions when the test harness supports them; otherwise use unique synthetic identifiers and guarded, exact cleanup. Never run migrations or write to the live database. Live MySQL remains acceptable only for read-only checks when no dedicated fixture is available. Keep Playwright tests in `tests/e2e/`, select visible controls from the real UI, size generated identifiers to schema limits, and assert CSRF rejection by response content/state when middleware redirects.

## History

- 2026-12-02 (Project_Pbw_Kel5/t13): initial
- 2026-12-02 (Project_Pbw_Kel5/t14.2): added isolated-fixture write validation, schema-bounded IDs, and redirect-aware CSRF assertions
