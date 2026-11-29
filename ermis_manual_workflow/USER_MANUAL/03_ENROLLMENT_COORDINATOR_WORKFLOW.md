# ENROLLMENT COORDINATOR WORKFLOW

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P16"></a>

## P16 — Transferee approval or return

MANUAL: ERMIS USER MANUAL

ROLE: Enrollment Coordinator

FUNCTION: Transferee approval or return

PURPOSE: The request is approved, rejected or Returned to Evaluator.

WHEN TO USE: When transferee approval or return is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Enrollment Requests → forwarded transferee Review

STEPS:

1. Open a request at Forwarded to Enrollment Coordinator or Pending Approval.
2. Review evaluator-selected subjects and prerequisite status. Confirm the eligible subset by selecting its checkboxes.
3. If acceptable, enter Remarks and click Approve; approval needs at least one eligible evaluator-selected subject.
4. If revision is needed, enter a reason and click Return to Evaluator. If denying enrollment, enter a reason and click Reject.

EXPECTED RESULT: The request is approved, rejected or Returned to Evaluator.

WHAT ERMIS DOES AUTOMATICALLY: Approval uses the same official ledger/account synchronization as regular approval; return stores an event and subject snapshot.

WHAT HAPPENS NEXT: Evaluator revises returned work and uses Complete & Forward again; approved students may sign in.

RELATED ROLE / NEXT ROLE: Evaluator revises returned work and uses Complete & Forward again; approved students may sign in.

IMPORTANT NOTES: Coordinator may remove evaluator-selected subjects but cannot add subjects outside the evaluator’s eligible set. Registrar has no transferee approval route.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P16-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/review.php`; `classes/EnrollmentWorkflow.php`; `classes/Ajax.php:approve_enrollment`; `classes/Ajax.php:return_to_evaluator`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `enrollment_evaluation_events`, `enrollment_evaluation_subjects`, `subject_for_report`, `users`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Complete role procedure index in operational order

Read access and Dashboard first; prepare prerequisites, process student records, complete subjects/grades/progression, then reports and session tasks. Every shared procedure below applies to this role; it is not an optional appendix.

- [P01 — Personnel sign in](01_GETTING_STARTED.md#p01) — SUBMIT; CURRENT AND REACHABLE.
- [P02 — Dashboard and navigation](01_GETTING_STARTED.md#p02) — VIEW; CURRENT AND REACHABLE.
- [P06 — Personnel New Student record](06_CROSS_ROLE_PROCEDURES.md#p06) — ADD; CURRENT AND REACHABLE.
- [P07 — Student List and historical batches](06_CROSS_ROLE_PROCEDURES.md#p07) — VIEW; CURRENT AND REACHABLE.
- [P08 — Student Details: edit personal information](06_CROSS_ROLE_PROCEDURES.md#p08) — EDIT; CURRENT AND REACHABLE.
- [P09 — Academic records: add, edit and delete](06_CROSS_ROLE_PROCEDURES.md#p09) — ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P10 — Update student academic status](06_CROSS_ROLE_PROCEDURES.md#p10) — EDIT; CURRENT AND REACHABLE.
- [P11 — Student Details: print or delete/archive](06_CROSS_ROLE_PROCEDURES.md#p11) — PRINT, DELETE; CURRENT AND REACHABLE.
- [P12 — Enrollment Requests: locate and review](06_CROSS_ROLE_PROCEDURES.md#p12) — VIEW, EDIT; CURRENT AND REACHABLE.
- [P13 — Approve a regular enrollment request](06_CROSS_ROLE_PROCEDURES.md#p13) — APPROVE; CONDITIONAL / STATE DEPENDENT.
- [P14 — Reject a request](06_CROSS_ROLE_PROCEDURES.md#p14) — REJECT; CONDITIONAL / STATE DEPENDENT.
- [P16 — Transferee approval or return](03_ENROLLMENT_COORDINATOR_WORKFLOW.md#p16) — APPROVE, REJECT, EDIT; CONDITIONAL / STATE DEPENDENT.
- [P17 — Print enrollment assessment](06_CROSS_ROLE_PROCEDURES.md#p17) — PRINT; CURRENT AND REACHABLE.
- [P18 — Manually add subjects](06_CROSS_ROLE_PROCEDURES.md#p18) — ADD; CONDITIONAL / STATE DEPENDENT.
- [P19 — Auto-enroll remaining eligible subjects](06_CROSS_ROLE_PROCEDURES.md#p19) — ADD; CONDITIONAL / STATE DEPENDENT.
- [P20 — Edit or remove a subject enrollment](06_CROSS_ROLE_PROCEDURES.md#p20) — EDIT, DELETE; CURRENT AND REACHABLE.
- [P21 — Student Progression: preview, apply and inspect](06_CROSS_ROLE_PROCEDURES.md#p21) — VIEW, SUBMIT; CONDITIONAL / STATE DEPENDENT.
- [P23 — Student Requirements: review and manage a checklist](06_CROSS_ROLE_PROCEDURES.md#p23) — VIEW, EDIT, SUBMIT; CURRENT AND REACHABLE.
- [P39 — Read Announcements](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p39) — VIEW; CURRENT AND REACHABLE.
- [P45 — Notifications](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p45) — VIEW; CURRENT AND REACHABLE.
- [P46 — My Account](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p46) — EDIT; CURRENT AND REACHABLE.
- [P47 — Logout and inactivity](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p47) — SUBMIT; CURRENT AND REACHABLE.
- [P48 — Student Profile report: filter, print and Excel](07_REPORTS_AND_EXPORTS.md#p48) — VIEW, EXPORT, PRINT; CURRENT AND REACHABLE.
- [P49 — Enrollment Report: filter, print and Excel](07_REPORTS_AND_EXPORTS.md#p49) — VIEW, EXPORT, PRINT; CURRENT AND REACHABLE.
- [P51 — Enrollment Statistics](07_REPORTS_AND_EXPORTS.md#p51) — VIEW; CURRENT AND REACHABLE.
- [P52 — Enrollment Report Statistics and Excel](07_REPORTS_AND_EXPORTS.md#p52) — VIEW, EXPORT; CURRENT AND REACHABLE.
- [P53 — Tally sheet](07_REPORTS_AND_EXPORTS.md#p53) — VIEW; CURRENT AND REACHABLE.

Student Progression (P21) and Requirements (P23) are both current and reachable through this role’s sidebar and authorized actions. Normal Requirements opens the student checklist, not definition maintenance.
