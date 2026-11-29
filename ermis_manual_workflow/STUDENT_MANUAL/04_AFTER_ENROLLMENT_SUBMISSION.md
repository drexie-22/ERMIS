# AFTER ENROLLMENT SUBMISSION

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S04"></a>

## S04 — After submission and staff decision

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: After submission and staff decision

PURPOSE: Approval activates the linked account and assigns a missing permanent Student ID; rejection leaves the request rejected and the pending account inactive.

WHEN TO USE: When after submission and staff decision is needed in the operational sequence.

PREREQUISITES: For public enrollment, no authenticated account is needed; active course/year/semester configuration must exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Login page after CLOSE

STEPS:

1. Retain the Portal Username and password you chose, using private storage.
2. For Regular, wait for Registrar or Enrollment Coordinator review and subject confirmation. For Transferee, wait for Evaluator review followed by Coordinator decision.
3. Provide required documents to authorized staff using the institution’s submission process; the public form has no document upload.
4. After personnel confirms approval/activation, use Student Sign In. For rejection, incomplete documents or a blocked inactive account, contact staff for the next step.

EXPECTED RESULT: Approval activates the linked account and assigns a missing permanent Student ID; rejection leaves the request rejected and the pending account inactive.

WHAT ERMIS DOES AUTOMATICALLY: Staff approval creates official subject ledger/history and a stored notification; incomplete requirements have checklist statuses.

WHAT HAPPENS NEXT: Proceed to the authenticated Portal phase only with an active account.

RELATED ROLE / NEXT ROLE: Proceed to the authenticated Portal phase only with an active account.

IMPORTANT NOTES: Stored notifications are not proof the applicant receives a message: no current public tracker, applicant email guarantee or Portal notification reader exists. The Student ID is a record identifier; login uses Portal Username.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S04-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `classes/Login.php:submit_enrollment_form`; `classes/Ajax.php:approve_enrollment`; `classes/Ajax.php:reject_enrollment`; `student/index.php`

DATABASE TABLE(S): `enrollment_requests`, `users`, `student_list`, `subject_for_report`, `academic_history`, `student_notifications`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
