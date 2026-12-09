# Existing Project Structure

## Classification

Full-stack server-rendered PHP web application: PHP serves both request handling and HTML, with static CSS/JS and MySQL persistence. This is a single application, not a multi-package monorepo.

## Top-Level Modules

The supplied project profile records 3,662 LOC and PHP as its language. `grouping_needed: false`; no topology/fanout artifact is present.

| Directory/file | Existing responsibility |
|---|---|
| `index.php` | 427-line public landing page and session-aware dashboard navigation. |
| `auth/` | Civitas, Mitra, and admin login/registration pages, POST handling, logout; each page mixes controller logic and HTML. |
| `dashboard/` | Faculty admin, Manager, reports; Civitas and Mitra wrappers include a shared 729-line member page. |
| `actions/` | Parking operation POST handler and compatibility redirects for old vehicle entry/exit. |
| `tools/` | PHP session-role helpers, PDO-era database/parking helpers, domain functions, demo script. |
| `classes/` | `Kendaraan` value-like object. |
| `config/` | PDO/MySQL connection and `.env` loading. |
| `database/` | Base SQL schema and sequential SQL migrations. |
| `assets/` | Stylesheets, logos, hero images, profile photos. |
| `Dokumentasi/`, `screenshots/` | Project documentation and captured UI evidence, not runtime modules. |

## Current Layers and Coupling

There is no formal controller/model/view split. Public entry points are PHP scripts in the project root and directories. Each script reads `$_GET`/`$_POST`/`$_SESSION`, queries PDO directly, mutates sessions, chooses a redirect and/or renders HTML. `tools/parking.php` and `tools/functions.php` provide reused query/domain helpers; `tools/session.php` owns role-context switching. The two member dashboard wrappers select a role and include one shared file containing request processing, queries and HTML. Admin role authorization and faculty scoping are implemented in page/handler code rather than a framework middleware layer.

## Runtime Entry Points

- HTTP landing page: `index.php`.
- Auth GET/POST pages: `auth/login_civitas.php`, `auth/login_mitra.php`, `auth/login_admin.php`.
- Dashboard GET/POST pages: `dashboard/dashboard_civitas.php`, `dashboard/dashboard_mitra.php`, `dashboard/dashboard_admin.php`, `dashboard/dashboard_manager.php`, `dashboard/laporan.php`.
- POST actions: `actions/parking_operations.php`; `actions/proses.php` and `actions/keluar.php` now emit flash errors and redirect to the relevant dashboard/home.
- Demo GET page: `tools/tes_functions.php`.
- DB configuration: `config/database.php` reads `.env` and creates a PDO MySQL connection.
- No Composer manifest, CI4 routing configuration, `app/`, `public/`, or CI4 front controller exists in the inspected worktree.

## Major Functional Areas

Public information/home; Civitas and Mitra auth/profile/member pass/reservation/history; faculty-admin reservation intake and parking start/finish; Manager location/capacity/faculty-admin management; reports; shared parking calculations and role-session state.

## Upstream Artifacts Consumed

none — no dependency artifacts provided

## Evidence Mapping

none — no dependency artifacts provided
