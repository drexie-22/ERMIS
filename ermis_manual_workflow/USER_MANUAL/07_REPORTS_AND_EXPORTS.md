# REPORTS AND EXPORTS

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P48"></a>

## P48 — Student Profile report: filter, print and Excel

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Student Profile report: filter, print and Excel

PURPOSE: The selected batch profile is displayed, downloaded as an Excel workbook or printed.

WHEN TO USE: When student profile report: filter, print and excel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Student Profile → program → batch

STEPS:

1. Select the program, then click View for the Academic Year.
2. Choose Semester and Year Level on the Student Profile page.
3. Read the student identity/contact/parent-guardian table for that snapshot.
4. Click Export to Excel for the selected context, or Print and review the browser preview.

EXPECTED RESULT: The selected batch profile is displayed, downloaded as an Excel workbook or printed.

WHAT ERMIS DOES AUTOMATICALLY: Uses the same snapshot selection for page and export; chooses the preferred parent/guardian contact.

WHAT HAPPENS NEXT: Verify the exported heading, semester, year level and rows before sharing.

RELATED ROLE / NEXT ROLE: Verify the exported heading, semester, year level and rows before sharing.

IMPORTANT NOTES: Profile semester selection currently offers First Semester, Second Semester and Summer. It is a staff batch report, separate from the student’s My Profile page.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P48-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/report/student_selection.php`; `admin/report/student_profile.php`; `admin/report/profile_context.php`; `admin/report/excel_profile.php`; `classes/StudentAcademicProfile.php`

DATABASE TABLE(S): `student_list`, `academic_history`, `subject_for_report`, `enrollment_requests`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P49"></a>

## P49 — Enrollment Report: filter, print and Excel

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Enrollment Report: filter, print and Excel

PURPOSE: The enrollment register is generated for the selected program/period.

WHEN TO USE: When enrollment report: filter, print and excel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Enrollment Report → program → batch

STEPS:

1. Select the program and View for the Academic Year.
2. Choose Semester and optional Year Level; click Apply filters.
3. Check student identities, subjects/units, period and remarks.
4. Click Export to Excel or Print. Verify the same selected context in the output.

EXPECTED RESULT: The enrollment register is generated for the selected program/period.

WHAT ERMIS DOES AUTOMATICALLY: Builds period membership and subject columns from saved records; shares the screen/export data source and assigned report signatories.

WHAT HAPPENS NEXT: Use the report after enrollment processing and subject assignment.

RELATED ROLE / NEXT ROLE: Use the report after enrollment processing and subject assignment.

IMPORTANT NOTES: Current rewritten register is read-only. Do not teach old inline approval/rejection/status editing merely because legacy Ajax report endpoints still exist. First/Second/Third Semester and Summer may appear in report selectors.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P49-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/report/enrollment_report.php`; `admin/report/register_context.php`; `admin/report/register_excel.php`; `admin/report/register_workbook.php`; `admin/report/report_data.php`

DATABASE TABLE(S): `academic_history`, `enrollment_requests`, `subject_for_report`, `student_list`, `academic_year_personnel`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P50"></a>

## P50 — Promotional Report: filter, print and Excel

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Promotional Report: filter, print and Excel

PURPOSE: The promotional register is generated.

WHEN TO USE: When promotional report: filter, print and excel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Promotional Report → program → batch

STEPS:

1. Choose the program and Academic Year batch.
2. Select Semester and optional Year Level, then click Apply filters.
3. Check subject units, released grades and remarks.
4. Click Export to Excel or Print and verify the output heading and selected period.

EXPECTED RESULT: The promotional register is generated.

WHAT ERMIS DOES AUTOMATICALLY: Reads period snapshots and released official grades; uses the same dataset for screen/Excel and assigned signatories.

WHAT HAPPENS NEXT: Use alongside progression review; the report itself does not apply promotion.

RELATED ROLE / NEXT ROLE: Use alongside progression review; the report itself does not apply promotion.

