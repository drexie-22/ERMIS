# STUDENT PORTAL LOGIN

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S05"></a>

## S05 — Student Portal login

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Student Portal login

PURPOSE: The authenticated Student Portal opens.

WHEN TO USE: When student portal login is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Login page → Student

STEPS:

1. Select Student on the ERMIS login page.
2. Enter the Portal Username and password associated with the active account. Use Show Password only when needed.
3. Click Sign In. Verify the Dashboard identity.

EXPECTED RESULT: The authenticated Student Portal opens.

WHAT ERMIS DOES AUTOMATICALLY: Accepts active type-5 account credentials and resolves its linked student record.

WHAT HAPPENS NEXT: Read Dashboard, then My Profile, My Subjects, My Grades, My Requirements, Announcements and Settings.

RELATED ROLE / NEXT ROLE: Read Dashboard, then My Profile, My Subjects, My Grades, My Requirements, Announcements and Settings.

IMPORTANT NOTES: An inactive account displays Your account is not active. Please contact the Registrar. An invalid pair displays Invalid username or password. No self-service forgot-password control was established. A missing student link redirects to login.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S05-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/login.php`; `student/login.php`; `classes/Login.php:student_login`; `student/index.php`; `student/_portal_data.php`

DATABASE TABLE(S): `users`, `student_list`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
