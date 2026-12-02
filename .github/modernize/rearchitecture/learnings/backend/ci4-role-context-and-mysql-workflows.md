# CI4 Role Context and MySQL Workflows

Keep application role contexts isolated in CI4 sessions and preserve MySQL-owned workflow semantics during rewrites.

## What Happened

For PARKIRKU task t7, CI4 controllers and services were added around the existing MySQL schema. A shared role-context service stores each of Manager, Faculty Admin, Civitas, and Mitra independently while synchronizing compatibility aliases. Runtime integration also showed that `IncomingRequest::getSession()` is not available here; obtain the session with `service('session')`.

## Takeaway

Use the shared `roleContext` service for role activation and role-only logout rather than overwriting one global identity. Keep faculty scope, row locks, expiry, timestamps, and parking calculations server/database-derived. Do not add schema migrations or test mutations without an isolated database. Match CI4 view paths to the actual case-sensitive `app/Views` tree.

## History

- 2026-12-02 (PARKIRKU/t7): initial
