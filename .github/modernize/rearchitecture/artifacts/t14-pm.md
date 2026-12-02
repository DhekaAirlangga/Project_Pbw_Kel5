# t14 — PARKIRKU Feature-Parity Assessment

## Verdict

**NOT READY FOR FULL FEATURE-PARITY SIGN-OFF.** The delivered CI4 application has positive public-route, legacy-route, invalid-authentication, role-context unit, and UI/asset evidence. However, the available evidence does not exercise the successful, authenticated write journeys that make up most P1 acceptance criteria. This is an evidence gap, not proof those features are missing.

No confirmed user-visible feature regression was established from the reviewed artifacts. Do not treat route registration, template existence, or source implementation claims as proof that authenticated flows work end to end.

## Upstream Artifacts Consumed

- `.github/modernize/rearchitecture/artifacts/t4-pm.md` — source inventory of S1–S11, REQ-001–REQ-014, legacy URL expectations, and success criteria.
- `.github/modernize/rearchitecture/artifacts/t13-tester.md` — focused runtime, PHPUnit, browser, MySQL, and explicit coverage-limit evidence.
- `.github/modernize/rearchitecture/artifacts/t7-backend-implementation.md` — implementation and smoke claims, including its stated limits on authenticated database workflows.
- `.github/modernize/rearchitecture/artifacts/t8-frontend.md` — views/assets and public-page/form evidence; visual and mutation test boundaries.
- `.github/modernize/rearchitecture/artifacts/t9-architect.md` — route conformance caveats relevant to legacy method semantics.
- `.github/modernize/rearchitecture/artifacts/t11-architect.md` — independent startup, route, syntax, and read-only MySQL evidence.

## Evidence Mapping

- `t4-pm.md#S1–S11` → each scenario is classified in the acceptance matrix below against t13/t7/t8 runtime evidence.
- `t4-pm.md#REQ-001–REQ-014` → each product requirement is classified in the requirement matrix below; untested criteria remain explicitly unverified rather than inferred from implementation presence.
- `t4-pm.md#Legacy URL and Entry-Point Inventory` → canonical/legacy URL status probes are credited where t13/t11 list them; POST semantics and query/filter preservation remain unproven where no request evidence is recorded.
- `t4-pm.md#SC-001–SC-005` → SC-001 and SC-003 are not fully demonstrated; SC-002 is partially demonstrated; SC-004 has read-only/no-change evidence but no before/after dataset comparison; SC-005 lacks a documented side-by-side visual review.
- `t13-tester.md#Runtime Verdict` and `#Known Gaps and Blockers` → 12 PHPUnit checks, 2 Playwright tests, 15 route outcomes, and read-only MySQL connectivity passed; authenticated write workflows are explicitly blocked for lack of an isolated database/rollback fixture.
- `t8-frontend.md#Test Results` → public views/forms/assets and blank Civitas registration validation were exercised; successful authenticated views and mutations were not.
- `t9-architect.md#Findings` → the legacy parking operation route is registered for GET as well as POST although GET is rejected by its handler; this falls short of the POST-only route contract and is recorded as a limited compatibility caveat.

## Acceptance Matrix

Status meanings: **Verified** = direct runtime/test evidence supports the stated behavior; **Partial** = a subset is evidenced, with important acceptance criteria untested; **Unverified** = no direct runtime evidence for the core behavior. Partial/unverified does not assert an implementation defect.

| Scenario | Status | Evidence and remaining gap |
|---|---|---|
| S1 Visitor browses the service | Partial | Landing, public auth pages, function demo, `beranda=1`, and legacy/public route outcomes were exercised. Authenticated home redirection and complete page-section/link parity were not established by the runtime report. |
| S2 Civitas registration and sign-in | Partial | Missing/invalid authentication and blank-form validation were tested. Successful registration, auto-login, duplicate handling, and a real Civitas dashboard session were not run. |
| S3 Mitra registration and sign-in | Partial | Invalid authentication/route availability were tested. Successful account creation, unique ID issuance, auto-login, and credential login were not run. |
| S4 Member dashboard and pass | Partial | Templates and role-specific UI are reported present; unauthenticated access redirects correctly. An authenticated dashboard refresh, digital pass contents, and member-specific displayed data were not exercised. |
| S5 Profile editing | Unverified | No successful or invalid profile-update/upload request was executed against an isolated fixture. |
| S6 Reservations, cancellation, capacity, and history | Unverified | The parking duration/rate calculation unit tests passed, but reservation lifecycle, capacity rejection, cancellation, expiry, member ownership, and displayed history were not runtime-tested. |
| S7 Faculty Admin parking operations and scope | Unverified | No authenticated start/finish operation or cross-faculty scope check was executed. |
| S8 Manager location and Admin management | Unverified | No authenticated Manager create/update/reassign/toggle workflow or occupancy safeguard was exercised. |
| S9 Reports | Partial | Unauthenticated report aliases redirect as expected and report templates are reported present. Authorized report data, filters, scoped summaries, and print output were not exercised. |
| S10 Separate role contexts and role-only logout | Partial | PHPUnit verifies role-context activation/isolation and clearing one role; protected-route denial is tested. Real multi-tab browser login, refresh, and role-specific logout with other tabs still authenticated were not run. |
| S11 State-changing request protection | Partial | Global CSRF presence and selected missing-token behavior are evidenced. Missing, invalid, and stale tokens were not tested across every state-changing flow with confirmation that no data changed. |

