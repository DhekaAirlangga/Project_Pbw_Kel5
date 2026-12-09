# Role Context Parity

PARKIRKU's role-isolated sign-in and logout behavior is a user-visible acceptance requirement, not just session implementation detail.

## What Happened
During PARKIRKU task t4, review of `tools/session.php`, the homepage, role dashboards, and logout links showed that the same browser can retain multiple role contexts. Role-specific dashboard visits restore the matching user identity, and a role-specific logout clears only that context.

## Takeaway
When inventorying or validating multi-role PARKIRKU behavior, test each authenticated role in its own tab, refresh each tab, and log out one role while confirming the others remain authenticated. Do not reduce the expected behavior to a single global login session.

## History
- 2026-12-03 (PARKIRKU/t4): initial
