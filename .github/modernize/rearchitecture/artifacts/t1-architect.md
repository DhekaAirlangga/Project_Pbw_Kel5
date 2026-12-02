# t1 — PARKIRKU CI4 Architecture Analysis

## Summary

This is the implementation index for the CI4 migration blueprint. The source is a server-rendered PHP/PDO application with mixed request handling, SQL, session mutation, and HTML in the same scripts. Migrate behavior into native CI4 controllers, models/services, views, routes, and `public/`; do not include or execute the legacy PHP handlers from CI4.

## Deliverables

- [architecture_index.md](./architecture_index.md) — target layering, route compatibility map, implementation guide, and design invariants.
- [project-structure.md](./project-structure.md) — current code organization and runtime entry points.
- [tech-stack.md](./tech-stack.md) — observed stack and environment constraints.
- [data-model.md](./data-model.md) — existing MySQL entities and no-schema-change contract.
- [unit_graph.yaml](./unit_graph.yaml) — externally triggerable source units and shared references.
- [migration_boundary.yaml](./migration_boundary.yaml) — files that require a native CI4 implementation vs preserved assets/data.
- [wire_contracts.yaml](./wire_contracts.yaml) — path, SQL, session, transaction, and response contracts.
- [shared_modules.yaml](./shared_modules.yaml) — common source responsibilities and field whitelist.
- [cross_unit_state.yaml](./cross_unit_state.yaml) — role-session and redirect/flash flows.
- [`units/home/`](./units/home/) — [behavior](./units/home/behavior.yaml), [bindings](./units/home/bindings.yaml), [split candidates](./units/home/unit_decomposition.yaml).
- [`units/civitas-auth/`](./units/civitas-auth/) — [behavior](./units/civitas-auth/behavior.yaml), [bindings](./units/civitas-auth/bindings.yaml), [split candidates](./units/civitas-auth/unit_decomposition.yaml).
- [`units/mitra-auth/`](./units/mitra-auth/) — [behavior](./units/mitra-auth/behavior.yaml), [bindings](./units/mitra-auth/bindings.yaml), [split candidates](./units/mitra-auth/unit_decomposition.yaml).
- [`units/admin-auth/`](./units/admin-auth/) — [behavior](./units/admin-auth/behavior.yaml), [bindings](./units/admin-auth/bindings.yaml), [split candidates](./units/admin-auth/unit_decomposition.yaml).
- [`units/logout/`](./units/logout/) — [behavior](./units/logout/behavior.yaml), [bindings](./units/logout/bindings.yaml), [split candidates](./units/logout/unit_decomposition.yaml).
- [`units/civitas-dashboard/`](./units/civitas-dashboard/) — [behavior](./units/civitas-dashboard/behavior.yaml), [bindings](./units/civitas-dashboard/bindings.yaml), [split candidates](./units/civitas-dashboard/unit_decomposition.yaml).
- [`units/mitra-dashboard/`](./units/mitra-dashboard/) — [behavior](./units/mitra-dashboard/behavior.yaml), [bindings](./units/mitra-dashboard/bindings.yaml), [split candidates](./units/mitra-dashboard/unit_decomposition.yaml).
- [`units/faculty-admin-dashboard/`](./units/faculty-admin-dashboard/) — [behavior](./units/faculty-admin-dashboard/behavior.yaml), [bindings](./units/faculty-admin-dashboard/bindings.yaml), [split candidates](./units/faculty-admin-dashboard/unit_decomposition.yaml).
- [`units/manager-dashboard/`](./units/manager-dashboard/) — [behavior](./units/manager-dashboard/behavior.yaml), [bindings](./units/manager-dashboard/bindings.yaml), [split candidates](./units/manager-dashboard/unit_decomposition.yaml).
- [`units/parking-report/`](./units/parking-report/) — [behavior](./units/parking-report/behavior.yaml), [bindings](./units/parking-report/bindings.yaml), [split candidates](./units/parking-report/unit_decomposition.yaml).
- [`units/parking-operation/`](./units/parking-operation/) — [behavior](./units/parking-operation/behavior.yaml), [bindings](./units/parking-operation/bindings.yaml), [split candidates](./units/parking-operation/unit_decomposition.yaml).
- [`units/legacy-entry-redirect/`](./units/legacy-entry-redirect/) — [behavior](./units/legacy-entry-redirect/behavior.yaml), [bindings](./units/legacy-entry-redirect/bindings.yaml), [split candidates](./units/legacy-entry-redirect/unit_decomposition.yaml).
- [`units/legacy-exit-redirect/`](./units/legacy-exit-redirect/) — [behavior](./units/legacy-exit-redirect/behavior.yaml), [bindings](./units/legacy-exit-redirect/bindings.yaml), [split candidates](./units/legacy-exit-redirect/unit_decomposition.yaml).
- [`units/function-demo/`](./units/function-demo/) — [behavior](./units/function-demo/behavior.yaml), [bindings](./units/function-demo/bindings.yaml), [split candidates](./units/function-demo/unit_decomposition.yaml).
- [`units/session-reset-utility/`](./units/session-reset-utility/) — [behavior](./units/session-reset-utility/behavior.yaml), [bindings](./units/session-reset-utility/bindings.yaml), [split candidates](./units/session-reset-utility/unit_decomposition.yaml).

## Current Worktree Evidence

The source analysis used the current worktree, including the uncommitted reservation, faculty-admin scope, profile, and per-role session changes. No source, configuration, image, or existing user change was edited by this analysis task. The source uses PHP native sessions, PDO, MySQL `NOW()`, transactions/row locks, and server-rendered HTML; see the linked files for evidence.

## Upstream Artifacts Consumed

none — no dependency artifacts provided

## Evidence Mapping

none — no dependency artifacts provided

## Verification

Architecture/source inspection only; no application code was changed. Structural checks passed: 15 graph units and 15 each of behavior/bindings/decomposition; 0 duplicate anchors; 116 source-location references in-range; 32 shared refs checked; no invalid shared fields, missing cross-unit unit names, `TBD` entries, or unit files over 200 lines. Build/runtime validation is downstream after the CI4 scaffold and implementation exist.
