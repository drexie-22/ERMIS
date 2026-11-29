# ERMIS Registrar and Enrollment Coordinator revision

Latest correction: [BATCH_LAYOUT_RESTORATION_REPORT.md](BATCH_LAYOUT_RESTORATION_REPORT.md) documents restoration of the original pre-change list/profile layout while preserving historical retrieval. It supersedes the later batch revision's UI additions.

The subsequent Student Lists / Student Profile batch-state revision is documented in [BATCH_ACADEMIC_STATE_REPORT.md](BATCH_ACADEMIC_STATE_REPORT.md), covering course-specific lists, profile rosters, individual history/grades and profile exports.

Implemented and verified on October 7, 2026.

## Files changed

- `classes/AcademicHistory.php` (new): shared academic-year options and historical student-list queries.
- `classes/StudentId.php` (new): shared permanent ID allocation and advisory locking.
- `classes/Master.php`: automatic staff-created IDs, permanent-ID protection, duplicate identity checks, transactional initial snapshots, protected existing academic snapshots, duplicate-period prevention and preserved progression outcomes.
- `classes/Ajax.php`: enrollment approval uses the shared allocator and creates missing semester snapshots without rewriting existing history.
- `admin/students/index.php`, `studentPerEntry.php`, `manage_student.php`: batch selection, historical academic fields and read-only ID input.
- `admin/report/report_data.php`, `register_context.php`: synchronized report batches, historical standing, imported subject-only records, historical program/year filters and removal of administrator signatory data.
- `admin/report/promotional_report.php`, `enrollment_report.php`: numbered subject headers and two remaining signatures in screen and print layouts.
- `admin/report/register_workbook.php`, `register_excel.php`: formatted XLSX using the same selected rows and subject matrix as the screen.
- `dist/css/register-report.css`: compact readable columns with horizontal scrolling.
- `tests/AcademicHistoryRevisionTest.php` (new), `RegisterReportsTest.php`, `EnrollmentFormValidationTest.php`, `CourseYearWorkflowTest.php`: historical fixtures, both roles, permanent IDs, approval snapshots, exports and preservation checks. Existing form tests now supply required fields and isolate new snapshot writes in temporary tables.

## Database use and safety

No schema migration or persistent data backfill was performed. Existing IDs, academic histories, enrollment records and grades were retained. No staff accounts were altered by this revision.

The implementation reuses `student_list`, `academic_history`, `acad_info`, `student_progression`, `enrollment_requests`, `subject_for_report`, `subjects_history`, `subject_list` and `course_list`. School and signatory presentation uses the existing `school_info`, `academic_year_personnel`, `employee_list`, `users` and system settings. Approval continues using its existing request-subject, notification, portal activation and audit mechanisms.

Batch options for Student Lists, Promotional Report and Enrollment Report share a normalized union of configured academic years, academic histories, enrollment ledgers, enrollment requests and progression records. Whitespace variants such as `2024 - 2025` are equivalent to `2024-2025`. All stored batches remain selectable even when a particular course/semester has no rows. The unrelated Student Profile cohort selector retains its previous source.

Historical course, year level and standing come from the selected period. The list uses one identity per academic year, selecting the latest semester snapshot within that year. Reports select the requested semester. Academic history takes precedence over subject snapshots; imported subject-only periods remain reportable. Missing historical program/year/status is not filled from the current student master. Completed progression targets use their historical destination standing. Reading a historical batch never changes the master record or snapshots.

Existing snapshots retain their identity, period, course and year level. Historical standing/status edits and duplicate period inserts are rejected. Progression inserts a new period snapshot and preserves processed outcomes on repeat runs.

## Permanent student IDs

The existing approved rule is entry academic-year prefix plus a minimum five-digit sequence, for example `2024-00031`. Staff creation uses the configured current academic year. Portal approval continues assigning an ID only when a new portal applicant has no permanent number. The per-entry-year numbering rule is preserved rather than replaced with a different sequence policy.

The allocator finds the highest numeric suffix among all matching existing student records, including archived records, checks that the candidate is unassigned and holds the same MySQL named year lock across allocation and insertion/approval commit. Locking reads avoid stale transaction snapshots. A crafted manual number is ignored on creation and cannot replace an existing permanent number. Matching first name, last name and birth date routes the user to the existing student instead of creating another identity.

## Report/export presentation

Both official reports retain Prepared by and Checked by; the School Administrator block and its empty space are removed. Subject labels are dynamically numbered. Screen columns use compact content widths; wide reports scroll. The existing print bands repeat identity and split subjects across readable landscape pages.

XLSX retains the school logo when the configured image exists, school/contact metadata, report title, selected course/year/semester, all table cells, numbered subject headers, borders, emphasis, alignment, compact widths, wrapped descriptive fields, content-dependent row heights, two aligned signature blocks, margins, repeating headers and page numbering. Wide workbooks print across pages rather than forcing every column into unreadably small text. Exports use the same selected-period query and matrix as the screen.

## Verification

