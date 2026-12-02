# Playwright and MySQL Feature Validation

PARKIRKU runtime validation should use the live read-only MySQL runtime for feature tests and Playwright for independent browser flows.

## What Happened

During Project_Pbw_Kel5 task t13, the PHPUnit test environment initially fell back to SQLite3 and live HTTP feature tests could not bind to the existing MySQL schema. Parameterizing the existing `phpunit.dist.xml` test database entries to `parkirku_up` restored MySQL reads while keeping new tests mutation-free. Playwright Chromium was installed and browser tests passed after selectors were matched to the actual visible Civitas login form.

## Takeaway

Point feature tests at the existing MySQL database only for read-only validation unless a dedicated test database and rollback/cleanup contract is available. Never run migrations or writes. Keep Playwright test scripts in `tests/e2e/`, use `npm run test:e2e`, and select the visible form controls from the real UI rather than assumed field names.

## History

- 2026-12-02 (Project_Pbw_Kel5/t13): initial
