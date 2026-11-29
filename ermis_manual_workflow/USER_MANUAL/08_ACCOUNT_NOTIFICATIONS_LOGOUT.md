# ACCOUNT NOTIFICATIONS LOGOUT

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P39"></a>

## P39 — Read Announcements

MANUAL: ERMIS USER MANUAL

ROLE: Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: Read Announcements

PURPOSE: Current messages for your role are shown.

WHEN TO USE: When read announcements is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Announcements

STEPS:

1. Open Announcements.
2. Read the title, category, message, posted date and author. Use a displayed View action when present to read details.

EXPECTED RESULT: Current messages for your role are shown.

WHAT ERMIS DOES AUTOMATICALLY: Applies audience, active/nonarchived and publication/expiration filters.

WHAT HAPPENS NEXT: Follow the announced institutional action through its actual workflow.

RELATED ROLE / NEXT ROLE: Follow the announced institutional action through its actual workflow.

IMPORTANT NOTES: These roles cannot publish/edit/delete announcements through their reader page.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P39-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/announcements/view.php`; `admin/announcements/view_announcement.php`; `classes/Master.php:announcements_audience_sql`

DATABASE TABLE(S): `announcements`, `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P45"></a>

## P45 — Notifications

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: Notifications

PURPOSE: Your personnel notification history opens.

WHEN TO USE: When notifications is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Top navigation bell → See All Notifications

STEPS:

1. Open the bell to read recent notification titles.
2. Click See All Notifications. Read Date, Title, Message, Type and Status.

EXPECTED RESULT: Your personnel notification history opens.

WHAT ERMIS DOES AUTOMATICALLY: Marks that user’s unread notifications as read when the page is opened.

WHAT HAPPENS NEXT: Open the relevant workflow page if action is needed.

RELATED ROLE / NEXT ROLE: Open the relevant workflow page if action is needed.

IMPORTANT NOTES: Notification generation is not universal. Grade bulk approvals do not use the same per-row faculty-notification helper as individual approval. Student notifications use a different table and currently have no Portal reader.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P45-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/inc/topBarNav.php`; `admin/notifications/index.php`; `classes/Ajax.php:get_notifications`

DATABASE TABLE(S): `user_notifications`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P46"></a>

## P46 — My Account

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: My Account

PURPOSE: The account’s submitted details are updated.

WHEN TO USE: When my account is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Role menu → My Account

STEPS:

1. Open My Account.
2. Edit First Name, Last Name or Username as needed.
3. Leave Password blank to preserve it; enter a new password to change it. Show Password changes visibility only.
4. Click Update and verify the success result.

EXPECTED RESULT: The account’s submitted details are updated.

WHAT ERMIS DOES AUTOMATICALLY: Checks duplicate Username and refreshes own session data.

WHAT HAPPENS NEXT: Use the new username/password at the next login when changed.

RELATED ROLE / NEXT ROLE: Use the new username/password at the next login when changed.

IMPORTANT NOTES: The current form does not require Current Password or Confirm Password; do not transplant Student Settings instructions here. UI uses the current account ID, but backend target authorization is incomplete.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P46-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/user/index.php`; `classes/Users.php:save_users`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P47"></a>

## P47 — Logout and inactivity

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

FUNCTION: Logout and inactivity

PURPOSE: The personnel session ends.

WHEN TO USE: When logout and inactivity is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Role menu → Logout

STEPS:

1. Save or cancel current edits.
2. Open the role menu and click Logout.
3. Confirm that the login page is shown before leaving the workstation.

EXPECTED RESULT: The personnel session ends.

WHAT ERMIS DOES AUTOMATICALLY: Logs logout and clears session/presence; shared scripts may end an inactive session.

WHAT HAPPENS NEXT: Sign in again when authorized work resumes.

RELATED ROLE / NEXT ROLE: Sign in again when authorized work resumes.

IMPORTANT NOTES: Do not rely on closing a tab to end the session. Inactivity duration is defined by current shared script/config and should be verified in the deployment before printing a fixed duration.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P47-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `classes/Login.php:logout`; `admin/logout_inactivity.php`; `admin/inc/footer.php`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
