# Student Progression: automatic subject enrollment

Progression now enrolls eligible subjects for the student's new program, year level, academic year and selected semester. An unmet prerequisite excludes its dependent subject while promotion and enrollment of other eligible subjects succeed. Registrar and Enrollment Coordinator use the same backend.

## Files changed for this revision

- `classes/Master.php`: progression evaluation, transactional enrollment, result counts and persisted subject diagnostics.
- `classes/ProgressionSubjectEnrollment.php`: shared, read-only curriculum selection, duplicate detection and prerequisite planning.
- `tests/ProgressionSubjectEnrollmentTest.php`: isolated progression and prerequisite tests for both roles.
- `tests/ProgressionExistingCurriculumTest.php`: isolated tests using the existing BSCS, BSHM and BSCrim curricula.
- `tests/FacultySubjectEligibilityTest.php`: isolate fixture ownership from changing live faculty assignments.
- `tests/FacultyManageStudentsPagesTest.php`: compare live candidates with current eligibility and ownership rather than assume ten unassigned students.
- This report and the two adjacent `PROGRESSION_*_TEST_RESULTS.json` evidence files.

No page layout, grading formula, grade approval implementation, student ID generator, dashboard counting, Faculty application code or report implementation was changed for this revision. No database migration is required.

## Progression and tables

Previously, progression created the academic snapshot and changed the master year level without enrolling subjects. Failed grades and next-year prerequisite violations could veto promotion.

The backend now retains structural eligibility checks, including excluded student statuses, archived students, final-year restrictions and already-processed target periods. Failed grades remain diagnostic information; subject-level prerequisite outcomes determine which subjects to enroll rather than veto promotion.

`course_list` resolves the student's program. Active `subject_list` rows supply curriculum subjects, prerequisites, year level and semester. `year_level` supplies progression levels, and `acad_info` verifies the registered target year. Selection is restricted to the student's program, next year level and normalized selected semester. The current subject schema contains no separate elective-selection groups; this change uses its existing curriculum assignments.

Within one transaction, progression locks student rows, creates the new `academic_history` snapshot, updates the current year level, and invokes the existing enrollment insertion helper for eligible subjects. This creates target-period `subject_for_report` enrollment rows and blank, pending `subjects_history` grading rows. Old subjects are not moved. An enrollment-write exception rolls back the entire transaction; an unmet prerequisite is a normal subject skip.

## Existing prerequisite rule reused

The planner calls the existing `PrerequisiteService::check()` with the target academic context. It does not introduce a progression-specific passing rule. Prerequisites resolve against subject IDs within the student's program, and multiple required prerequisites must all pass.

The existing checker accepts approved numeric final grades of at least 75 on its percentage scale, and uses its existing transferred-credit handling where applicable. A passing completed retake can satisfy a requirement. Failed, missing, incomplete and unapproved results do not pass. Grade history is limited to the target period or earlier; a future grade cannot satisfy the requirement. Enrollment alone, including enrollment created during this progression, does not count as completion.

This revision does not change grading scales or approval rules elsewhere in ERMIS.

## Duplicates, history and feedback

Before adding a subject, the planner checks both `subject_for_report` and `subjects_history` for the same student, subject ID, normalized academic year and semester. Existing enrollment-only or grading-only records are preserved without repair or overwrite. Student row locks serialize progression against enrollment workflows that use the same locks. Repeating an already-processed progression does not promote again or insert subjects.

The existing success message now includes enrolled, blocked and existing counts. Responses include per-student subject outcomes. `student_progression` retains blocked prerequisite details, and `user_actions` records enrolled subjects, existing subjects and skipped subjects with reasons. Details for a completed progression use its saved diagnostics.

Historical snapshots, enrollments, grades and permanent student IDs were verified unchanged. Tests use connection-local temporary tables; no production academic records were changed or backfilled. Previously processed progressions remain unchanged on repeat execution.

## Tests and enrolled subjects

`ProgressionSubjectEnrollmentTest.php` passed **358 checks** across Registrar and Enrollment Coordinator. Scenarios cover approved passing grades, failed prerequisites, missing prerequisites, unapproved grades, blank final grades, multiple prerequisites, passing retakes, future grades, enrollment without completion, another program's similarly named subject, existing target-period records, repeats, semester restrictions, unauthorized roles, historical preservation and injected transaction failure.

Synthetic curriculum subjects include Normal Core, Data Structures, Combined Requirements and Database Systems. With both prerequisites passed, all four enroll. With Programming 2 failed or missing, Data Structures and Combined Requirements are skipped, while Normal Core and eligible Database Systems enroll. With the second prerequisite failed, Combined Requirements and Database Systems are skipped, while Normal Core and Data Structures enroll. Existing target-period records remain unchanged.

`ProgressionExistingCurriculumTest.php` passed **74 checks** using copies of the real curriculum and temporary students with approved prior-year results:

| Program | Auto-enrolled subject codes | Skipped |
| --- | --- | --- |
| BSCS | OOP, PATHFit 3, Gen Elect 3, DLD, Hum 1, DSA, SE 1 | None |
| BSHM | THC 105, HPC 102, HPC 103, Elect 1, Hum 1, Gen Elect 3, PATHFit 3 | None |
| BSCrim | CDI 1, LEA 1, Crim 2, Hum 4, Soc Sci 2, Rizal, PATHFit 3 | LEA 2: no completed passing LEA 1 result |

Each program enrolled seven subjects. BSCrim's newly enrolled LEA 1 does not satisfy LEA 2 until completed and passed. Exact subject IDs and prerequisite outcomes are recorded in `PROGRESSION_EXISTING_CURRICULUM_TEST_RESULTS.json`; detailed role outcomes appear in `PROGRESSION_SUBJECT_ENROLLMENT_TEST_RESULTS.json`.

Regression checks passed: academic history (296), Coordinator population (101), subject context (64), course/year workflow (64), Registrar grading (85), Faculty eligibility (72), live Faculty pages (60), all seven GWA scenarios, and E_ALL warning checks. PHP syntax checks passed for the changed application files. Live Faculty assignments are accounted for in the updated test expectations; Faculty application behavior is unchanged by this revision.
