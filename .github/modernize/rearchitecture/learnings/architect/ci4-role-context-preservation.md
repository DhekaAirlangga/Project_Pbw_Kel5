# CI4 Role Context Preservation

When porting PARKIRKU's role-aware native PHP session behavior, keep one role-keyed context map and activate the context implied by each route.

## What Happened

For DhekaAirlangga/Project_Pbw_Kel5 task t1, `tools/session.php` showed separate `auth_contexts` entries for manager, faculty_admin, civitas and mitra plus compatibility aliases (`auth_role`, `_active_auth_role`, `user_data`). Dashboard routes explicitly activate their own role, and logout removes only the requested role. The CI4 blueprint records one `RoleContextService` over CI4 Session rather than using a single global login slot.

## Takeaway

Migrate role context reads/writes as a service contract: save by role, activate from the role-specific route on every request, keep session aliases synchronized for compatibility, and clear only one role on logout. Verify separate-role tabs after implementation; do not authorize a faculty scope from session data alone—revalidate the account/location in MySQL.

## History

- 2026-12-02 (Project_Pbw_Kel5/t1): initial
