# STUDENT GRADES

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S09"></a>

## S09 — My Grades and GWA

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: My Grades and GWA

PURPOSE: Only officially released final-grade rows are displayed.

WHEN TO USE: When my grades and gwa is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal → My Grades

STEPS:

1. Click My Grades.
2. Read the Academic Year | Semester group heading and Code, Subject Name, Units, Prelim, Midterm, Final, Final Grade and Remarks.
3. Read GWA in the card header when enough approved positive-unit grade data exists.
4. If grades are missing, wait for all required Registrar period verifications or ask personnel about the release.

EXPECTED RESULT: Only officially released final-grade rows are displayed.

WHAT ERMIS DOES AUTOMATICALLY: Final Grade is the equal mean of three valid period inputs; the header GWA is unit-weighted across all displayed approved rows, rounded to two decimals.

WHAT HAPPENS NEXT: Faculty/Registrar handle corrections and verification; student cannot edit grades.

RELATED ROLE / NEXT ROLE: Faculty/Registrar handle corrections and verification; student cannot edit grades.

IMPORTANT NOTES: The Portal does not show a separate semester GWA row or a second Overall GWA label; its header GWA is overall. Its Remarks badge uses ≥75 and incorrectly shows 1–5 scale passing grades as Failed, although release logic treats ≤3 as passing. Report that discrepancy rather than advising the student to change grades.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S09-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/grades.php`; `classes/AcademicGwa.php`; `classes/Master.php:_release_approved_periods`

DATABASE TABLE(S): `subjects_history`, `subject_list`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
