# Coordinator Regular / Irregular investigation

Subsequent Dashboard revision: population counts now include current-year academic
snapshots and progressed students. See [Dashboard population report](COORDINATOR_DASHBOARD_POPULATION_REPORT.md).
The Dashboard query described below records the source at the time of this
investigation; its Regular definition remains admission type. Historical batch
standing and the data audit were not changed by the later Dashboard revision.

## Where Irregular came from

The observed batch labels come directly from **`academic_history.status = 2`**.
They are not caused by a failed JOIN, NULL default, approval-status alias, or a
subject-count calculation. In ERMIS's status form and badge mapping, `1` means
Regular and `2` means Irregular.

The three displays have different sources:

| Display | Source and condition | Meaning |
|---|---|---|
| Coordinator Dashboard Regular | `enrollment_requests.student_type`, falling back to `student_list.student_type`; approved requests in the configured academic year and semester; distinct student IDs | Regular admission type, distinct from transferee |
| All Students Status | `student_list.status` | Current master academic standing |
| Course + Batch Status | Exact period's `academic_history.status` | Stored historical academic standing |

The Dashboard count is **24** in `2025-2026 / First Semester`. All 24 counted
students currently have master academic status `1`, but the Dashboard does not
test that column. A regular-type applicant can have Irregular academic standing.
The Dashboard was not modified, as requested. Its Regular card should not be
interpreted as a historical Regular-academic-status count.

## Actual database evidence, before production code changes

Inspected `sis_db`: master rows, academic history, enrollment requests, enrolled
subjects, grade approval statuses, progression, and the schema's status/type
columns. No other period-specific Regular/Irregular field was found.

| Student number | Master status | 2024-2025 status / level | 2025-2026 status / level | Request / type |
|---|---|---|---|---|
| 2024-00001, Mark John Santos | 1 Regular | 2 Irregular / 1st Year | 2 Irregular / 2nd Year | Approved / regular |
| 2024-00002, Angela Marie Reyes | 1 Regular | 2 Irregular / 1st Year | 2 Irregular / 2nd Year | Approved / regular |
| 2024-00003, Joshua Miguel Cruz | 1 Regular | 2 Irregular / 1st Year | 2 Irregular / 2nd Year | Approved / regular |
| 2024-00004 | 1 Regular | 2 Irregular / 1st Year | 2 Irregular / 2nd Year | Approved / regular |
| 2024-00007 | 1 Regular | 2 Irregular / 1st Year | 1 Regular / 2nd Year | Approved / regular |
| 2024-00009 | 4 Transferred-in | 4 Transferred-in / 1st Year | 4 Transferred-in / 2nd Year | Approved / transferee |
| 2024-00010 | 4 Transferred-in | 4 Transferred-in / 1st Year | 4 Transferred-in / 2nd Year | Approved / transferee |

For each of the first three BSCS students, enrolled-subject counts are 10 and 9
for the two semesters of 2024-2025, and 7 and 7 for 2025-2026. The corresponding
grade records are approved. Batch standing is not recalculated from those counts
or grades. Passed/approved subjects alone cannot establish an undocumented rule
for historical Regular standing.

All courses combined, First Semester snapshot retrieval returns:

- 2024-2025: 24 Irregular, 6 Transferred-in.
- 2025-2026: 1 Regular, 23 Irregular, 6 Transferred-in, plus 1 legacy
  subject-only record with Not recorded standing.
- The standard course/level filters display 30 records in each year; the additional
  legacy record has a different level and is not in those standard-level rosters.

BSCS specifically has 8 Irregular and 2 Transferred-in records in 2024-2025;
2025-2026 has 1 Regular, 7 Irregular and 2 Transferred-in history records.
The master table has 24 Regular and 7 Transferred-in students. There is no current
master Irregular student; the historical data does contain Irregular records.

The full read-only audit, including the exact 24 Dashboard student numbers,
individual period records and status-column inventory, is
[`ACADEMIC_STATUS_DIAGNOSTIC.json`](ACADEMIC_STATUS_DIAGNOSTIC.json).
It can be refreshed with `php tests/AcademicStatusDiagnostic.php --save`.

## Retrieval and rendering trace

- `admin/home.php`: `$dashboardBase` joins request student IDs to master database
  IDs and filters `er.academic_year` / `er.semester`. `$dashboardRegular` adds
  `er.status='Approved'` and
  `COALESCE(NULLIF(er.student_type,''),st.student_type,'regular')='regular'`.
  This regular fallback concerns admission type; it never sets academic standing.