- PHP syntax checks passed for all changed/new PHP files.
- `AcademicHistoryRevisionTest.php`: 284 isolated checks for `2024-00001`, 1st Year in 2024-2025 and 2nd Year in 2025-2026, returning to the older batch, both role views, report/workbook agreement, subject headers, shared batches, snapshot-only records, missing-history handling, duplicate-period prevention, repeat progression, automatic IDs and concurrency lock exclusion.
- `RegisterReportsTest.php`: 6,040 real HTTP report/export/preservation checks across both roles, 2024-2025/2025-2026/2026-2027, both semesters and year filters. Existing academic data hashes remained unchanged. Coordinator Promotional Report access and export restrictions remained enforced.
- `EnrollmentFormValidationTest.php`: 112 capitalization, mobile/address validation, staff creation/update, routing and persistence checks.
- `CourseYearWorkflowTest.php`: 46 checks including real approval into temporary tables, shared ID allocation, enrollment subject ledger and academic snapshot creation.
- `EnrollmentWorkflowTest.php`: existing role/stage guards passed.
- Headless Microsoft Edge screenshots of Registrar Promotional Report and Coordinator Enrollment Report were visually inspected. The rendered Promotional Report generated six print bands with no administrator block. Edge successfully produced a 353,686-byte Enrollment Report PDF.

Tests that create academic fixtures use connection-local temporary tables. Temporary rendered HTML and helper scripts were deleted after inspection. Screenshots, PDF and the browser profile were moved into the operating system's temporary directory outside the web root.

## Remaining findings and limits

- Historical personal addresses and subject catalog descriptions are not independently stored in the existing academic snapshot schema. Reports retain the existing master-address/catalog presentation; historical academic fields use period records. Missing academic history is left unrecorded rather than guessed or backfilled.
- A separate, unchanged legacy `TransfereeGradeTest.php` failed at its hard-coded student fixture with `Only transferee evaluation grades may be edited.` Its grade-editing implementation was outside this revision and was not changed. Its transaction was rolled back.
- Local CLI PHP requires `-d extension=zip` to read XLSX during tests. The Apache XLSX downloads succeeded without a server configuration change.
- The existing admin front controller can send HTTP 200 with an `Access denied.` body after rendering layout; the direct export endpoint sends HTTP 403. No prohibited report data was rendered. Existing role permissions were preserved.

## Additional Student Details and Add Subjects revision (requirements 13–24)

Removed only the Promotional Report and Enrollment Report shortcuts from `admin/students/view_student.php`. The report modules and their permissions remain available through their existing navigation. Remaining Student Details actions wrap and align in a flex container. Historical details display the selected year's academic course/year/status without changing the master record. Add Subjects passes that batch into its modal.

Added `classes/StudentSubjectContext.php` and revised `admin/students/manage_subject_history.php`, `classes/Master.php` and `classes/PrerequisiteService.php`. The modal and assignment endpoints resolve the same server-side context: exact semester history first, then academic-year history or enrollment snapshots; the master is a fallback only for the configured current academic year. A missing historical snapshot never falls back to the current master. Semester aliases such as `1st Semester` and `First Semester` are equivalent.

Subject options come from `subject_list.course_id`, `year_level`, `semester` and `status`, joined to the existing course and academic history structures. The unrelated “Other Year Levels” group is removed. Changing semester fetches fresh filtered options from the server while retaining the selected academic year. Year level is resolved from history and cannot be changed to force a different curriculum through the form.

The backend independently validates program, year and semester, rejects unmet prerequisites and pending enrollment approval, and protects completed/closed academic periods. Already assigned enrollment or grade records for the same normalized year/semester are excluded. Student-row locking serializes concurrent additions; repeated submissions skip duplicates. New subjects use the existing enrollment ledger and ungraded subject-history insertion routine, with no section requirement. Existing grades, academic snapshots and permanent IDs are not rewritten. The related Auto-Enroll action uses the same resolver and validation rather than a separate all-semester/master-year path.

Historical prerequisite checks use the historical program and year standing. Future institutional grades cannot satisfy an earlier period's prerequisites. The existing prerequisite rules and freshman exception remain in use; period filtering is scoped to the new Student List context so other workflows keep their existing behavior.

No schema changes or persistent fixture records were needed. Additional files: `tests/StudentSubjectContextTest.php` and `tests/StudentSubjectsPagesTest.php`.

Validation passed:

- 64 isolated checks covering BSCS 1st/2nd Year, historical batch, BSHM and BSCrim exclusion, semester aliases/filtering, inactive subjects, disabled prerequisites/standing, prior approved versus future grades, forged POST rejection, duplicate submissions, pending versus approved enrollment, closed terms, program transfer, Auto-Enroll, both roles and unchanged histories/IDs.
- 16 live HTTP checks for Student Details and semester-specific Add Subjects responses under Registrar and Enrollment Coordinator sessions, including removed shortcuts and retained student actions.
- All seven changed/new PHP files passed syntax checks.
- Previous history/ID checks (284), enrollment approval/course-year checks (46), staff form checks (112) and enrollment role/stage guards still passed.

The curriculum catalog has no academic-year offering/version field. This revision uses its existing program/year/semester relationships together with the student's selected-year snapshot; no redundant offering table or guessed historical curriculum version was introduced.
