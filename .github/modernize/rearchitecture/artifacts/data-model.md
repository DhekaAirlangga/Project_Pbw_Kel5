# Existing PARKIRKU Data Model

This is a read-only inventory of `database/schema.sql` and the applied SQL migration history. CI4 must use these existing tables/columns and preserve existing records; this migration is not authorization to run SQL migrations, reset, seed, or drop data.

## Entities and Relationships

- `users_civitas`: unsigned integer primary key; `npm` and email unique; name/contact/photo, password hash, role/peran, faculty, study level/program, primary plate and vehicle type, validity period, created/updated timestamps. `jenjang` and `program_studi` came from the October 22 migration; email/photo were added by October 26 migration.
- `users_mitra`: unsigned integer primary key; unique `id_mitra` and email; business name/PIC/contact/photo, password hash, primary plate/type, validity period, timestamps. Email/photo were added by October 26 migration.
- `parking_locations`: unsigned integer PK; unique name; car/motor capacities; active flag and timestamps. Initial schema inserts six default locations with `INSERT IGNORE`.
- `users_admin`: unsigned integer PK; unique username, name, password hash, role, nullable location FK and active flag, timestamps. `location_id` references `parking_locations.id` with delete restricted/update cascaded. Manager rows may have null location; faculty-admin rows require an active assigned location at request time.
- `parking_reservations`: unsigned big-integer PK; `user_type` enum `civitas|mitra`, string `user_ref`, user name snapshot, plate/type, location FK, status enum `reserved|parking|completed|expired|cancelled`, expiry/start/end times, duration hours, cost, timestamps. Indexes cover user/status, location/status/expiry and plate/status; location FK restricts delete and cascades update.
- `parkir_log`: optional legacy transaction log with plate/type/peran, entry/exit time, duration, cost, status. Current reservation/report paths use `parking_reservations`; do not silently substitute this table.

## Core Key Entities

1. Civitas account — `users_civitas`, keyed for authentication/lookup by unique NPM.
2. Mitra account — `users_mitra`, keyed by generated unique partner ID.
3. Admin account — `users_admin`, role `manager` or `faculty_admin`; faculty assignments are database-backed.
4. Parking location — named faculty location with capacities and active state.
5. Parking reservation — owns pending reservation, active parking, and completed/expired/cancelled lifecycle and cost.
6. Legacy parkir log — older optional entry/exit history table, distinct from reservations.

## SQL Semantics to Keep

Database clock functions `NOW()`, `DATE_ADD(... INTERVAL 30 MINUTE)`, and `TIMESTAMPDIFF(SECOND, ...)` determine expiry and parking time. Index/foreign-key/enum semantics and status strings are part of the existing contract. Reservation and operational transitions use transaction/row locks; no application-generated timestamp may replace database time without explicit parity proof.

## Migration History

- `20261022_add_civitas_study_fields.sql`: adds Civitas `jenjang` and `program_studi`.
- `20261026_add_member_profile_fields.sql`: adds nullable unique email and profile-photo path to both member account tables.
- `20261203_add_reservations_and_admin_scopes.sql`: creates locations/reservations, adds admin role/location/active scope, maps legacy admin roles, and assigns legacy `Petugas` to Fakultas Teknik. Preserve as an existing deployment prerequisite only; do not execute during app migration.

## Upstream Artifacts Consumed

none — no dependency artifacts provided

## Evidence Mapping

none — no dependency artifacts provided