- `admin/students/index.php`: selects master students and calls
  `getStatusBadge($row['status'])`.
- `admin/students/studentperyear.php`: obtains the selected-period roster from
  `StudentAcademicProfile::selection`; maps `sl_status` to `now_status`; renders
  `getStatusBadge((string)$row['now_status'])`, or Not recorded for NULL.
- `classes/AcademicHistory.php`: explicitly selects `ah.status AS sl_status` and
  `ah.status AS ah_status`, joins `st.id=ah.student_id`, restricts normalized
  `ah.school_year` and selected semester, and deterministically selects the
  matching history record. Course and year filters operate on that snapshot.
  Enrollment request status cannot overwrite either explicit status alias.
- If only the historical subject ledger exists, the fallback returns NULL
  standing. It does not infer Irregular or substitute current master status.
- `admin/students/status_view.php`: numeric `2` renders the Irregular badge.

No retrieval or UI modification was warranted by the stored values. Course,
level, period selection, layout, columns, buttons, CSS and Student Profile remain
unchanged.

## Reproducible approval bug fixed

`classes/Ajax.php::approve_enrollment()` previously assigned:

```php
$studentStanding = $request['student_type'] === EnrollmentWorkflow::TRANSFEREE ? 4 : 1;
```

This changed an existing Irregular student's master status to Regular merely
because their admission type was regular. Existing history rows were preserved,
so this path could produce the exact master-versus-history disagreement observed.
It could also incorrectly write Regular into a new period snapshot.

Added explicit `st.status AS master_academic_status` to the locked approval
request query. Approval now preserves established master academic standing and
uses that standing for new snapshots. The existing first-approval transition for
New students remains Regular for a new regular applicant and Transferred-in for
a new transferee. Both regular-type and transferee-type students with established
Irregular standing retain it. Older history rows are never rewritten by this fix.

The regression test failed against the old code at "Approval preserves established
academic standing" and passes after the correction, for both staff roles.

This proves an application bug, **not the original author of the existing mock
history values**. Current requests are already approved and carry Mock enrollment
remarks. Their original seeding script was not found in the workspace, and there
are no relevant Students/Enrollment/Progression activity records to establish
whether those historical Irregular values were deliberate or erroneous.
New Student creation, manual academic editing and progression also write standing,
but no unconditional Irregular fallback was found in those writers.

## Existing data correction remains unresolved

No existing statuses were updated. Current master status, request Approved, and
admission type regular do not prove that a student was Regular in both past years.
The existing historical rows are the only recorded period-specific academic
authority available. Overwriting them from today's master would erase potentially
legitimate changes, including the recorded change for student 2024-00007.

A clarification was requested for the authoritative period-specific records or
intended statuses for 2024-2025 and 2025-2026. Once supplied, any correction must
target only the verified student/year/semester rows, preserve verified Irregular
records and missing-data indicators, and retain before/after values for review.
No mass-update SQL or speculative migration was created.

## Files and verification

Production change: `classes/Ajax.php` only. Diagnostic/test/report additions or
updates: `tests/AcademicStatusDiagnostic.php`, `tests/AcademicStatusViewsTest.php`,
`tests/CourseYearWorkflowTest.php`, and the two documents in this folder.

Passed:

- 189 live Coordinator Dashboard / All Students / course-batch checks. Each batch
  badge was compared against an independent exact-period history query; the 24
  Dashboard IDs were reconciled with master list rows. Historical year levels,
  seven-column tables and real data hashes remain unchanged.
- 63 course/year workflow checks, including actual approval of deliberately
  Irregular fixtures by Registrar and Coordinator, unchanged older history, new
  Irregular snapshots, new-applicant defaults, and transferee Irregular standing.
- 966 historical profile/list checks, including legitimate differing semester
  standing and missing-history behavior in connection-local fixtures.
- 141 existing layout-restoration regression checks.
- 64 subject-context checks and enrollment role/stage guard tests.
- PHP syntax validation for the production change.

The separate `EnrollmentStatisticsReportTest.php` could not complete because this
database has no existing pending transferee fixture, which that older test
requires. It stopped with "No existing pending transferee available for workflow
regression." The new isolated approval fixtures cover the affected approval paths.

Successful mutation tests use connection-local temporary tables. Read-only HTTP
tests verify real table hashes. No real student, academic history, enrollment,
subject, grade or progression row was changed by this investigation.
