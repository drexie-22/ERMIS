# Registrar grading workflow revision

## Result

Registrar opens a period and sets its window → assigned Faculty saves/submits that period → Registrar approves that period. Prelim, Midterm, and Final are independent. Earlier approvals survive later-period edits/submissions. The automatically calculated Final Grade has no entry, submission, restriction toggle, or separate approval action.

## Prelim root causes and fixes

The live database has expired Prelim/Midterm/Final deadlines for active AY 2026–2027, First Semester (Prelim deadline ID 31 ended September 7). All three restriction flags are currently closed. See `REGISTRAR_GRADING_SCHEMA_AUDIT.json`; this read-only audit includes column definitions, deadlines, flags, and approval-state counts.

Previously, opening Prelim against an expired deadline immediately triggered automatic closure and progression. Saving a replacement deadline did not reactivate its already-closed restriction flag. The deadline form also chose its period from the current open period and made that choice read-only; when all periods were closed it submitted no selected period. Thus reopening and replacing the window could leave Prelim unavailable.

Additional display defects: dashboard polling checked `/admin/home.php` even though the real route is `/admin/?page=home`; the Faculty editor retained its initially captured restriction flags; its initial banner combined all three deadlines, allowing missing future deadlines to hide a valid Prelim window.

Changes:

- A Registrar deadline save for the active academic year/semester reactivates only its selected period when the window is current or upcoming. Historical deadline saves leave active flags alone. Opening an expired window returns an actionable error rather than false success followed by reversal.
- The deadline form offers the three actual periods, including when all are closed. Existing deadlines cannot be reassigned silently to another year, semester, or period; edits operate on one period.
- Partial restriction requests update supplied fields only; changing Prelim does not reset Final. The unused legacy `finalgrade` column is retained but no longer controlled by the form or save handler.
- Evaluation processes each period independently. Expired enabled periods close and advance Prelim → Midterm → Final under the existing automatic rule. An upcoming/missing Prelim window does not block an independently open Final window. The next period still requires a valid deadline before Faculty submission is allowed.
- Dashboard polling now detects the actual grading markup. Dashboard modal saves update badges immediately without a reload; normal polling picks up changes from another session. Badge styles are preserved.
- Faculty live polling refreshes restriction values; missing deadlines lock entry. Countdown remains anchored to the server's absolute timestamps. Expiry is consistently closed at the deadline itself.

## Approval and schema

No schema migration or production data correction was required. `subjects_history` already contains:

- `prelim_verification_status`, `midterm_verification_status`, `finals_verification_status`: `pending`, `submitted`, `verified`.
- Separate period submitter fields.
- Student, subject, academic year, and semester identifiers on the same record.
- Legacy aggregate release fields `final_approval_status`, `final_approved_by`, `final_approved_at`, `verification_status`.

The existing per-period `verified` state means Registrar-approved and is displayed as **Approved**. No extra approval columns/table were added. The selected period must have a valid submitted grade; approval does not depend on other period values. Individual, subject/Faculty/year/semester/period bulk, and all-submitted bulk approval paths reuse those states.

Before: period verification followed by a separate aggregate Approve button, disabled until all three components were present and verified.

After: Approve Prelim / Approve Midterm / Approve Final buttons appear for their independently submitted periods in the existing Action column. The existing Status column shows each period's state. When all three periods are approved, the aggregate release fields are populated automatically for existing Evaluation/GWA/report consumers. This is a derived release state, not another approval step. The old `final_approve_grade` endpoint rejects manual aggregate approval.

Faculty server-side saves now require assignment ownership, the active year/semester, the changed period's open flag, its live deadline, and a pending period state. Submitted/approved Faculty periods are locked. Registrar corrections retain the existing privilege: changing a period resets that period only and withdraws aggregate release until the corrected period is submitted/approved again. Unchanged period assignments are omitted from UPDATE so a concurrent approval of another period cannot be rewritten from an older read.

## Calculated grade and GWA

`Final Grade = (prelim_grade + midterm_grade + initial_grade) / 3`, formatted to two decimals, only when all three valid values exist. `initial_grade` remains the Final **period** input. `final_grade_1` is displayed in an `<output>` element in the editor and is never posted as a grade input. Submitted manual `final_grade_1` values are ignored by the save handler.

