# Registrar approval routes and pending badge

## Exact causes

### Grades View approval error

`admin/grade/admin_grade.php` renders `.period_approve_grade` buttons with the `subjects_history` primary key in `data-id` and the selected Prelim/Midterm/Final period in `data-period`. The click handler passes both values through `_conf()` to `approve_period_grade($id, $period)`.

That function posted to `classes/Master.php?f=approve_grade`, but its AJAX payload contained only `{id: $id}`. The backend's `Master::approve_grade()` requires a valid period; without it, the response is `status: failed`, `msg: Invalid grade verification request.` The isolated integration test reproduces this exact error.

For Verification worked because `admin/grade/for_verification.php` already posted `{id: $id, period: $period}` to the same endpoint. Grades View now sends those same parameters. Both use HTTP POST, expect JSON, and reload the page after success. No second approval implementation was created.

The grade ID identifies one exact `subjects_history` row, which contains student ID, subject ID, academic year and semester. The chosen period selects the corresponding grade and status column. Those context fields are not separate single-approval request parameters. The existing handler checks Registrar role, record existence, submitted period status and valid numeric period grade. There was no per-handler CSRF token check in either single-approval path; this revision preserves the existing authorization mechanism.

### Persistent sidebar badge

`admin/inc/navigation.php` calculated `$pending_verification` using:

```sql
SELECT COUNT(*) AS cnt FROM subjects_history
WHERE verification_status = 'verified'
```

This legacy aggregate status is set when Faculty submits and can remain `verified` after an individual period is approved. It therefore counted processed rows and counted rows rather than pending periods.

The query now matches the existing For Verification header count:

```sql
SELECT COALESCE(SUM(
  (prelim_verification_status = 'submitted') +
  (midterm_verification_status = 'submitted') +
  (finals_verification_status = 'submitted')
), 0) AS cnt FROM subjects_history
```

Only submitted periods contribute. The per-period `verified` value means Approved, and contributes zero. Draft/not-submitted periods and processed periods also contribute zero. Three submitted periods on one row count as three verification items, matching the list's separate period entries.

Both approval pages already call `location.reload()` on success. That normal refresh now recomputes the correct sidebar count and removes approved periods from the pending list. The sidebar badge disappears at zero; the existing list header displays `0 pending`. No logout/login is required.

## Shared state, safety and audit

Both buttons use `Master::approve_grade()`. Approval changes only the selected status from `submitted` to `verified`; it does not require other period grades or a calculated Final Grade. The existing `_release_approved_periods()` automatically calculates/releases Final Grade when all three periods are approved. Its formula and approval behavior were not changed.

An already-verified period returns a clear success/already-verified result before updates, logs or notifications. The conditional UPDATE now also checks affected rows, so a concurrent request that loses the update does not create another approval log or notification. If the row changed to a state other than verified, it returns a reopen-record error rather than suppress that conflict.

The existing single-approval audit event now includes grade-row ID, student ID, subject ID, selected period, academic year and semester. Registrar identity and timestamp continue to use the existing logging mechanism. Both routes create the same event.

## Files changed

- `admin/grade/admin_grade.php`: include the selected period in the existing AJAX request.
- `admin/inc/navigation.php`: count pending submitted periods instead of legacy overall verification status.
- `classes/Master.php`: guard duplicate effects after conditional update and enrich existing audit context.
- `tests/GradeApprovalRequestsTest.js`: execute the actual approval JavaScript functions from both pages and capture their request parameters.
- `tests/GradeApprovalSynchronizationTest.php`: backend and actual rendered sidebar/list/student-view integration against temporary database tables.
- This report.

No layout, table, badge style, navigation structure, grade formula, manual Final Grade field, bulk approval implementation or unrelated grading functionality was changed. No migration or live-grade backfill is required.

## Verification

- **50 JavaScript checks:** both actual page functions send the same endpoint, POST method, exact ID and selected period for Prelim, Midterm and Final; successful approval reloads, and failed responses display their error without reloading.
- **56 synchronization checks:** pending Student A Prelim plus Student B Midterm counts two; already-approved Student C contributes zero. A approved through the For Verification payload reduces the rendered count/list to one and appears Approved in Grades View. B approved through the Grades View payload reduces both to zero. Future periods remain untouched. Three submitted periods then reduce the badge and list 3 → 2 → 1 → 0 through alternating routes. Repeats add no log or notification. All three approvals release the unchanged calculated result `85.00`; blank Final cannot be approved and non-Registrar roles are denied.
- **85 existing Registrar grading workflow checks:** actual Faculty submission, independent period approval, decimal/percentage grades, calculated results, bulk paths, deadlines and rendering passed.
- E_ALL warning regression checks and PHP lint for all three application files passed.

Database writes were confined to connection-local temporary tables. Hash checks confirmed persistent grades, students, subject enrollments, curriculum, users, audit records and notifications stayed unchanged.

Run the new request test before the integration test because it writes the captured payload fixture:

```powershell
node tests/GradeApprovalRequestsTest.js
C:\xampp\php\php.exe tests/GradeApprovalSynchronizationTest.php
C:\xampp\php\php.exe tests/RegistrarGradingWorkflowTest.php
```
