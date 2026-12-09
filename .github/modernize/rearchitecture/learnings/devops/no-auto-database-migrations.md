# No Automatic Database Migrations

For brownfield PARKIRKU setup, distinguish the application's required existing schema from any migration or database provisioning step.

## What Happened

In Project_Pbw_Kel5 task t9.1, the README described the historical reservation SQL while also saying users must apply the latest migration. The SQL includes `ALTER TABLE` and `UPDATE` operations on existing administrator data, so running it as routine app setup conflicts with the requirement to preserve the database.

## Takeaway

Document the expected schema as a prerequisite, label historical SQL as reference-only, and direct users to stop for a separately approved procedure if their database lacks required structures. Do not imply CI4 setup runs migrations or seeds data.

## History

- 2026-12-03 (Project_Pbw_Kel5/t9.1): initial
