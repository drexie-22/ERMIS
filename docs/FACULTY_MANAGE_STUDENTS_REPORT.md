# Faculty Manage Students eligibility correction

## Actual cause

The available list required an exact `subject_for_report` row and, in a second eligibility check, an Approved `enrollment_requests` row for the active academic year/semester. It never considered curriculum eligibility from `academic_history`. Progression had created valid 2026–2027 student snapshots without creating a new approved enrollment request for every progressed student, so all candidates were discarded. The eligibility check also joined the subject's program against the student's latest master course rather than the selected-year course.

This was **not** a mandatory-student-section filter in Manage Students: that service already did not require student sections. No student section assignment was reintroduced.

The read-only before/after audits show actual existing assignments for active AY **2026–2027, First Semester**:

| Faculty assignment | Existing subject | Program/year | Same-subject ledger students | Current-year approved requests | Available before | Available after |
| --- | --- | --- | ---: | ---: | ---: | ---: |
| 48 / 79 | Subject 45, Readings in Philippine History | BSCS, 3rd Year | 1 | 0 | 0 | 10 |
| 80 | Subject 42, Social Issues and Professional Practice | BSCS, 3rd Year | 1 | 0 | 0 | 10 |
| 78 | Subject 90, Law Enforcement Operations and Planning with Crime Mapping | BSCrim, 3rd Year | 1 | 0 | 0 | 10 |
| 28 | Subject 172, Reading in Philippine History | BSHM, 3rd Year | 0 | 0 | 0 | 10 |

These are the actual matching cohorts currently present, rather than an invented BSCS second-year cohort. Second-year matching and explicit lower-year enrollment are also covered by isolated tests. The BSHM count is verified through the service and copied-data tests; live HTTP page tests use active Faculty accounts for BSCS and BSCrim.

## Eligibility and queries

The existing Faculty assignment supplies the stable `subject_list.id`, course ID, catalog year, and catalog semester. The academic year comes from the active `acad_info` row, as in the existing page. The subject's semester controls retrieval; an unrelated active semester is no longer substituted for it. Semester aliases and academic-year spacing are normalized for comparisons.

The list resolves period-specific student course/year from the shared `AcademicHistory::students` reader with an exact semester. This reader chooses a deterministic academic snapshot and supports legacy subject-ledger snapshots. Master records provide names, student IDs, and archive flags; their latest course/year does not replace the academic snapshot.

Confirmed subject selections in **Approved** enrollment requests provide another legacy fallback when both history and ledger are absent. Their subject ID supplies the academic course/year, rather than guessing it from the latest master record. Pending/rejected selections alone do not establish eligibility.

For each candidate:

- Period course must match the subject's course through `course_list.id` and name mapping.
- The catalog subject must be active and the student must have an eligible academic standing and not be archived. Legacy enrollment-only records retain the existing standing guard where no period standing exists.
- Curriculum candidates must match the subject's catalog year exactly.
- An explicitly enrolled subject from `subject_for_report` or a confirmed Approved request can cover an irregular student legitimately taking a subject from another year.
- Existing prerequisite validation remains in force, using the resolved historical course/year/standing and the relevant year/semester. A small optional `student_year_level` context field allows standing checks without incorrectly treating an irregular student's standing as the subject's catalog-year restriction.

Stable subject IDs distinguish subjects with similar names/codes across programs. List retrieval and direct assignment POSTs use the same eligibility function. No enrollment or grade rows are created by this service.

Tables read: `faculty_subject`, `subject_list`, `course_list`, `acad_info`, `academic_history`, `student_list`, `subject_for_report`, `enrollment_requests`, `enrollment_request_subjects`, and `faculty_student_subject`. The existing prerequisite service continues to read its existing curriculum, official grade, and credited-subject sources.

## Ownership and writes

Ownership remains unique for **student + subject ID + academic year + semester**, irrespective of which Faculty teaches that subject. Availability excludes every existing owner of that same subject/period, including the current Faculty. Assignments to different subjects, semesters, or academic years do not exclude the student.

Existing database uniqueness remains intact. The add/remove transaction locks student records in deterministic order, rechecks normalized ownership with a locking read, and rolls back the whole batch on failure. This also prevents legacy year spacing or semester aliases from bypassing ownership checks. A Faculty can only manage their own Faculty subject assignment; page role and CSRF checks remain in place.

The only application writes from Manage Students are INSERT/DELETE in `faculty_student_subject`. Course, year, academic standing, enrollment, grades, history, and student sections remain unchanged. No schema migration was necessary.

## Files modified and UI preservation

- `classes/FacultySubjectStudents.php`: academic-context eligibility, historical display values, explicit approved/enrolled subject support, normalized period/ownership comparisons, transactional duplicate checks.
- `classes/PrerequisiteService.php`: optional trusted `student_year_level` context for Faculty historical standing checks; existing callers keep their prior behavior.
- `admin/faculty/manage_students.php`: one PHP expression reads the subject-specific period for the existing period label. The HTML, CSS, JavaScript, tables, checkboxes, buttons, add/remove forms, and navigation were not changed.

`admin/faculty/index.php` was not edited in this revision. The Subject & Section table and Actions menu remain unchanged.

Added tests/audits: `FacultySubjectEligibilityTest.php`, `FacultyManageStudentsPagesTest.php`, and `FacultyStudentEligibilityAudit.php`. Existing `CourseYearWorkflowTest.php` now switches its synthetic subject catalog semester when testing second-semester ownership; `RegistrarGradingWorkflowTest.php` isolates the additional academic/enrollment source tables used by the shared ownership service.

## Verification

- **72 isolated eligibility/ownership checks passed.** Temporary tables copy actual existing Faculty subjects, students, curriculum, and historical records. Actual BSCS assignment goes from ten available to nine after selecting one student; another Faculty cannot claim that student for the same subject; another subject remains assignable. Removal releases only its subject. Coverage includes wrong course/year/semester/year period, master/history mismatch, irregular enrollment, Approved confirmed selections without ledger/history, pending selections, inactive subjects, archived students, alias duplicates, wrong owner, malformed input, transactional batch rollback, another academic year, BSCS/BSCrim/BSHM populations, and preserved academic records. Persistent tables stayed unchanged.
- **62 live HTTP checks passed** with Faculty sessions against the actual BSCS and BSCrim Manage Students pages: ten real candidates appear, Add Students is enabled, original two forms and four columns remain, IDs and period-specific years display correctly, non-Faculty access is rejected, and live academic/ownership hashes are unchanged.
- `CourseYearWorkflowTest.php`: **64 checks passed**, including prerequisite rejection, assignment privacy/ownership, different subjects and academic periods, grade saving, submission and approval.
- `RegistrarGradingWorkflowTest.php`: **85 checks passed**, preserving the previously revised grading workflow.
- `StudentSubjectContextTest.php`: **64 checks passed** for historical curriculum, semester, approval, duplicate and prerequisite rules.
- `StudentSubjectsPagesTest.php`: **16 live page checks passed** across Registrar and Enrollment Coordinator.
- `WarningRegressionTest.php`: passed under E_ALL.
- PHP syntax checks passed for all three changed application files.

Read-only evidence is saved in `FACULTY_STUDENT_ELIGIBILITY_BEFORE.json` and `FACULTY_STUDENT_ELIGIBILITY_AFTER.json`. Test assignment writes were confined to temporary copies; no test association or academic-data change was retained in the live database.
