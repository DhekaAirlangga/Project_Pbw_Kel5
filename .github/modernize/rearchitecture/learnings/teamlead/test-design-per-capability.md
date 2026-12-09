# Test Design Per-Capability

PARKIRKU validation must keep infrastructure, browser, and database capabilities as independent axes.

## What Happened

For Project_Pbw_Kel5 task t6, the planning environment showed Docker unavailable, Node.js and npx available, PHP/Composer and required extensions available, and no legacy test assets. The upstream DBA artifact requires that MySQL SQL semantics and existing data remain authoritative.

## Takeaway

The approved strategy uses CI4 PHPUnit plus Playwright, real MySQL when available, and transaction rollback or a dedicated test database for permitted writes. Never drop Playwright merely because Docker/MySQL is unavailable. Never substitute H2/SQLite or seeded migrations for MySQL contract coverage. Record exact capability fallback evidence and mutation blocks separately.

## History
- 2026-12-02 (Project_Pbw_Kel5/t6): initial
