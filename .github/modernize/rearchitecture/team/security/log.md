## [t12] Audited CI4 auth, role boundaries, CSRF, and dependencies
- Codebase/domain discoveries: CI4 currently protects state-changing forms globally, but canonical and legacy logout remain GET actions that clear a role context; warn backend/frontend to move this to a CSRF-protected POST.
- Wrong assumptions and corrections: the older Composer 2.8.12 toolchain advisories are not advisories against the current locked application packages; the current Composer 2.11.3 audit reports no package advisories.
- Debugging dead-ends and what actually worked: context.md, decisions.md, and a prior security log were absent; available board, dependency artifacts, backend/frontend learnings, focused tests, and current Composer audit were sufficient for this review.
- Techniques/patterns worth reusing for future tasks: distinguish unsafe state-changing GET behavior from the global CSRF filter; check both canonical and legacy routes plus UI logout actions; preserve explicit evidence paths/lines and fix-role ownership in findings.
- Learnings consumed: [backend/ci4-role-context-and-mysql-workflows, backend/composer-lock-audit]
