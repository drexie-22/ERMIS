# Class module removal

The user-facing Class module is removed. Its navigation entries are gone and retired routes/actions return HTTP 403. Shared academic data and the Faculty Subject & Section workflow remain intact.

## Files modified

- `admin/inc/navigation.php`: removed the Class navigation item and its role condition, without leaving an empty menu item.
- `admin/index.php`: denies Class route names before rendering; retains the independent `section/enter_students` retirement handling.
- `admin/classroom/index.php`
- `admin/classroom/view_classroom.php`
- `admin/classroom/manage_classroom.php`
- `admin/classroom/new_manage_classroom.php`
  - These four retired pages now contain only an HTTP 403 response. Old page controls, links and scripts were removed.
- `classes/Master.php`: denies Class-only AJAX actions before delete-password confirmation or mutation dispatch.
- `tests/ClassModuleRemovalPagesTest.php`: authenticated role, menu, page, endpoint and academic-data preservation checks.
- This report.

## Roles, menus and routes

Registrar and Enrollment Coordinator had the remaining Class menu entries; those entries were removed. Evaluator, Faculty and Student already had no Class tab, and their existing role workflows were preserved. All roles are denied the retired Class pages.

Front-controller route families `classroom`, `class` and `classes`, including their subpages, are denied. Tests cover the actual former `classroom/index`, `classroom/view_classroom`, `classroom/manage_classroom` and `classroom/new_manage_classroom` routes, plus aliases, relative spellings and uppercase names. Direct requests to the four PHP files and `/admin/classroom/` return HTTP 403, including anonymous requests.

The retired `classes/Master.php` actions `save_student_classroom`, `delete_student_classroom` and legacy `delete_classroom` return HTTP 403 with a failed JSON result. They cannot modify students or sections. Existing internal classroom helper methods already reject writes and remain disabled.

No active dashboard Class shortcut was found. No dashboard cards or layout changes were needed. The `Class` data column in Faculty assignment details was retained because it describes the assignment's academic grouping rather than a link to the retired module.

## Shared structures retained

No database tables or records were deleted or migrated. `section_list`, existing student/subject section fields, Faculty assignments, `faculty_student_subject`, enrollment requests and subjects, grade history, academic history and progression records remain available to their existing workflows. Section assignment handlers and section maintenance were preserved because this request retires the separate Class UI, not shared section data.

Reports still resolve historical section names through `section_list`; Faculty assignments still retain section IDs. Student grouping by course/year, permanent IDs, requirements, evaluations and prerequisite rules were not changed.

## Tests performed

- **257 checks passed** for real HTTP responses using temporary authenticated sessions across Registrar, Enrollment Coordinator, Evaluator, Faculty and Student. Checks cover missing Class menus, denied bookmarked/direct/AJAX routes, login page availability, Student Lists/details, Student Profile reports, grading verification, progression, requirements, Evaluation Form, Faculty Subject & Section/Manage Students/Grades, student subjects and student grades. Hashes confirm shared academic records are unchanged.
- **24 live Faculty page checks passed**, including ownership enforcement, Manage Students controls and data preservation.
- **85 Registrar grading workflow checks passed** using isolated fixtures.
- **358 progression checks passed**, including prerequisite skips and Faculty compatibility using temporary tables.
- **296 academic-history/list/report/export checks passed** using temporary tables.
- **64 course/year/assignment/privacy/grading checks passed** using temporary tables.
- All **seven GWA scenarios passed**.
- PHP lint passed for all seven changed application files and the new test.

One additional existing test, `FacultySubjectEligibilityTest.php`, did not pass: its copied-live-data fixture assumes exactly ten eligible BSCS third-year students. Current academic data no longer satisfies that fixed population assertion. Faculty application code was not changed for this revision. The live Faculty pages and isolated assignment/ownership checks passed; the fixed-population test limitation is recorded rather than changing production data to fit it.

Live checks use authenticated sessions without altering account credentials. Progression, grading and enrollment mutation tests use connection-local temporary tables; they do not progress or modify real students.
