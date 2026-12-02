# t4 — PARKIRKU Flow Inventory and Parity Acceptance

## Purpose and Scope

Inventory the current PARKIRKU user-visible behavior and URL entry points so the CI4 migration can be checked for parity. This defines observable outcomes, not the target application's internal design.

- **Discovery method:** Read the current `README.md`, homepage, authentication pages, shared member dashboard, Faculty Admin and Manager dashboards, parking operation handlers, report page, and role-context/session helper; cross-checked visible links and form actions.
- **Items discovered:** 20 PHP files in the current application; 5 user-facing areas: public information, member access, member services, parking operations, and management/reporting.
- **In-scope behavior:** All current public/member/admin/manager flows described below, plus URL compatibility, role isolation, CSRF, unchanged MySQL data/schema semantics, and existing visual output.
- **Explicit constraints from the user:** Preserve the existing UI/output and user-visible flows; use CI4 routes and retain/redirect legacy URLs where feasible; preserve existing MySQL schema/data and do not reset/drop data or run migrations; implement a real CI4 application rather than wrapping legacy PHP handlers.
- **Clarification:** The user's migration direction and parity constraints are explicit; no repeat clarification is required.

## User Scenarios and Acceptance Criteria

### S1 — Visitor browses the service (P1)

**Given** a visitor opens the application, **when** they browse the landing page, **then** they can reach the Beranda, Peraturan, Pendaftaran, Tarif, and FAQ sections and the existing Civitas, Mitra, Petugas/Admin, report, and function-demo links remain reachable.

**Given** a user is signed in, **when** they request the home page without `beranda=1`, **then** the existing role-specific dashboard behavior is retained; `beranda=1` continues to provide the home page.

### S2 — Civitas creates an account or signs in (P1)

**Given** a visitor opens the Civitas portal, **when** they register with valid details, **then** an account is created, the user is signed in, and the dashboard displays the digital parking pass.

Registration includes name, email, NPM/NIP/NIDN, role (Mahasiswa, Dosen, or Tenaga Kependidikan), faculty, vehicle plate/type, and password. Mahasiswa additionally requires study level (S1/D3/D4) and program of study. Successful registration and login must preserve the existing profile/pass details.

**Given** a user submits invalid or duplicate details, **when** registration is processed, **then** a clear validation message is shown and the user remains on the registration pane. Invalid email, short password, invalid plate/type/role/faculty, missing student study details, and duplicate NPM/email are covered.

**Given** a registered Civitas user submits valid credentials, **when** login succeeds, **then** the Civitas dashboard opens; missing credentials or an incorrect NPM/password produces an error without authenticating the user.

### S3 — Mitra creates an account or signs in (P1)

**Given** a visitor opens the Mitra portal, **when** they register with a business name, PIC, email, plate, vehicle type, subscription package, and password, **then** a unique Mitra ID is issued, the user is signed in, and the ID is shown in the success message and pass.

**Given** Mitra registration data is invalid or the email is already registered, **when** the form is submitted, **then** the applicable error is shown and registration does not silently succeed. Valid vehicle types, packages (1 or 6 months), email, plate, and minimum password length remain enforced.

**Given** a registered Mitra user submits valid ID/password credentials, **when** login succeeds, **then** the Mitra dashboard opens; missing or incorrect credentials show an error.

### S4 — User sees their dashboard and digital pass (P1)

**Given** a signed-in Civitas or Mitra user opens their dashboard, **when** the page loads or is refreshed, **then** the same role's dashboard is restored with the user's account identity, vehicle information, membership/validity details, digital pass/barcode, vehicle and payment/balance display, recent history, location availability, and help/navigation links as currently presented.

**Given** a member is not signed in for the requested role, **when** they open that role's dashboard, **then** they are sent to the corresponding login page with the existing sign-in prompt. The other role's session must not grant access.

**Given** a member opens the pass, **when** it is displayed, **then** it contains the existing role-appropriate account, vehicle, and validity details and a scannable-style barcode representation; preserve the current visual treatment.

### S5 — User edits their profile (P1)

**Given** a signed-in member opens Edit Profil, **when** they submit valid data, **then** name and email are updated; Mitra can also update PIC; an optional profile photo is accepted only as JPG/PNG/WEBP up to 3 MB; success is reported and the dashboard shows the changed data.

