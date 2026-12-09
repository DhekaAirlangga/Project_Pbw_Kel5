# CI4 View Routing and Public Assets

Keep migrated server-rendered PARKIRKU templates under `app/Views/<area>/`, reference browser files through `base_url('assets/...')`, and use named CI4 URL helpers for canonical links and form actions. Verify the exact view name against the controller render call.

## What Happened
For Project_Pbw_Kel5 task t8, existing CSS and images were copied byte-for-byte into `public/assets/` without replacing destination files. Native CI4 views retained the legacy form field names, used `csrf_field()`, and added the existing role-specific `csrf_token` fields required by parking and manager operations. The member template was aligned to the controller's `member/dashboard` view name after checking the backend render call.

## Takeaway
Agree on exact CI4 view names and controller data keys with the backend owner before wiring routes. Verify runtime rendering after route/controller changes; PHP syntax lint alone cannot detect missing session APIs or a wrong view name.

## History
- 2026-12-03 (Project_Pbw_Kel5/t8): initial
