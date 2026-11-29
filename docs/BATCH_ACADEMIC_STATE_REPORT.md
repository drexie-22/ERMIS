# Student Lists and Student Profile: selected academic state

The UI additions described below were subsequently reverted to the original ERMIS layout. See [BATCH_LAYOUT_RESTORATION_REPORT.md](BATCH_LAYOUT_RESTORATION_REPORT.md) for the current implementation and verification; historical retrieval remains in place.

Implemented for the shared Registrar and Enrollment Coordinator pages. Academic year selects the recorded academic state; semester further restricts snapshots, subjects and grades. Permanent identity, role permissions and the existing dataset are preserved. No schema changes or persistent fixtures were required.

## Files

Modified application files:

- `classes/AcademicHistory.php`: semester-aware, deterministic historical snapshots and normalized aliases.
- `classes/StudentAcademicProfile.php` (new): shared read-only identity, academic state, enrollment status, history, subjects, approved grades and profile cells.
- `admin/students/studentPerEntry.php`: historical general batch list and year/semester links.
- `admin/students/studentpercourse.php`: every recorded course batch remains selectable.
- `admin/students/studentperyear.php`: historical course/year/status replaces current master standing; explicit period filters replace shared session defaults.
- `admin/students/view_student.php`: period selectors, historical standing and enrollment outcome, scoped history/subjects/grades, missing-record handling and period propagation to subject actions.
- `admin/report/report_data.php`: only the Student Profile batch-selector branch changed, removing arbitrary grouping by student.
- `admin/report/profile_context.php` (new): shared selected-period context for screen/export.
- `admin/report/student_profile.php`: actual historical state replaces current-course joins and guessed year levels; personal columns are retained, academic columns and scoped Details links added.
- `admin/report/excel_profile.php`: export retrieves the same authoritative period rows as the screen rather than trusting client table contents or latest configured-year metadata.

Added tests: `tests/StudentAcademicProfileTest.php`, `tests/StudentAcademicProfilePagesTest.php`. Documentation: this report and a link from `docs/ERMIS_REVISION_REPORT.md`.

Also inspected, without further application changes: `admin/students/index.php`, `admin/report/student_selection.php`, `admin/inc/navigation.php`, `classes/StudentSubjectContext.php`, `classes/PrerequisiteService.php`, `classes/Master.php` academic-save/subject/progression methods, existing report/workbook helpers and regression tests.

## Tables and field authority

| Source | Fields / use |
|---|---|
| `student_list` | Permanent ID, name, sex, birth date, addresses, contact information, parent/guardian and other personal data |
| `academic_history` | Selected-period course, year level, academic status, semester, registration date and enrollment outcome (`end_status`) |
| `subject_for_report` | Enrolled subject IDs, academic year, semester, year level; legacy standing fallback if no matching academic snapshot exists |
| `enrollment_requests` | Matching period request status; approved requests identify enrolled legacy subject records |
| `subjects_history` | Approved final grades for the matching student, subject, year and semester |
| `subject_list`, `course_list` | Existing catalog descriptions, units and program relationships |
| `acad_info`, `student_progression` | Additional existing batch sources; current configuration never replaces historical standing |
| `school_info`, `users` | Existing school headings and role authentication |

## Queries and filtering

- Academic-year comparisons remove spaces, CR and LF. Semester aliases such as `2nd Semester` match `Second Semester`.
- Snapshots use **student + academic year**, plus semester when selected. Duplicate period records resolve by greatest history ID. Annual overviews use the latest recorded semester within that year and still display one row per permanent student.
- Course/year-level filters operate on historical snapshots. Profile no longer guesses year level from elapsed calendar years or carries a first-year session default into another batch.
- Academic status and enrollment outcome come from period records. Missing values display **Not recorded**, never current master values. Entry semester is the earliest recorded semester in the selected year.
- Details academic/subject history is restricted to the selected year and optional semester. Final grades match **student + subject + normalized academic year + normalized semester**, require `final_approval_status = approved`, and use the latest approved record in that exact period. Pending grades and other periods are excluded.
- Print/Excel headings use the selected period. XLSX shares the screen's authoritative rows, with no stale exported students or client-supplied academic state.
- Viewing, switching and exporting are read-only. Existing progression preservation was regression tested; progression code was not changed in this revision.

## Test results

| Existing dataset | Result |
|---|---|
| 2024-2025 | 30 students; 490 displayed subject records have approved period grades; all 30 have historical status |
| 2025-2026 | 31 students; 400 displayed subject records have approved period grades; one legacy subject-only student lacks historical status |
| ID `2024-00001`, first semester 2024-2025 | Mark John Santos; BSCS; 1st Year; Irregular; Completed |
| Same ID, first semester 2025-2026 | Same identity; BSCS; 2nd Year; Irregular; Enrolled |
| Return to 2024-2025 | Older standing, subjects and grades restored; identity unchanged |

Passed suites:

- **966** profile/list checks: temporary Juan Dela Cruz `2024-00001` fixture, BSCS 1st Year / Regular in 2024-2025 and 2nd Year / Regular in 2025-2026, with a deliberately different later master standing. Covers both roles, switching back, duplicate history, semester aliases, completed enrollment, missing periods/statuses, approved versus pending grades, semester retakes and unchanged identity/history.
- **36,995** live HTTP checks: existing mock data, both roles, both years, switching back, all/first/second semester filters, course lists, profile rosters, individual details and XLSX cells. Hashes of `student_list`, `academic_history`, `student_progression`, `enrollment_requests`, `subjects_history` and `subject_for_report` were unchanged before/after.
- Regression suites: **284** history/ID/progression checks, **64** subject-context checks, **16** live Details/Add Subjects checks, **6,040** register screen/export checks, **112** enrollment-form checks, **46** course/year/approval checks, and enrollment role/stage guards.
- PHP syntax checks passed for changed/new application and test files. CLI workbook tests use `-d extension=zip`; server configuration was unchanged.

## Data findings

Existing ID `2024-00001` belongs to **Mark John Santos**, not Juan Dela Cruz, and its recorded academic status is **Irregular**. Those values were preserved. Juan's Regular-status example was tested only in connection-local temporary tables; no real student was renamed, duplicated or recreated.

One 2025-2026 legacy student has subject evidence but no academic-history status. The interface displays **Not recorded** rather than guessing from the master. The existing mock dataset was preserved.

Personal details and catalog descriptions/units are not independently versioned by academic year in the existing schema. They retain their existing master/catalog sources. Academic standing, subject enrollments and grades use historical periods; no historical values were rewritten to hide missing data.
