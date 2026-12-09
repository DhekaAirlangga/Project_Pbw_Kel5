# t2 — Existing MySQL Schema, Query Contracts, and Preservation Safeguards

## Summary

PARKIRKU currently uses one MySQL database (`parkirku_up`) through direct PDO calls; there is no ORM, repository layer, or database cache in the existing PHP code. The current schema contains six tables. This document records the existing table/query contracts and explicit safeguards for the CI4 rewrite; it does not authorize or perform schema changes.

A read-only live check was also performed: `SELECT 1`, `SHOW TABLES`, `SHOW COLUMNS`, and foreign-key metadata report the same six tables, key columns, and two location foreign keys described below. No row contents were read, and no DDL or DML was executed.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/board.md` — checked task dependencies; no dependency artifacts were assigned.
- `.github/modernize/rearchitecture/artifacts/project-profile.yaml` — confirmed PHP-only application scope and data/schema directories.

## Evidence Mapping

- `database/schema.sql` table definitions and keys → “Schema inventory” and ER diagram below.
- `database/migrations/20261022_add_civitas_study_fields.sql`, `20261026_add_member_profile_fields.sql`, and `20261203_add_reservations_and_admin_scopes.sql` → “Migration history and compatibility” and “No-data-change safeguards.”
- `config/database.php` and `.env.example` → “Database configuration.”
- `auth/*.php`, `tools/parking.php`, `dashboard/*.php`, and `actions/parking_operations.php` → “Query and transaction contracts.”

## Database Configuration

| Service/Module | DB Type | Profile | Driver/Access | Connection | Migration Tool |
|---|---|---|---|---|---|
| PARKIRKU (shared PHP application) | MySQL | Single configuration; local `.env` values override defaults | PDO MySQL; exceptions enabled, associative fetches, native prepares (`ATTR_EMULATE_PREPARES=false`) | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`; defaults in `config/database.php` target localhost:3306, `parkirku_up`, root, blank password; connection charset `utf8mb4` | No migration framework; checked-in SQL files only |

Schema engine is InnoDB with `utf8mb4`; `schema.sql` declares `utf8mb4_unicode_ci`. Database/application timezone settings are not explicitly configured in the inspected code; reservation and transaction timestamps are evaluated by MySQL (`NOW()`, `DATE_ADD`, `TIMESTAMPDIFF`).

## Data Ownership per Service

| Service/Module | Tables Owned/Used | ORM Framework | Caching | Notes |
|---|---|---|---|---|
| Authentication | `users_civitas`, `users_mitra`, `users_admin` | None; PDO in auth handlers | None observed | Separate account tables and identifiers by role |
| Member dashboards | `users_civitas`, `users_mitra`, `parking_locations`, `parking_reservations` | None; PDO in dashboard/helpers | None observed | Profile, availability, reservation, and history reads/writes |
| Faculty Admin operations | `users_admin`, `parking_locations`, `parking_reservations` | None; PDO | None observed | Admin ID and assigned `location_id` are rechecked from DB; queries are scoped to that location |
| Manager dashboard and reports | `users_admin`, `parking_locations`, `parking_reservations` | None; PDO | None observed | Location capacity, account assignments, aggregate and filtered reports |
| Legacy log schema | `parkir_log` | None | None observed | Table is in `schema.sql`; no references were found in the inspected application PHP. Current dashboard history is read from reservations. |

## Entity Model

`users_civitas` and `users_mitra` are distinct account records. Reservations share one table and identify the owner with `(user_type, user_ref)`; this is a polymorphic application-level association, not a foreign key. `parkir_log` is separate and has no declared relationship.

<!-- mermaid-checked: every attribute is `<type> <name> [<key>] ["<description>"]` with at most one of PK/FK/UK, no \n in descriptions, no {} in descriptions, every relationship label is double-quoted -->
```mermaid
erDiagram
    Parking_Locations ||--o{ Users_Admin : "assigned faculty admins"
    Parking_Locations ||--o{ Parking_Reservations : "hosts reservations"
    Users_Civitas ||--o{ Parking_Reservations : "logical owner by user type and NPM"
    Users_Mitra ||--o{ Parking_Reservations : "logical owner by user type and mitra ID"
    Users_Civitas {
        int id PK
        string nama
        string email UK
        string npm UK
        string password
        string peran
        string fakultas
        string jenjang
        string program_studi
        string plat
        string tipe
        string foto_profil
    }
    Users_Mitra {
        int id PK
        string id_mitra UK
        string nama
        string pic
        string email UK
        string password
        string plat
        string tipe
        string foto_profil
    }
    Users_Admin {
        int id PK
        string username UK
        string nama
        string password
        string role
        int location_id FK
        int active
    }
    Parking_Locations {
        int id PK
        string name UK
        smallint capacity_car
        smallint capacity_motor
        int active
    }
    Parking_Reservations {
        bigint id PK
        string user_type
        string user_ref
        string user_name
        string plate
        string vehicle_type
        int location_id FK
        string status
        datetime expires_at
        datetime started_at
        datetime ended_at
        smallint duration_hours
        int cost
    }
    Parkir_Log {
        int id PK
        string plat
        string tipe
        string peran
        datetime waktu_masuk
        datetime waktu_keluar
        tinyint durasi_jam
        int biaya
        string status
    }
```

The two member-to-reservation links in the diagram are logical only: `user_type='civitas'` pairs `user_ref` with `users_civitas.npm`, while `user_type='mitra'` pairs it with `users_mitra.id_mitra`. MySQL does not enforce either association. The physical foreign keys are `users_admin.location_id` and `parking_reservations.location_id` to `parking_locations.id`, both with `ON DELETE RESTRICT ON UPDATE CASCADE`.

### Schema inventory

- `users_civitas`: identity/profile, role and faculty/study fields, vehicle plate/type, membership validity, password hash, and timestamps. Unique keys on `email` and `npm`.
- `users_mitra`: business name, PIC, unique `id_mitra` and email, vehicle plate/type, validity, password hash, profile image, and timestamps.
- `users_admin`: unique username, name, password hash, role (`manager` or `faculty_admin` in current application), optional location assignment, active flag, and timestamps.
- `parking_locations`: unique name, car/motor capacities, active flag, and timestamps.
- `parking_reservations`: owner discriminator/reference and denormalized owner/vehicle snapshot; location; state (`reserved`, `parking`, `completed`, `expired`, `cancelled`); expiry/start/end times, duration, cost, and timestamps. Indexes: `(user_type,user_ref,status)`, `(location_id,status,expires_at)`, `(plate,status)`.
- `parkir_log`: optional legacy entry/exit log (`Parkir`/`Keluar`); no foreign keys or application query use observed.

## Key Repository Methods

There are no repository interfaces or CI4 models in the current implementation. These are the observed PDO query contracts to preserve when introducing CI4 models/services.

| Service | Repository / Source | Notable Methods or SQL contract | Purpose |
|---|---|---|---|
| Authentication | Direct PDO in `auth/login_civitas.php` | `users_civitas` lookup by `npm` or `email`; insert member fields; login lookup by `npm` | Registration duplicate checks and Civitas authentication |
| Authentication | Direct PDO in `auth/login_mitra.php` | `users_mitra` lookup by `email` and `id_mitra`; insert; login lookup by `id_mitra` | Registration duplicate checks and Mitra authentication |
| Authentication | Direct PDO in `auth/login_admin.php` | `users_admin` lookup joined to `parking_locations`; active account and role/location data | Authenticate Manager/Faculty Admin and restore current assignment |
| Parking helpers | `tools/parking.php` | `expireParkingReservations(PDO)`, `getParkingLocations(PDO,bool)`, `getParkingAvailability(PDO,int)`, `getActiveUserReservation(PDO,string,string)`, `getAuthenticatedAdmin(PDO)` | Expiry update, active location list, per-type occupancy, owner’s active reservation, and live admin assignment validation |
| Member dashboards | Direct PDO in `dashboard/member_dashboard.php` | Reservation insert with `DATE_ADD(NOW(), INTERVAL 30 MINUTE)`; cancel constrained by `id,user_type,user_ref,status`; history filtered by owner and joined to location; profile update by NPM or Mitra ID | Member reservation/profile/history behavior |
| Faculty Admin | Direct PDO in `dashboard/dashboard_admin.php`; `actions/parking_operations.php` | Location-scoped reservation list/counts; operation selects reservation by both ID and `location_id` `FOR UPDATE`; transitions reserved→parking and parking→completed | Operational queue, authority boundary, DB-time entry/exit and transaction calculation |
| Manager/reports | Direct PDO in `dashboard/dashboard_manager.php`, `dashboard/laporan.php` | Location/capacity update and aggregate queries; admin creation/toggle/reassignment; reservation reports filtered by location/status | Cross-location management and reporting |

### Query and transaction contracts

- Reservation occupancy counts rows with `status='parking'` or `status='reserved' AND expires_at > NOW()`; expired reservations are also explicitly updated to `expired`.
- New reservations use the current account’s saved plate/type and reference (`npm` or `id_mitra`), lock the account and selected active location (`FOR UPDATE`), check active owner reservation, active plate use and location capacity, then commit a row with a 30-minute expiry.
- Cancel only changes a row still in `reserved` state and matching the authenticated owner discriminator/reference.
- Faculty Admin operations lock a reservation by both reservation ID and the admin’s currently assigned location; starting sets `started_at=NOW()`. Finishing obtains MySQL `NOW()` and `TIMESTAMPDIFF(SECOND, started_at, NOW())`, then writes `completed`, `ended_at`, `duration_hours`, and `cost`.
- Manager capacity reduction/deactivation checks active reservations and active assigned faculty admins under a location row lock. Reassignment is blocked while the old location has active reservations/parking.
- Reports aggregate completed-state cost for revenue; member history is limited to five most recent reservations; admin queue is limited to 100 and ordered by state then creation time.
- PDO values are parameter-bound. Table/column interpolation in member queries selects only fixed role-dependent identifiers (`users_mitra`/`users_civitas`, `id_mitra`/`npm`).

## Caching Strategy

No application cache, query cache, Redis, or ORM second-level cache was found. Data is read from MySQL on page requests. PHP session state is authentication/flash/form state and is not a cache of authoritative account, assignment, reservation, or capacity records.

## Data Ownership Boundaries

The application has one shared MySQL database, with logical ownership by role/module rather than isolated schemas. Civitas and Mitra use separate account tables; admins, locations, and reservations are shared among the authentication, operational, management, and reporting flows. Reservation ownership is polymorphic (`user_type` + `user_ref`) and lacks a database FK; location ownership is enforced through physical FKs.

Faculty Admin data access must retain the assigned-location predicate, sourced from the active `users_admin` row, for operational reads and state changes; do not trust a submitted location or a stale session assignment. Manager queries are cross-location by design and may optionally filter reports by a selected location. Member queries are scoped by the role-specific identifier. These are direct database reads/writes; no inter-service API or CQRS boundary exists.

### Data Classification & Sensitivity

| Entity | Sensitive Fields | Classification | Controls in Place |
|---|---|---|---|
| `users_civitas` | Name, email, NPM/NIP/NIDN, profile photo path, faculty/study details, plate; password hash | PII and credential material | Password column stores a hash; no field-level encryption, data masking, or DB-at-rest encryption is evidenced in project configuration |
| `users_mitra` | Business name, PIC, email, Mitra ID, profile photo path, plate; password hash | PIC/email/plate are PII; credential material | Password column stores a hash; no field-level encryption, data masking, or DB-at-rest encryption is evidenced |
| `users_admin` | Username, name; password hash | PII and credential material | Password column stores a hash; no field-level encryption, data masking, or DB-at-rest encryption is evidenced |
| `parking_reservations` | Owner reference/name, plate, location, entry/exit timestamps, status, cost | PII-linked activity data | Role/location/owner filtering is implemented in application SQL; no field-level encryption or masking is evidenced |
| `parkir_log` | Plate and entry/exit timestamps | PII-linked activity data | No additional controls evidenced |
| All tables | Payment-card fields | PCI | No payment-card data columns or flows found |

No PHI or payment-card data is represented in the inspected schema.

## Migration History and Compatibility

| File | Recorded effect | Compatibility/safety note |
|---|---|---|
| `database/schema.sql` | Fresh-install snapshot: creates `parkirku_up`, current tables, location/admin seed rows and the default Manager account. It already includes Civitas study fields, member email/photo fields, admin scopes, locations, and reservations. | `CREATE ... IF NOT EXISTS` and `INSERT IGNORE` are present, but this is not an upgrade procedure; it can still create database objects/seed rows. Do not use against the existing database under this task’s no-change requirement. |
| `database/migrations/20261022_add_civitas_study_fields.sql` | Adds `jenjang`, `program_studi` to `users_civitas`. | Plain `ALTER TABLE`; not repeat-safe. Fields already appear in the current snapshot. |
| `database/migrations/20261026_add_member_profile_fields.sql` | Adds nullable unique `email` and `foto_profil` columns to both member tables. | Plain `ALTER TABLE`; not repeat-safe. The current snapshot defines email as `NOT NULL UNIQUE`, so historical installed schemas may differ. Verify actual live DDL/data before any separately authorized schema work. |
| `database/migrations/20261203_add_reservations_and_admin_scopes.sql` | Creates locations/reservations, seeds locations, alters `users_admin` with role/location/active and FK, maps legacy role strings, assigns unscoped `Petugas` accounts to Fakultas Teknik. | Contains unguarded `ALTER TABLE` and data `UPDATE`s; not safe to rerun. Role remapping and default location assignment alter existing rows. No down/rollback script was found. |

## No-Data-Change Safeguards

1. **Do not run** `database/schema.sql`, any file under `database/migrations/`, `php spark migrate`, seeders, schema sync, or any CI4 command that writes database DDL/DML. The assignment explicitly prohibits database migrations and data resets.
2. Do not drop, truncate, rename, recreate, or bulk-rewrite any existing table/column/row. Keep MySQL table/column names, types, enum values, defaults, indexes, key semantics, and existing records intact in application code.
3. Keep the SQL files as historical documentation; do not convert them into automatically executed CI4 migrations or setup hooks. Database connection setup must not mutate schema/data.
4. Do not treat the “fresh install” snapshot or the example migration order as proof of the live database’s exact version. Historical migration output differs from the current snapshot (`email` nullable vs non-null, for example). An authorized future schema change requires a read-only inventory of live DDL and data first.
5. The migration scripts have no demonstrated idempotent rerun contract: the two earlier migrations use unconditional `ALTER TABLE`; the reservation/scope migration also unconditionally alters `users_admin` and remaps role data. Never “retry” them to resolve an application problem.
6. Preserve role/location scoping and state transition predicates at the SQL/model layer. In particular, keep writes conditional on current status and keep Faculty Admin reservation access constrained to the DB-verified assigned location.
7. Active reservation uniqueness by owner or plate and capacity are checked in application queries, not backed by a unique/constraint definition. Preserve the existing transaction/locking behavior; do not claim the schema alone guarantees these invariants.
8. Password columns contain hashes, not plaintext. Do not replace stored hashes or seed/reset accounts during migration.

## Test Results

- Command/check: PHP PDO read-only probe (`SELECT 1`, `SHOW TABLES`, `SHOW COLUMNS`, `information_schema.KEY_COLUMN_USAGE`), plus static inspection of `database/*.sql`, `config/database.php`, application PHP, and artifact Mermaid attributes.
- Passed: 3 (MySQL connection and `SELECT 1`; six live tables/columns and two foreign keys match the inspected schema; Mermaid check found six entities and zero malformed attribute lines).
- Failed: 0.
- Skipped: no schema/data mutation tests; migrations and seed scripts were deliberately not run.
- No SQL script or migration was executed.
