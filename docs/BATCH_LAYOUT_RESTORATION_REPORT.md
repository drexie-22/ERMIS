# Original ERMIS layout restoration and batch retrieval

Completed October 7, 2026, for Registrar and Enrollment Coordinator. This report supersedes the previous batch revision's UI changes.

## Original references and inspection

- Git contains only the initial commit. It includes basic Student Lists and Details, but not the historical list/profile report files, so it was insufficient as the sole reference.
- `C:/xampp/htdocs/rmis - Copy/admin/students/{index.php,studentPerEntry.php,studentperyear.php,view_student.php}` and `admin/report/student_profile.php`, dated October 5, provided the original recent HTML/CSS, controls, columns, actions and print/export arrangement. Its separate `StudentAcademicContext` data implementation was not imported.
- `C:/xampp/htdocs/rmis-backup/admin/report/student_selection.php`, from April 2025, provided the original profile batch-selector table. The October copy of that selector already contained a redesigned batch card, so it was deliberately not used as the visual reference.
- Saved screenshots under `user_manual_screenshots/02_registrar/students/`, `02_registrar/report/` and corresponding Coordinator folders corroborated the original list and twelve-column profile layout.
- Inspected current list/profile/details pages, `AcademicHistory.php`, `StudentAcademicProfile.php`, `StudentSubjectContext.php`, report data/context/export/template, navigation, front-controller role routing and existing academic/subject/progression tests. Existing historical data for both years was verified before finalizing retrieval.

Previously altered files identified: Student Lists index, general/year lists, course batch source, Student Details, profile roster/export/context and report batch selector. Earlier changes to master-ID allocation, subject validation and progression were also inspected and left intact.

## Files restored and modified

| File | Result |
|---|---|
| `admin/students/index.php` | Original general-list structure; added inline batch form removed; existing progression control and role routing retained |
| `admin/students/studentPerEntry.php` | Original seven columns, containers, labels, status badges, View control and DataTables configuration; historical row source retained |
| `admin/students/studentperyear.php` | Original seven-column course/year list, POST semester/year filters, header, buttons, spacing and CSS restored |
| `admin/students/view_student.php` | Batch-only selector, period information strip and added subject/grade columns removed; original subject display restored; period-scoped data and previously requested non-batch action/modal fixes retained |
| `admin/report/student_profile.php` | Original twelve personal columns, school/report/course/period/year headings, filter placement, buttons, containers, typography, CSS, horizontal scrolling and print arrangement restored |
| `admin/report/profile_selection.php` (new) | Original profile-only Batch/Action table from backup, with corrected year source |
| `admin/report/student_selection.php` | Dispatches Student Profile to its original selector; other reports retain their existing implementation |
| `admin/report/profile_context.php` | Existing original GET/POST parameters resolve the selected historical period for screen and export |
| `admin/report/excel_profile.php` | Original `Format-of-Student-Profile.xlsx` titles, twelve personal columns plus numbering, merges, styles, widths and print configuration preserved; fills server-selected rows |
| `classes/StudentAcademicProfile.php` | Original filter defaults derive from the selected batch; original profile column/cell formats restored |

`admin/students/studentpercourse.php` already matched the original visible structure; its corrected historical batch query was retained without another redesign. `AcademicHistory.php` and `report_data.php` already provided the required normalized period queries and needed no further changes in this revision.

The shared lists also serve Evaluators. Compatibility templates under `admin/students/preserved_lists/` preserve their exact pre-restoration rendering and evaluation destination. These internal templates are restricted to the Evaluator role. No Evaluator, Faculty or Student Portal module was edited, and existing route permissions remain unchanged.

Tests updated/added: `StudentAcademicProfileTest.php`, `StudentAcademicProfilePagesTest.php`, `BatchLayoutRestorationTest.php`, `BatchEvaluatorScopeTest.php`, `BatchLayoutBrowserFixtures.php`. Temporary restoration tooling was removed. Before-restoration copies and browser captures reside outside the web root in the OS temporary directory.

## Visual changes reverted

Removed added enrollment/semester list columns, profile academic/detail columns, extra inline batch selectors, all-semester/all-year options, profile Details links, extra headings/cards, the period information strip and added subject academic-year/final-grade columns. Restored original field order, labels, status badge formatting, filter option labels, button icons/positions, table classes, column widths, nested containers, search, pagination and CSS.

The original profile is a personal-data roster: it does not originally display individual subjects or grades. No new academic columns or grade panel were added. Its course, academic-year and year-level headings and roster membership follow historical records. Existing individual Student Details academic/subject tables remain period-scoped in their original format.

Previously requested removal of individual report shortcuts and corrected Add Subjects validation were retained as non-batch changes. A stale optional export-button listener was guarded and duplicate print invocation removed so the restored Print/Export controls work without changing their appearance.