**Given** required data, email, PIC, photo, or form-token validation fails, **when** the update is submitted, **then** an actionable error is shown and the profile editor stays open. Duplicate email, invalid upload, unsupported format, oversized file, and unavailable photo storage are covered.

### S6 — User reserves, cancels, and reviews parking (P1)

**Given** an authenticated Civitas or Mitra account has a valid registered vehicle, **when** the member chooses an active faculty/location with an available slot for that vehicle type and submits a reservation, **then** one slot is held, the reservation is visible to the assigned Faculty Admin, and the member is told to present the digital pass within 30 minutes.

**Given** a member has a still-reserved reservation, **when** they cancel it, **then** its status becomes cancelled, the slot becomes available, and success is reported. A reservation already expired or processed cannot be cancelled as if still pending.

**Given** a reservation is not validated within 30 minutes, **when** availability and reservation state are next evaluated, **then** the reservation expires and no longer consumes a slot.

**Given** a member already has a live reservation/parking session, the same plate is in an active reservation, the location is inactive/full, or the user's saved vehicle data is invalid, **when** they try to reserve, **then** no duplicate/invalid reservation is created and a clear reason is shown.

**Given** a member opens recent history, **when** records exist, **then** the latest five records for that account show their location, plate/type, status, entry/exit time, duration, and cost as applicable; an empty history has an understandable empty state.

### S7 — Faculty Admin validates and completes parking (P1)

**Given** an active Faculty Admin is assigned to a faculty, **when** they open the operations dashboard, **then** they see that location's capacity by vehicle type, availability, reservation statistics, and reservation/vehicle list with the current status labels.

**Given** a pending reservation at the Admin's assigned location, **when** the Admin submits the matching normalized plate and vehicle type using Mulai Parkir, **then** its state changes to parking and its server-recorded start time is visible.

**Given** the reservation has expired, is already processed, is not at the Admin's assigned location, or plate/type do not match, **when** the Admin attempts to start it, **then** the operation is rejected with a clear error and no unrelated reservation is changed.

**Given** a vehicle is parking, **when** the Admin confirms Selesaikan Parkir, **then** its state becomes completed, the server-recorded end time and rounded-up duration/cost are stored and shown, and its slot is freed. The existing per-vehicle hourly rates, minimum one hour, and 10% discount from 10 hours remain unchanged.

**Given** an Admin requests another faculty's dashboard or report, **when** the request is handled, **then** they cannot view or operate on data outside their assigned faculty.

### S8 — Manager oversees locations and Admin accounts (P1)

**Given** a Manager signs in, **when** they open the dashboard, **then** they see combined totals, all-location capacity and availability, the latest activity list, and faculty Admin assignments/statuses.

**Given** a Manager creates or updates a location, **when** valid unique location name and integer capacities from 0 to 5000 are submitted, **then** the location is saved and its active/inactive state is reflected. Existing safeguards remain: capacity cannot be lowered below active occupancy; an occupied location cannot be disabled; a location with active assigned Faculty Admins cannot be disabled before those accounts are moved or disabled.

**Given** a Manager creates a Faculty Admin, **when** a unique allowed username (3–50 characters), name, password (at least 8 characters), and active location are supplied, **then** an active Faculty Admin account scoped to that location is created.

**Given** a Manager reassigns or enables/disables a Faculty Admin, **when** the requested active location/account is valid, **then** the change is saved; reassignment is refused while the current location has active reservations or parking, and inactive locations cannot receive assignments.

**Given** a Manager submits invalid, duplicate, stale-token, missing, or conflicting data, **when** an operation is processed, **then** an error is shown and stored location/account state remains unchanged.

### S9 — Admins review and print reports (P1)

**Given** an authorized Faculty Admin opens the report, **when** they review/filter it, **then** the report is limited to their assigned faculty and supports all current statuses: Semua, reserved, parking, completed, expired, and cancelled.

**Given** a Manager opens the report, **when** they select a faculty or Semua lokasi and a status, **then** the matching combined/faculty records and summary are shown. Summary counts, currently parked, and completed-transaction revenue retain their existing meaning.

**Given** either authorized role selects Cetak Laporan, **when** the browser print action runs, **then** the report remains readable and print controls are excluded from the printed report.

### S10 — Roles remain separate across tabs and logout (P1)

**Given** the same browser session has authenticated role contexts for more than one of Civitas, Mitra, Faculty Admin, or Manager, **when** each role dashboard is opened or refreshed in a separate tab, **then** each tab continues to resolve to its own role and identity rather than replacing another tab's session context.

