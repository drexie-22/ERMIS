# STUDENT REQUIREMENTS

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S10"></a>

## S10 — My Requirements

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: My Requirements

PURPOSE: The applicable active requirement definitions and personnel-managed submission status are shown.

WHEN TO USE: When my requirements is needed in the operational sequence.

PREREQUISITES: An active Student account linked to your own student record. 

STARTING PAGE: Student Portal → My Requirements

STEPS:

1. Click My Requirements.
2. Read Requirement, Required / Optional, Status, File, Date Submitted, Verified By and Remarks; note a displayed deadline.
3. Click the existing filename/download button to download your own saved file when present.
4. Provide missing or corrected documents to the authorized staff following their instructions.

EXPECTED RESULT: The applicable active requirement definitions and personnel-managed submission status are shown.

WHAT ERMIS DOES AUTOMATICALLY: Filters definitions by student type/current year/semester; resolves unrecorded submissions to Not Submitted; restricts downloads to the linked student.

WHAT HAPPENS NEXT: Registrar/Coordinator records upload/review/status changes.

RELATED ROLE / NEXT ROLE: Registrar/Coordinator records upload/review/status changes.

IMPORTANT NOTES: View/download-only; there is no Portal Upload, Submit or Delete control. Possible statuses: Not Submitted, Submitted, Under Review, Verified, Rejected, Needs Resubmission, Not Applicable. No requirements is distinct from complete requirements.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S10-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/requirements.php`; `admin/requirements/download.php`

DATABASE TABLE(S): `requirement_types`, `student_requirements`, `academic_history`, `enrollment_requests`, `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.