## Requirement Matrix

| Requirement | Status | Evidence / unresolved proof |
|---|---|---|
| REQ-001 Public entry | Partial | Public homepage and entry URLs respond; signed-in redirect behavior was not verified. |
| REQ-002 Civitas account | Partial | Invalid/missing authentication and empty-registration validation tested; successful create/login and duplicate/field-specific cases not tested. |
| REQ-003 Mitra account | Partial | Public route and invalid authentication tested; successful create/login, unique ID, and validation branches not tested. |
| REQ-004 Role-specific access | Partial | Unauthenticated protected-route denial and service-level role contexts tested; successful role login/dashboard/logout routing not tested end to end. |
| REQ-005 Member dashboard/pass | Unverified | No authenticated runtime page/content evidence. |
| REQ-006 Profile editing | Unverified | No profile update or upload runtime evidence. |
| REQ-007 Reservations and capacity | Unverified | Math tests do not establish reservation lifecycle, ownership, expiry, capacity, or failure behavior. |
| REQ-008 Member history | Unverified | No authenticated, data-backed history response was inspected. |
| REQ-009 Faculty operations and scope | Unverified | No authenticated operation or cross-location denial test. |
| REQ-010 Manager operations | Unverified | No authenticated create/update/reassign/toggle or safeguard test. |
| REQ-011 Reports | Partial | Unauthenticated redirect verified; scoped data, status filters, summaries, and print behavior unverified. |
| REQ-012 Sessions and request protection | Partial | Unit-level context isolation and selected CSRF checks pass; browser-tab and complete token-failure matrix unverified. |
| REQ-013 Migration/data parity | Partial | Setup/read-only probes and reports indicate no migrations or writes were run. No before/after record comparison was performed. |
| REQ-014 Legacy URLs | Partial | Public/auth/demo and protected aliases have expected status evidence. Legacy POST execution, report filter/query retention, and complete URL-method parity lack direct proof. The parking-operation alias also advertises GET although the handler rejects it. |

## Findings

- **10 HIGH — unresolved P1 evidence gaps:** successful authenticated registration/login and member display; profile write/upload; reservation/cancellation/history; Faculty Admin operations/scope; Manager operations; authorized report behavior; real browser multi-tab isolation; full CSRF failure/no-change matrix; full visual side-by-side screen review; complete legacy POST/query semantics and before/after data-preservation evidence. These gaps prevent a complete acceptance sign-off but do not prove those behaviors fail.
- **0 CRITICAL — confirmed failures:** no confirmed feature failure was demonstrated by the evidence reviewed.
- **Informational compatibility caveat:** the legacy parking-operation route accepts GET at route matching but the handler denies it; the inventory defines the operation as POST. This is recorded as a route-contract mismatch, not evidence of an unintended data change.
- Existing security finding about GET logout is tracked by `t12-security.md`; it is not reclassified here as a product-parity result.

## Follow-up Needed for Sign-Off

Use an approved isolated/rollback-capable MySQL fixture before exercising writes. Then capture observable success and rejection results for S2–S9 and S11, use a real browser with two or more role contexts for S10, verify report filter/query and print outcomes, compare all primary screens to the legacy reference, and record a safe before/after data-integrity check. Do not run these mutation checks on the live database without isolation.

## Validation Evidence Reviewed

- `composer test --no-interaction`: 12 passed, 0 failed, 0 skipped; 53 assertions (t13).
- Playwright: 2 passed, 0 failed; public/legacy entry and invalid Civitas login (t13).
- HTTP route smoke: 15 expected outcomes; read-only MySQL probe passed (t13).
- PHP syntax, Composer validation/dependency dry-run, routes, and prior public-page smoke passed (t11).
- No additional application writes, migrations, seeds, resets, or destructive database operations were performed for this assessment.

## Assessment Metadata

- Assessment start: `2026-12-02T21:50:35Z`
- Assessment end: `2026-12-02T21:51:57Z`
- Context files `context.md` and `decisions.md` were not present under `.github/modernize/rearchitecture/`; `board.md` was read only.
