# STUDENT SETTINGS ACCOUNT

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S12"></a>

## S12 — Settings: change password

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Settings: change password

PURPOSE: The password changes; temporary-password/change-required flags are cleared on success.

WHEN TO USE: When settings: change password is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal → Settings

STEPS:

1. Click Settings. Read Password Change Required if shown.
2. Enter Current Password, New Password and Confirm New Password.
3. Use at least six characters and matching new/confirmation values. Click Update Password.
4. Read Password changed successfully. Use the new password at the next login.

EXPECTED RESULT: The password changes; temporary-password/change-required flags are cleared on success.

WHAT ERMIS DOES AUTOMATICALLY: Checks the current or stored temporary-password hash and updates the linked account/session flag.

WHAT HAPPENS NEXT: Logout when finished. Contact Registrar for reset if unable to authenticate.

RELATED ROLE / NEXT ROLE: Logout when finished. Contact Registrar for reset if unable to authenticate.

IMPORTANT NOTES: The must_change_password flag displays a warning rather than enforcing a router redirect or blocking other Portal pages. Username/profile editing is not available here. The warning may remain during the same response because it was read before the update; reopening Settings clears it.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S12-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/settings.php`

DATABASE TABLE(S): `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
