## [t4] Inventory PARKIRKU parity flows
- Codebase/domain discoveries: Member dashboards share one template but are role-specific; role contexts are separately stored and activated, so tab-isolation and role-only logout are observable product requirements. Reservation/parking status is also visible in both member and operator views.
- Wrong assumptions and corrections: `README.md` mentions `laporan.php` generically, but the actual linked report path is `dashboard/laporan.php`; no root-level `laporan.php` was found.
- Debugging dead-ends and what actually worked: No runtime/database validation was needed for this read-only inventory; matching homepage links, form actions, README scenarios, and handler behavior identified the compatibility surface.
- Techniques/patterns worth reusing for future tasks: Trace each form/action through its success, validation, and unauthorized branches; check role-scoped views and the logout query parameter separately from simple page navigation.
- Learnings consumed: []