**Given** one role is logged out using its role-specific logout link, **when** logout completes, **then** only that role's context is cleared; other role tabs still reopen their dashboards. A later request to a cleared role's private dashboard returns to that role's login.

### S11 — Existing state-changing flows stay protected (P1)

**Given** a reservation, cancellation, parking operation, profile update, location change, or Admin account operation is submitted, **when** its anti-forgery token is missing, invalid, or stale, **then** the change is rejected and the user receives the existing session-expired style of message. The migration must not weaken protections already used by the current application.

## Functional Requirements

- **REQ-001 — Public entry:** Visitors can view the existing landing-page sections and reach the current public/member/operator/report entry points; signed-in home redirection and `beranda=1` behavior match S1.
- **REQ-002 — Civitas account:** Civitas registration and sign-in preserve the fields, successful auto-login, allowed role/faculty/study-level values, validation, duplicate detection, and error outcomes in S2.
- **REQ-003 — Mitra account:** Mitra registration and sign-in preserve business/PIC/vehicle/package data, unique Mitra ID issuance, successful auto-login, and validation/error outcomes in S3.
- **REQ-004 — Role-specific access:** Manager, Faculty Admin, Civitas, and Mitra dashboards require the matching authenticated role; login redirects to the matching dashboard; logout clears only the selected role. Verify via S2, S3, S7, S8, and S10.
- **REQ-005 — Member dashboard and pass:** Civitas and Mitra see their own account, vehicle, validity, digital pass/barcode, existing dashboard summary panels, and help links after login and refresh; verify via S4.
- **REQ-006 — Profile editing:** Members can update the fields allowed for their role and upload only supported profile images within the current size limit; invalid updates are rejected with feedback. Verify via S5.
- **REQ-007 — Reservations and capacity:** Members can reserve/cancel only their own eligible active reservation; a valid reservation reserves one available vehicle-type slot for 30 minutes and then expires if unvalidated; duplicate-active, invalid, full, inactive, or stale submissions are rejected. Verify via S6.
- **REQ-008 — Member history:** The member dashboard shows the latest five records for the authenticated account with current location, vehicle, state, time, duration, and cost details. Verify via S6.
- **REQ-009 — Faculty operations and scope:** Faculty Admins see and operate only on their assigned location; pending reservations require matching plate/type to start; active parking can be completed using the existing duration/rate rules; invalid or out-of-scope actions do not alter data. Verify via S7.
- **REQ-010 — Manager operations:** Managers can view cross-location summaries and latest activity, manage location/capacity state, create Faculty Admins, reassign assignments, and toggle Admin status subject to the validation and occupancy safeguards in S8.
- **REQ-011 — Reports:** Authorized Admins can view and print current reports; Faculty Admin data is location-scoped, Manager can filter across/within locations, and status filters and summary meanings match S9.
- **REQ-012 — Session and request protection:** Role contexts remain isolated across tabs and refreshes, and all current CSRF-protected state changes reject missing/invalid/stale tokens without committing a change. Verify via S10 and S11.
- **REQ-013 — Migration/data parity:** Existing MySQL records and current UI/output are preserved; installation and validation do not reset/drop data or run migrations. Verify via the cross-cutting requirements and SC-004/SC-005.
- **REQ-014 — Legacy URLs:** Every listed path in the URL inventory remains reachable or redirects to its equivalent while retaining role, filters, and POST semantics as applicable. Verify via SC-002.

### Key User-Visible Entities

- **Civitas member:** Campus identity, role, faculty, student study details where applicable, email, registered vehicle, and active parking-pass details.
- **Mitra member:** Business name, PIC, Mitra identifier, email, registered vehicle, and subscription validity.
- **Parking location:** Faculty/location name, availability/capacity by car and motorcycle, and active status.
- **Reservation/parking record:** Member, vehicle, location, status, reservation/expiry, parking entry/exit, duration, and cost.
- **Faculty Admin account:** Operator identity, active status, and assigned location.
- **Manager account:** Operator identity and access to combined location, reservation, Admin, and report views.

## Legacy URL and Entry-Point Inventory

Keep these existing paths reachable where feasible; otherwise redirect to the equivalent CI4 page while preserving query meaning, request method, and relevant fragment where applicable.