## Incorrect and corrected data logic

Incorrect original retrieval joined course/year/status from the current master, used arbitrary `GROUP BY student_id` rows with a `HAVING` year condition, or guessed year level from the configured current year. The later implementation corrected retrieval but unnecessarily changed the interface.

The final retrieval uses existing shared SELECT helpers:

- Permanent identity/personal values: `student_list`.
- Course, year level, academic status, semester and registration state: matching `academic_history.student_id`, normalized `school_year` and selected semester. Duplicate period rows resolve deterministically by history ID; an annual list chooses the latest semester **within the selected year**.
- Existing enrollment evidence: `subject_for_report` and matching `enrollment_requests`; missing historical status remains **Not recorded**, without a current-master fallback.
- Subjects: matching student, `academic_year` and semester in `subject_for_report`.
- Approved grade retrieval in the shared helper: matching student, subject, normalized academic year and semester in `subjects_history`, with `final_approval_status = approved`. No grade/GWA formulas, approvals or stored grades changed.
- `course_list`/`subject_list` retain existing catalog relationships; `school_info` supplies the original headings. `acad_info`/`student_progression` remain existing year sources, never replacements for selected historical standing.

The original batch-list URLs still pass `yearId` for course Student Lists, `year` for general historical lists/Details and `levelName` for Student Profile. The original POST fields `dropdownValue` and `ddYearValue` remain. On a different batch, the existing year-level filter defaults to the most common **recorded** level for that program/semester instead of a stale first-year selection. Explicit filter choices still apply. Defaults are session-only; viewing performs no academic writes.

Screen and XLSX use the same selected-period rows. Exports ignore client-submitted table cells or fabricated year metadata. Apache lacks `ZipArchive`; reading the existing XLSX through `PharData` and streaming the populated original archive avoids a server configuration change. Template `xl/styles.xml` was byte-identical in every tested export.

## Verification and results

| Scenario | Result for both staff roles |
|---|---|
| Existing dataset, 2024-2025 | 30 students have historical standing; ID `2024-00001` displays BSCS / 1st Year |
| Existing dataset, 2025-2026 | 31 students have period evidence; the same ID displays BSCS / 2nd Year |
| Return to 2024-2025 | Same permanent identity and original 1st Year state restored |
| Original profile filters | First/second semester and all four year-level POST selections return matching historical membership |
| Profile export | Original template arrangement and server-selected personal rows; selected period headings; no stale or fabricated students |
| Individual Details | Historical course/year/status and original-format subject table scoped by selected year/semester |
| Evaluator | All three shared list routes retain their preceding columns and evaluation destination; profile-export denial unchanged |

Passed checks:

- **141** source-reference layout/CSS/filter/default/data-preservation assertions. Compared original column order, labels, option lists, visible controls, button containers, card structure, column widths and complete CSS blocks against the recovered sources.
- **966** temporary-fixture/history checks, including Juan Dela Cruz, BSCS 1st Year/Regular in 2024-2025 and 2nd Year/Regular in 2025-2026, later differing master standing, switching back, semester retakes, pending versus approved grades and immutable identity/history.
- **29,953** live HTTP/profile/list/details/XLSX/role/data-preservation checks using the existing mock dataset, both years, returning to the older year and original GET/POST controls.
- Headless Edge checks under both roles passed: search field, search by permanent ID, pagination, original table columns, two original profile filters, export control, single Print handler and retained Add Subjects modal binding. Screenshots were inspected against the saved originals.
- Regression checks: **284** history/ID/progression, **64** subject context/prerequisites, **16** live Details/Add Subjects, **6,040** register/export, **112** enrollment forms, **46** course/year/approval, and enrollment role/stage guards.
- PHP syntax checks passed for changed/new application and test files.

Before/after hashes of `student_list`, `academic_history`, `student_progression`, `enrollment_requests`, `subject_for_report` and `subjects_history` were identical. No identity changed, student duplicated, history created/updated/deleted, subjects reassigned, grades altered or progression triggered by batch viewing. No schema change was made.

The final Registrar/Coordinator list and profile components match the recovered original pre-change visual structure. Only selected-period values and roster membership change when the batch changes.

## Existing findings left intact

Real ID `2024-00001` belongs to Mark John Santos and is historically Irregular, not the hypothetical Juan/Regular example. The real student's BSCS 1st/2nd Year records were preserved; Juan was tested only in connection-local temporary tables.

One 2025-2026 legacy student has subject evidence but no historical status; missing values are not guessed. Personal details and catalog descriptions/units are not historically versioned by the existing schema and remain on their existing sources.

The existing global header repeats the system name, as also visible in saved screenshots. It was left untouched because the request concerns these list/profile components. Earlier documented unrelated legacy transferee-fixture issues remain outside this revision.
