## [t6] Defined PARKIRKU regression and runtime validation strategy
- Added a per-capability plan for real MySQL, CI4 PHPUnit integration tests, and Playwright browser validation.
- Kept Docker and browser tiers independent: Docker is unavailable, while Node/npx are available and Playwright must still be attempted.
- Confirmed no legacy test assets were discovered and no live SQL migrations or data mutations were run.
- Recorded the no-data-change and role-context isolation constraints in the tester execution contract.
- Learnings consumed: [dba/mysql-migration-no-auto-run, architect/ci4-role-context-preservation, pm/role-context-parity, devops/ci4-php-runtime]
