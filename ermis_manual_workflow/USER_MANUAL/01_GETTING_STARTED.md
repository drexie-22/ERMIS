# GETTING STARTED

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P01"></a>

## P01 — Personnel sign in

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: Personnel sign in

PURPOSE: The personnel Dashboard opens for the account’s assigned role.

WHEN TO USE: When personnel sign in is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Login page → Personnel

STEPS:

1. Open the institution-provided ERMIS address. In this local workspace the entry point is admin/login.php.
2. Select Personnel. Enter Username and Password. Use Show Password only when needed.
3. Click Sign In. Confirm the role displayed in the account menu.

EXPECTED RESULT: The personnel Dashboard opens for the account’s assigned role.

WHAT ERMIS DOES AUTOMATICALLY: Validates the credentials and active account; establishes the role session; records successful login and presence.

WHAT HAPPENS NEXT: Follow your role’s workflow chapter.

RELATED ROLE / NEXT ROLE: Follow your role’s workflow chapter.

IMPORTANT NOTES: An inactive account is not an enrollment rejection. Request account assistance from the Registrar. Do not publish usernames/passwords in screenshots.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P01-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/login.php`; `classes/Login.php`; `admin/inc/sess_auth.php`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P02"></a>

## P02 — Dashboard and navigation

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: Dashboard and navigation

PURPOSE: The selected role page opens.

WHEN TO USE: When dashboard and navigation is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Dashboard

STEPS:

1. Read the current academic year and semester before opening student records.
2. Use the sidebar to open your assigned workflow; expand a program group if shown.
3. Use the menu toggle on a small screen and the role menu for My Account or Logout.

EXPECTED RESULT: The selected role page opens.

WHAT ERMIS DOES AUTOMATICALLY: Loads role-specific totals and updates; Coordinator population uses the selected current academic context.

WHAT HAPPENS NEXT: Registrar prepares academic settings; Coordinator processes requests; Evaluator processes transferees; Faculty manages owned subject rosters and grades.

RELATED ROLE / NEXT ROLE: Registrar prepares academic settings; Coordinator processes requests; Evaluator processes transferees; Faculty manages owned subject rosters and grades.

IMPORTANT NOTES: Dashboard totals and pending-request counters are not interchangeable: some older counters count Submitted/Under Review while modern requests start Pending Review/Pending Evaluation.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P02-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/home.php`; `admin/inc/navigation.php`; `classes/Ajax.php`; `classes/CoordinatorAcademicPopulation.php`

DATABASE TABLE(S): `acad_info`, `student_list`, `enrollment_requests`, `subject_for_report`, `grading_restriction`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