The request's 1–5 examples and the existing 50–100 scale are both accepted for period grades. Example 1.75, 2.00, 1.50 computes 1.75; existing 80, 85, 90 computes 85.00. Percentage results still pass at 75; 1–5 results pass at 3 or below. Existing transferred-credit entry retains its separate percentage validation. Historical approved grades are not rewritten.

GWA source was not edited: `AcademicGwa`, the Evaluation pages, profile service, and report-data consumer remain unchanged. Semester and overall GWA retain `Σ(calculated released grade × units) / Σ(units)`; pending release remains excluded. Existing historical/profile tests still pass.

## Modified application files

| File | Change |
| --- | --- |
| `classes/Master.php` | Period state evaluation, window/restriction saving, Faculty save locks, independent submissions/approvals, automatic release, calculated-grade validation |
| `admin/deadline/manage_deadline.php` | Select an actual period even when closed; Registrar-only editor; immediate dashboard update |
| `admin/info/manage_grade_act.php` | Remove Final Grade toggle; Registrar-only editor; immediate dashboard update |
| `admin/home.php` | Remove calculated Final Grade Open/Closed badge |
| `build/js/dashboard-updates.js` | Actual-route live polling and original badge style updates |
| `admin/grade/update_grade.php` | Calculated output, period locks, corrected initial banner and live restriction refresh |
| `admin/grade/manage_grade.php` | Independent open-period submit buttons, explicit submitted period, live state updates, supported grade display |
| `admin/grade/admin_grade.php` | Per-period approval controls and statuses in existing columns |
| `admin/grade/for_verification.php` | Approval terminology and calculated display for supported grades |
| `admin/grade/status_view.php` | Period approved/pending-approval labels |

## Validation

- `RegistrarGradingWorkflowTest.php`: **82 checks passed**, actual handlers against connection-local temporary tables. Four students cover Prelim only, two periods, all periods, and no submission. Includes repeated evaluation/refresh behavior, opening replacement deadlines, automatic expiry/progression, partial controls, preserving Final while reopening Prelim, overlapping upcoming/open windows, approval retention, decimal and percentage calculation, bulk release, role/ownership/semester boundaries, historical window isolation, and actual rendered Registrar controls. Persistent table hashes stayed unchanged.
- `CourseYearWorkflowTest.php`: **64 checks passed**. Fixtures now provide valid open grade windows and use Final-period approval, followed by automatic release, instead of the removed aggregate approval action.
- `GradingPagesBrowserFixture.php`: **11 live HTTP/page/source checks passed** using a Registrar session. Three period controls, selectable deadline periods, absence of calculated-grade restriction/input, retained Final-period input, clean rendering, and GWA consumer source hashes.
- Edge headless: **16 browser checks passed** against the actual rendered editor and served dashboard JavaScript. Live response opens previously closed Prelim; other periods remain locked; submitted periods stay locked; closed/missing deadlines block entry; server countdown anchors and immediate Registrar badge updates work; incomplete/complete calculation and read-only output verified. Poll responses are simulated in the browser fixture, while actual handlers are exercised by the isolated database test.
- `AcademicGwaTest.php`: **all 7 scenarios passed**, including semester/overall unit weighting, decimal units, pending/missing exclusion, and empty result.
- `StudentAcademicProfileTest.php`: **966 checks passed**, including existing historical approved grades and both roles.
- `WarningRegressionTest.php`: passed under E_ALL.
- PHP syntax checks passed for all nine modified PHP application files; dashboard JavaScript syntax passed.

Two older, unrelated fixture-dependent tests did not complete and are not counted as passes: `TransfereeGradeTest.php` assumes student ID 115, which is absent in the current database; `EvaluationFormTest.php` divides by zero in its existing fixture's per-block unit calculation at line 101. No changes were made to those unrelated tests or their application code. The passing isolated grading, GWA, and historical-profile tests provide the relevant regression coverage.

Application grades, deadlines, academic history, and schema were not altered by these workflow fixtures. The current production deadlines remain expired/closed until the Registrar chooses a new intended submission window; the fix does not invent a live academic schedule.