IMPORTANT NOTES: Registrar-only report route/export. Evaluator can be the prepared-by signatory without receiving a Promotional Report menu.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P50-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/report/promotional_report.php`; `admin/report/register_context.php`; `admin/report/report_data.php`; `admin/report/register_excel.php`

DATABASE TABLE(S): `student_progression`, `academic_history`, `subjects_history`, `subject_for_report`, `academic_year_personnel`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P51"></a>

## P51 — Enrollment Statistics

MANUAL: ERMIS USER MANUAL

ROLE: Enrollment Coordinator

FUNCTION: Enrollment Statistics

PURPOSE: Enrollment statistics reflect the chosen academic context.

WHEN TO USE: When enrollment statistics is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Enrollment Statistics

STEPS:

1. Choose Academic Year, Semester, Course, Year Level, Student Type and Sex.
2. Click Apply Filters.
3. Read totals and Enrollment by Course, Sex Distribution, Enrollment by Year Level, Student Type Distribution, Enrollment Status, Enrollment Trend, Students by Course / Year Level and Students by Province.
4. Use Enrollment Requests for processing rather than changing a statistic.

EXPECTED RESULT: Enrollment statistics reflect the chosen academic context.

WHAT ERMIS DOES AUTOMATICALLY: Derives official population and distributions; status breakdown is a separate request-status dataset.

WHAT HAPPENS NEXT: Use Enrollment Report Statistics for the formal program export.

RELATED ROLE / NEXT ROLE: Use Enrollment Report Statistics for the formal program export.

IMPORTANT NOTES: Coordinator Dashboard uses CoordinatorAcademicPopulation historical roster population; do not promise every statistic equals the count of modern approved requests. Legacy missing geographic data can affect province groupings.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P51-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/statistics.php`; `classes/CoordinatorAcademicPopulation.php`

DATABASE TABLE(S): `academic_history`, `subject_for_report`, `enrollment_requests`, `student_list`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P52"></a>

## P52 — Enrollment Report Statistics and Excel

MANUAL: ERMIS USER MANUAL

ROLE: Enrollment Coordinator

FUNCTION: Enrollment Report Statistics and Excel

PURPOSE: The program statistics sheet is displayed/exported.

WHEN TO USE: When enrollment report statistics and excel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Enrollment Report Statistics

STEPS:

1. Choose Academic Year, Semester and Course / Program. Click Apply Filters.
2. Review ENROLLMENT DATA by year level and sex.
3. Click Export to Excel. Confirm program, academic year, semester and counts in the downloaded workbook.

EXPECTED RESULT: The program statistics sheet is displayed/exported.

WHAT ERMIS DOES AUTOMATICALLY: Uses shared EnrollmentStatisticsReport filters and approved enrollment dataset for page/export.

WHAT HAPPENS NEXT: Use as the formal enrollment statistics report.

RELATED ROLE / NEXT ROLE: Use as the formal enrollment statistics report.

IMPORTANT NOTES: This report has an Excel button; Tally does not. Empty or zero data is a valid filtered outcome, not a request approval.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P52-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/report_statistics.php`; `admin/enrollment/statistics_filters.php`; `admin/enrollment/export_statistics.php`; `classes/EnrollmentStatisticsReport.php`

DATABASE TABLE(S): `enrollment_requests`, `student_list`, `course_list`, `year_level`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P53"></a>

## P53 — Tally sheet

MANUAL: ERMIS USER MANUAL

ROLE: Enrollment Coordinator

FUNCTION: Tally sheet

PURPOSE: DEGREE ENROLLEES – TALLY SHEET is displayed for the selected period.

WHEN TO USE: When tally sheet is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Tally

STEPS:

1. Choose Academic Year and Semester. Click Apply Filters.
2. Read dated rows by program/year-level and their totals.
3. Read warnings for undated approvals or programs outside the active Course List.

EXPECTED RESULT: DEGREE ENROLLEES – TALLY SHEET is displayed for the selected period.

WHAT ERMIS DOES AUTOMATICALLY: Groups successful enrollment approval dates by course/year level.

WHAT HAPPENS NEXT: Resolve unmapped/undated data through the appropriate staff records process.

RELATED ROLE / NEXT ROLE: Resolve unmapped/undated data through the appropriate staff records process.

IMPORTANT NOTES: Exact sidebar label is Tally. This page has no dedicated Print or Excel export control. Do not invent either.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P53-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/tally.php`; `classes/EnrollmentStatisticsReport.php`

DATABASE TABLE(S): `enrollment_requests`, `student_list`, `course_list`, `year_level`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
