# Enrollment Data correction

The Enrollment Coordinator sidebar and report heading now say **Enrollment Data**. The route remains `enrollment/report_statistics`. Tables, filters, export controls, styling, and layout are unchanged. The separate Enrollment Statistics dashboard and unrelated reports were not renamed.

## Actual root cause

`EnrollmentStatisticsReport::enrollees()` selected only `enrollment_requests` rows whose status was `Approved`. Progression writes period snapshots into `academic_history` and subject enrollment into `subject_for_report`; it does not create new enrollment requests. The live database has 31 distinct academic-history students in each of 2026–2027 and 2027–2028, with 31 progression records and **zero enrollment requests** for either year. Consequently the old request-only query returned zero even though valid academic records existed. No hard-coded two-year restriction was found.

## Corrected source and queries

- `academic_history` is authoritative for a student's course and year level in the selected academic year **and semester**. The existing `AcademicHistory::students()` helper selects one latest snapshot per identity and supports subject snapshots from `subject_for_report` for legacy periods without academic history.
- Approved requests in that same period retain compatibility with legacy enrollments lacking both snapshots. Current master course/year values are used only for this legacy fallback, never to override an existing period snapshot or to create membership in another year.
- Newly approved applications already write academic history and subjects. They are included alongside progressed students; pending or rejected requests alone do not establish membership. Unprocessed progression eligibility alone is not enrollment evidence.
- Identity-keyed snapshot/request collections and the single master identity lookup return one row per student regardless of duplicate requests, history snapshots, or subjects. Archived identities are excluded.
- Academic-year and semester options now include history and subject records, normalize year spacing and existing semester aliases, and remain dynamic. Empty configured years remain empty.
- Existing approval dates remain preferred; students without approval requests use their recorded academic entry date. An enrollment date is not invented where no dated evidence exists.
- The page and Excel endpoint both continue to use `statistics_context.php` and the corrected service, so their population and filters are identical.

## Live database verification

All course reports and downloaded Excel workbooks were checked for both semesters in all four available academic years.

| Academic year | First Semester | Male | Female | Second Semester | First-semester year levels |
|---|---:|---:|---:|---:|---|
| 2024–2025 | 30 | 15 | 15 | 30 | 30 first-year |
| 2025–2026 | 31 | 16 | 15 | 30 | 30 second-year, 1 first-year |
| 2026–2027 | 31 | 16 | 15 | 0 | 30 third-year, 1 second-year |
| 2027–2028 | 31 | 16 | 15 | 0 | 30 fourth-year, 1 third-year |

First-semester program totals are Computer Science / Hospitality Management / Criminology: **10 / 10 / 10** in 2024–2025 and **11 / 10 / 10** in the other three years. Newer second semesters correctly remain empty: they have no period history, subjects, or approved requests. Province/type statistics are not present in this report's layout; no new categories were added.

Validation passed:

- 850 checks of selected-period membership, actual HTTP pages and Excel downloads, sex/program/year totals, alias normalization, duplicates, historical course/year precedence, empty years, and database preservation.
- 700 existing enrollment report/workbook checks, updated to expect academic-period membership.
- 103 population/progression/approval checks, including the actual progression and approval services against temporary tables: Enrollment Data changes from 30 progressed students to 35 after five new approvals.
- PHP syntax checks for the service, page, navigation, and changed tests.

Added records were confined to connection-local temporary test tables; the existing report regression test rolled its changes back. Database fingerprints confirm that real student, academic history, subject, enrollment, and progression records were preserved. No production data was fabricated, copied forward, or generated.

## Files modified

- `classes/EnrollmentStatisticsReport.php`: dynamic period options and distinct period population retrieval.
- `admin/inc/navigation.php`: module label.
- `admin/enrollment/report_statistics.php`: heading.
- `tests/EnrollmentDataTest.php`: live page/export and isolated regression checks.
- `tests/EnrollmentStatisticsReportTest.php`: academic-period membership expectations.
- `tests/CoordinatorAcademicPopulationTest.php`: report checks after real progression and approval services.
- `docs/EnrollmentDataFix.md`: findings and validation report.
