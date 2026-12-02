## [t2] Document existing MySQL schema/query contracts
- Codebase/domain discoveries: one MySQL database accessed directly with PDO; live read-only metadata confirmed six tables and two location foreign keys; reservation ownership uses a polymorphic `(user_type,user_ref)` with no FK. Faculty Admin checks must scope to its DB-verified assigned location.
- Wrong assumptions and corrections: the newest schema snapshot is not the same as every historical install; the older profile migration allows nullable email, and migrations contain unconditional ALTER/data remapping.
- Debugging dead-ends and what actually worked: `database/` contained no SQL files at initial shallow inspection, but recursive enumeration found the schema plus three migration scripts; inspect recursively before concluding schema is absent.
- Techniques/patterns worth reusing for future tasks: use current schema for entity/constraint inventory, migration files for historical differences, and PHP SQL call sites for behavioral contracts; never run DB scripts during a no-data-change rewrite.
- Learnings consumed: (none)
