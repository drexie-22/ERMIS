# STUDENT LOGOUT

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S13"></a>

## S13 — Logout

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Logout

PURPOSE: The Student Portal session ends.

WHEN TO USE: When logout is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal sidebar or Settings

STEPS:

1. Save any password change before leaving.
2. Click Logout in the sidebar, or Logout on Settings.
3. Confirm the login page appears.

EXPECTED RESULT: The Student Portal session ends.

WHAT ERMIS DOES AUTOMATICALLY: Clears the session and records Student logout/presence.

WHAT HAPPENS NEXT: Existing students can sign in again with their active account; do not repeat public enrollment to return.

RELATED ROLE / NEXT ROLE: Existing students can sign in again with their active account; do not repeat public enrollment to return.

IMPORTANT NOTES: Closing a browser tab alone is not the documented logout action.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S13-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/layout.php`; `student/settings.php`; `classes/Login.php:student_logout`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
