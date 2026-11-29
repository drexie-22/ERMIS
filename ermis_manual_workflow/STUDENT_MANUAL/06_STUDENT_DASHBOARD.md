# STUDENT DASHBOARD

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S06"></a>

## S06 — Dashboard

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Dashboard

PURPOSE: The student’s subjects and released grades appear in the Dashboard.

WHEN TO USE: When dashboard is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal → Dashboard

STEPS:

1. Read your Student ID, Course, Year and the current global Academic Year/Semester in the welcome area.
2. Review the enrolled-subject and approved-grade tables displayed below it.
3. Use My Subjects or My Grades for their full individual pages.

EXPECTED RESULT: The student’s subjects and released grades appear in the Dashboard.

WHAT ERMIS DOES AUTOMATICALLY: Reuses subjects.php and grades.php, including instructor lookup and approved-grade GWA.

WHAT HAPPENS NEXT: Report incorrect identity/course/year to personnel.

RELATED ROLE / NEXT ROLE: Report incorrect identity/course/year to personnel.

IMPORTANT NOTES: The header uses current global period and master year, but tables contain all stored academic periods. Do not interpret every displayed subject as current semester. No Dashboard application-status card or notification bell appears in this implementation.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S06-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/dashboard.php`; `student/_portal_data.php`; `student/subjects.php`; `student/grades.php`

DATABASE TABLE(S): `student_list`, `acad_info`, `subject_for_report`, `subjects_history`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
