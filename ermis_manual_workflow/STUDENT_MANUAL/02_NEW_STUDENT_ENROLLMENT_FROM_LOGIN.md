# NEW STUDENT ENROLLMENT FROM LOGIN

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S01"></a>

## S01 — Open new student enrollment

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Open new student enrollment

PURPOSE: The public Enrollment Form opens without Student Portal authentication.

WHEN TO USE: When open new student enrollment is needed in the operational sequence.

PREREQUISITES: For public enrollment, no authenticated account is needed; active course/year/semester configuration must exist. 

STARTING PAGE: Login page → Student

STEPS:

1. Open the institution-provided ERMIS login page.
2. Select Student. Locate ENROLL NOW.
3. Click the enrollment link to open Enrollment Form. Read the displayed academic year.

EXPECTED RESULT: The public Enrollment Form opens without Student Portal authentication.

WHAT ERMIS DOES AUTOMATICALLY: Loads active courses, available year levels, current academic year and canonical enrollment semesters.

WHAT HAPPENS NEXT: Complete the application in the next chapter.

RELATED ROLE / NEXT ROLE: Complete the application in the next chapter.

IMPORTANT NOTES: Existing students with portal accounts should use Student Sign In. Do not create a second application/account for a returning academic period.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S01-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/login.php`; `student/apply_enrollment.php`

DATABASE TABLE(S): `acad_info`, `course_list`, `year_level`, `semester`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
