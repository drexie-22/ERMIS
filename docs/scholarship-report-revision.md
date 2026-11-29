# Scholarship retirement and register reports

## Files modified

- `admin/info/manage_acad_info.php`
- `classes/Master.php`
- `admin/report/report_data.php`
- `admin/report/enrollment_report.php`
- `admin/report/promotional_report.php`
- `admin/report/enrollment_report_backup.php`
- `admin/report/promotional_report_backup.php`
- `admin/report/update_excel.php`

Files added:

- `admin/report/register_context.php`
- `admin/report/register_excel.php`
- `admin/report/register_workbook.php`
- `dist/css/register-report.css`
- `dist/js/register-report.js`
- `tests/RegisterReportsTest.php`
- `tests/ScholarshipRetirementTest.php`
- `docs/scholarship-report-revision.md`

## Scholarship Coordinator role references found

The project-wide search covered application PHP, JavaScript, SQL, menus, authentication, user management, positions, student forms, reports, and archived files. The live schema and role/position records were inspected before editing.

The current mapping is unchanged: 1 Registrar, 2 Enrollment Coordinator, 3 Evaluator, 4 Faculty, 5 Student. All existing users have one of these types. There is no separate Scholarship account type or Scholarship position in this database. The obsolete Academic Information personnel selector used **type 2**, shared with Enrollment Coordinators; deactivating these users would disable valid enrollment staff.

Active references were the academic-period personnel controls, their JavaScript payload, the personnel save allowlist/upsert, an unused report signatory SELECT column, and the combined "Enrollment and Scholarship Coordinator" title in the enrollment report, legacy Excel helper, and two backup report templates. No dedicated Scholarship route, sidebar item, dashboard card, student field, or award table was found.

## Scholarship functionality removed

Removed the obsolete designation/personnel controls and payload fields. The backend no longer accepts Scholarship assignments or designation updates. Crafted posts cannot change historical assignments. Report titles now say Enrollment Coordinator. No account was deleted or deactivated and no role number was shifted.

## Database structures and historical data

No database migration, DROP, DELETE, or historical-data rewrite was performed. `academic_year_personnel.scholarship_coordinator_id`, `scholarship_coordinator_designation`, and their existing index remain for compatibility. New application-created rows leave both fields NULL; updates preserve the old values.

Inspection found five historical personnel rows: four NULL IDs and one legacy ID of 0, all with the old default designation. There were no positive Scholarship assignee IDs. These values were preserved. Student, grade, subject-snapshot, and position data were also hash-checked for preservation. SQL migrations, old SQL backups, diff text files, and static-analysis cache/baseline references were retained as historical/development material.

## Promotional Report layout changes

All existing columns, including every Subject/Units/Grade group, remain. Readable 13px cells replace compressed screen text. Minimum widths protect names, addresses, subject codes, grades and trailing metadata. Headers wrap and stay aligned with their cells.

## Enrollment Report layout changes

The same sizing rules preserve every Subject/Units group and existing metadata. Neither report query, academic formula, GWA, prerequisite rule, nor promotion decision was changed.

## Horizontal scrolling and printing

Each table sits in a keyboard-focusable `.report-scroll` region with `overflow-x: auto`. The table uses natural sizing and column minimum widths; only the table region scrolls when needed.

Print CSS uses landscape pages. The print script copies rendered cells into continuation tables: student details, enrollment details, then two subject groups per continuation. Student names and row numbers repeat, and table headers repeat across vertical pages. All original cells are retained; print does not issue another query or recalculate grades. Print cells use 9pt text.

## Excel export implementation

Both reports have an Export to Excel link to `register_excel.php`. It reuses the installed PhpSpreadsheet library and existing explicit-text cell helper, with no new dependency. `register_context.php` supplies the same filters, report-row functions, and subject matrix to both the screen and XLSX endpoint. The new workbook builder supports columns beyond Z, all grade columns, school/report/program/period metadata, student count, signatories, frozen headers and student names, autofilter, readable widths, and landscape print continuation. Explicit text cells prevent student-provided text from becoming spreadsheet formulas.

Export authorization follows the existing menus: Promotional Report for Registrar; Enrollment Report for Registrar and Enrollment Coordinator. Anonymous export requests receive HTTP 403.

## Filters respected by each export

Both exports preserve `courseId` (Course/Program), `levelName` (Academic Year selected through the batch list), `semester`, and `year_level`. The existing reports have no separate batch-ID filter. Export contains all filtered rows and columns, independent of screen scroll position.

## Tests performed

- `RegisterReportsTest.php`: 515 checks across 16 live filter combinations (two reports, two years, two semesters, all years/1st Year). Each downloaded XLSX was reopened with PhpSpreadsheet and every student cell compared with the HTTP-rendered table. Checked complete column counts, matching student totals, metadata, no duplicate students in the tested data, anonymous denial, removed UI, and historical-data hashes. The CLI ZIP extension was enabled with `-d extension=zip` for reading XLSX.
- `ScholarshipRetirementTest.php`: 14 checks using connection-local temporary tables. Confirmed ignored crafted Scholarship fields, preserved historical values, NULL new values, successful credential login for all five roles, and unchanged login mappings.
- Existing regressions: 65 authenticated page/authorization checks; 45 course/year, faculty assignment, grading/deadline, approval and address checks; 111 enrollment form checks; 408 evaluation checks; 97 student requirements checks; 593 enrollment statistics/Excel/workflow checks; 39 transferred-grade checks; 7 GWA cases; enrollment workflow role/stage guards.
- Chrome screen tests: Promotional Report with four rows/16 columns, Enrollment Report with four rows/30 columns. Checked header/data alignment, grade-column presence, functional horizontal scrolling, zero overflowing cells, desktop and 390px phone widths, and no JavaScript errors. At phone width the table container was 288px while the document stayed within the viewport.
- Chrome print-media checks and visual screenshots: three promotional continuation tables and seven enrollment continuation tables, 12px (9pt) cells and zero overflowing cells. Generated both report PDFs successfully.
- PHP syntax checks passed for all 13 changed/added PHP files; report JavaScript syntax check passed. Final application-source scan found only the deliberate compatibility NULL write referring to Scholarship.

## Remaining issue / validation limits

No known new functional issue remains. Desktop Microsoft Excel itself was not automated; XLSX validity and contents were verified by reopening the actual downloaded files with PhpSpreadsheet. Existing missing historical student/grade values remain as supplied by the original report queries; this revision does not reconstruct academic history. Legacy database structures remain intentionally retained as described above.
