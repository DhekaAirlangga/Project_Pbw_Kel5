# State-Changing Logout and CSRF

Treat logout as a state-changing operation: use a CSRF-protected POST form rather than a GET link, including for legacy URL compatibility paths.

## What Happened

During PARKIRKU t12, the CI4 global CSRF filter protected unsafe methods, but canonical and legacy GET logout routes cleared the active role context. This permits cross-site logout through a navigational request. The finding is LOW severity and was escalated to backend/frontend; the security role did not change production code.

## Takeaway

Audit logout route methods, handlers, and every rendered logout control together. A global CSRF filter does not protect safe-method GET requests; preserve legacy URLs without allowing a GET to mutate session state.

## History

- 2026-12-02 (PARKIRKU/t12): initial