| Existing URL/path | Existing behavior and parity expectation |
|---|---|
| `/` and `/index.php` | Public landing page; signed-in role redirects to its dashboard unless `beranda=1`. |
| `/auth/login_civitas.php` | Civitas login and registration GET/POST page. |
| `/auth/login_mitra.php` | Mitra login and registration GET/POST page. |
| `/auth/login_admin.php` | Shared Manager/Faculty Admin login page; dispatches to role dashboard. |
| `/auth/logout.php?role=civitas\|mitra\|faculty_admin\|manager` | Clears only the specified role context, then returns to the home page with success feedback. |
| `/dashboard/dashboard_civitas.php` | Civitas member dashboard. |
| `/dashboard/dashboard_mitra.php` | Mitra member dashboard. |
| `/dashboard/dashboard_admin.php` | Faculty Admin's assigned-location operations dashboard. |
| `/dashboard/dashboard_manager.php` | Manager's combined dashboard and management actions. |
| `/dashboard/laporan.php?role=faculty_admin\|manager&location_id=&status=` | Role-scoped report; Faculty Admin is always constrained to their own location. |
| `/actions/parking_operations.php` (POST) | Faculty Admin start/finish reservation operation. Preserve POST handling and CSRF validation. |
| `/actions/proses.php` | Legacy entry point now explains that vehicle arrival must use member reservation followed by Faculty Admin validation; redirects by current role. |
| `/actions/keluar.php` | Legacy entry point now explains that exit must be confirmed by Faculty Admin; redirects by current role. |
| `/tools/tes_functions.php` | Linked function/validation demonstration page. Preserve if it remains part of the migrated app's public navigation. |

The current homepage directly links to the paths above. `README.md` also refers generically to `laporan.php`, but no root-level `laporan.php` exists in the inspected application; the actual linked report page is `/dashboard/laporan.php`. If a compatibility alias is provided, it should lead to that report without broadening access.

## Cross-Cutting Parity Requirements

- Preserve Indonesian labels, visible success/error feedback, status names, and the current layout/assets. Do not redesign the UI as part of this migration.
- Use the already-configured MySQL data in place: do not reset/drop user data or execute schema migrations during application startup or validation. Existing account, location, reservation, and transaction semantics remain compatible.
- Preserve role-specific access boundaries and anti-forgery checks; refresh and navigation must not silently switch or merge identities.
- Keep error paths observable: unauthenticated access, wrong-role access, inactive/unassigned Admin, expired/duplicate/full reservations, invalid profile uploads, invalid form tokens, and invalid/conflicting Manager operations all fail safely with understandable feedback.

## Success Criteria

- **SC-001:** All 11 user scenarios above pass their stated acceptance checks against the migrated app; no in-scope user journey is dropped.
- **SC-002:** Every listed legacy entry point either behaves equivalently or redirects to its equivalent CI4 route while preserving role, filters, and POST semantics as applicable.
- **SC-003:** A user can authenticate multiple roles in separate tabs, refresh each tab without identity crossover, and log out one role without clearing another.
- **SC-004:** Existing MySQL records remain intact through installation and runtime validation; no automatic schema/data reset or migration is performed.
- **SC-005:** Side-by-side review of the landing, authentication, member, Faculty Admin, Manager, and report screens finds no intentional redesign or missing visible sections.

## Source Evidence Reviewed

- `README.md` — current feature list, rules/tariffs, database setup warnings, and stated scenarios.
- `index.php` — landing page links, home behavior, and role-specific redirection.
- `auth/login_civitas.php`, `auth/login_mitra.php`, `auth/login_admin.php`, `auth/logout.php` — auth forms, validation outcomes, role dispatch, and logout.
- `dashboard/member_dashboard.php` — shared Civitas/Mitra profile, pass, reservation, history, and upload behavior.
- `dashboard/dashboard_admin.php`, `dashboard/dashboard_manager.php` — scoped operations and Manager workflows.
- `actions/parking_operations.php`, `actions/proses.php`, `actions/keluar.php` — arrival/exit operation behavior and legacy messages.
- `dashboard/laporan.php` — role scope, status/location filters, summary, and print action.
- `tools/session.php`, `tools/parking.php` — role-context behavior and visible reservation/availability rules.

## Upstream Artifacts Consumed

- none — no dependency artifacts provided

## Evidence Mapping

- none — no dependency artifacts provided; source evidence is listed above
