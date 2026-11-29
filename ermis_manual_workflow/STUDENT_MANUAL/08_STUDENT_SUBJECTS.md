# STUDENT SUBJECTS

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S08"></a>

## S08 — My Subjects

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: My Subjects

PURPOSE: The official enrollment ledger is shown across recorded periods.

WHEN TO USE: When my subjects is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal → My Subjects

STEPS:

1. Click My Subjects.
2. Read Code, Subject Name, Units, Semester, Academic Year and Instructor. Scroll the table horizontally if needed.
3. Check each row’s year/semester before treating it as a current subject.

EXPECTED RESULT: The official enrollment ledger is shown across recorded periods.

WHAT ERMIS DOES AUTOMATICALLY: Looks up instructor through explicit student/subject/year/semester Faculty ownership; missing instructor is TBA.

WHAT HAPPENS NEXT: Ask personnel about missing enrollment subjects; Faculty must establish ownership before an instructor appears.

RELATED ROLE / NEXT ROLE: Ask personnel about missing enrollment subjects; Faculty must establish ownership before an instructor appears.

IMPORTANT NOTES: View-only. No student add, drop, section assignment, prerequisite override, print or Excel control. The heading My Currently Enrolled Subjects does not impose a current-period query filter.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S08-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/subjects.php`; `classes/Ajax.php:approve_enrollment`; `classes/Master.php:insert_enrollment_subject`

DATABASE TABLE(S): `subject_for_report`, `subject_list`, `faculty_student_subject`, `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
