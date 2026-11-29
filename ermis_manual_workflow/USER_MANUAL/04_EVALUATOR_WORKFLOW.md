# EVALUATOR WORKFLOW

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P15"></a>

## P15 — Transferee Evaluations: select subjects and forward

MANUAL: ERMIS USER MANUAL

ROLE: Evaluator / Records Personnel

FUNCTION: Transferee Evaluations: select subjects and forward

PURPOSE: Saved work is Evaluation in Progress; completed evaluation is Forwarded to Enrollment Coordinator.

WHEN TO USE: When transferee evaluations: select subjects and forward is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Transferee Evaluations

STEPS:

1. Open a pending, in-progress or returned transferee request using the queue’s review link.
2. Read previous-college/course details and the read-only Transferee Requirements list.
3. Click Edit. Check Eligible subjects and enter Evaluation Notes.
4. Click Save Changes to retain work, or Complete & Forward when at least one subject is selected. Cancel reloads without saving the current edits.

EXPECTED RESULT: Saved work is Evaluation in Progress; completed evaluation is Forwarded to Enrollment Coordinator.

WHAT ERMIS DOES AUTOMATICALLY: Validates subjects against the active program/year/semester curriculum; records eligible selections and evaluation event/subject snapshots.

WHAT HAPPENS NEXT: Coordinator confirms subjects and makes the enrollment decision.

RELATED ROLE / NEXT ROLE: Coordinator confirms subjects and makes the enrollment decision.

IMPORTANT NOTES: Evaluator does not approve enrollment or edit institutional grades through this workflow. Final prerequisite enforcement occurs on approval; marking a subject Eligible is not a prerequisite override.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P15-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/evaluate/enrollment.php`; `admin/evaluate/enrollment_review.php`; `classes/Ajax.php:save_enrollment_evaluation`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `enrollment_evaluation_events`, `enrollment_evaluation_subjects`, `student_requirements`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P25"></a>

## P25 — Evaluation Form and Evaluation History

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Evaluator / Records Personnel

FUNCTION: Evaluation Form and Evaluation History

PURPOSE: The evaluation form/history is displayed and can be printed.

WHEN TO USE: When evaluation form and evaluation history is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Student List → Evaluation Form

STEPS:

1. Open the student from the selected batch. Read curriculum blocks, academic periods, grades, totals and GWA.
2. Click Print for the form. Click Evaluation History for supporting records.
3. Use Back to Student Lists as Evaluator; Registrar returns to Student Details through its available link.

EXPECTED RESULT: The evaluation form/history is displayed and can be printed.

WHAT ERMIS DOES AUTOMATICALLY: Builds curriculum blocks and approved institutional GWA from saved academic data.

WHAT HAPPENS NEXT: Evaluator may edit permitted evaluation fields or transferred credits.

RELATED ROLE / NEXT ROLE: Evaluator may edit permitted evaluation fields or transferred credits.

IMPORTANT NOTES: Evaluation History is read-only for Evaluator. Add/delete history controls are Registrar-only. Evaluator Student Details and the old eval_student route are redirected to eval_student_new; Registrar’s Evaluate link still targets the older layout.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P25-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/evaluate/eval_student_new.php`; `admin/evaluate/eval_student.php`; `admin/evaluate/eval_history.php`; `classes/EvaluationFormData.php`; `admin/index.php`

DATABASE TABLE(S): `student_list`, `subjects_history`, `academic_history`, `student_subject_history`, `credited_units`, `transfer_history`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P26"></a>

## P26 — Edit evaluation information

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Evaluator / Records Personnel

FUNCTION: Edit evaluation information

PURPOSE: Authorized evaluation information is updated.

WHEN TO USE: When edit evaluation information is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Evaluation Form → Edit

STEPS:

1. Read the disabled identity fields before editing.
2. Enter ADMISSION CREDENTIAL/S and NSTP NO.
3. For existing subject-history rows update Re-Enrolled values, Semester/Academic Year annotations and Completion as needed.
4. Click UPDATE and return to the Evaluation Form to verify the saved values.

EXPECTED RESULT: Authorized evaluation information is updated.

WHAT ERMIS DOES AUTOMATICALLY: Saves student evaluation fields and scoped history annotations inside a transaction.

WHAT HAPPENS NEXT: Use transferred-credit editing separately for previous-school grades.

RELATED ROLE / NEXT ROLE: Use transferred-credit editing separately for previous-school grades.

IMPORTANT NOTES: Evaluator cannot edit institutional Final Grade or DATE OF ADMISSION; these fields are disabled and the evaluator save branch excludes them. Registrar’s older editor allows admission date and stored final-grade edits; those edits do not run the normal save_grade recalculation/approval-reset logic. Treat that as a conflict requiring controlled correction, not a Faculty grade-entry route.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P26-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/evaluate/manage_eval.php`

DATABASE TABLE(S): `student_list`, `academic_history`, `subjects_history`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P27"></a>

## P27 — Transferred / Previous School Grades

MANUAL: ERMIS USER MANUAL

ROLE: Evaluator / Records Personnel

FUNCTION: Transferred / Previous School Grades

PURPOSE: A transferred-credit record is saved independently of institutional grades.

WHEN TO USE: When transferred / previous school grades is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Evaluation Form → Edit Transferee Grades

STEPS:

1. Open Edit Transferee Grades for a transferee.
2. Select Equivalent ERMIS Subject, enter Previous School Grade (50–100), and choose Evaluation / Credit Status.
3. Use Edit on an existing transferred record; use Add another transferred subject for a new one.
4. Click the modal Save control and verify the record.

EXPECTED RESULT: A transferred-credit record is saved independently of institutional grades.

WHAT ERMIS DOES AUTOMATICALLY: Validates the transferee, curriculum, token and duplicate equivalent subject; Credited requires a grade of at least 75; logs the change.

WHAT HAPPENS NEXT: A credited passing equivalent can satisfy a prerequisite at enrollment approval.

RELATED ROLE / NEXT ROLE: A credited passing equivalent can satisfy a prerequisite at enrollment approval.

IMPORTANT NOTES: Pending or Not Credited does not satisfy prerequisites. Transferred grades are not automatically inserted into institutional subjects_history or Student Portal approved-grade GWA.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P27-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/evaluate/transferee_grades.php`; `classes/Master.php:save_transferee_grade`; `classes/PrerequisiteService.php`

DATABASE TABLE(S): `credited_units`, `student_list`, `subject_list`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Complete role procedure index in operational order

Read access and Dashboard first; prepare prerequisites, process student records, complete subjects/grades/progression, then reports and session tasks. Every shared procedure below applies to this role; it is not an optional appendix.

- [P01 — Personnel sign in](01_GETTING_STARTED.md#p01) — SUBMIT; CURRENT AND REACHABLE.
- [P02 — Dashboard and navigation](01_GETTING_STARTED.md#p02) — VIEW; CURRENT AND REACHABLE.
- [P07 — Student List and historical batches](06_CROSS_ROLE_PROCEDURES.md#p07) — VIEW; CURRENT AND REACHABLE.
- [P15 — Transferee Evaluations: select subjects and forward](04_EVALUATOR_WORKFLOW.md#p15) — VIEW, EDIT, SUBMIT; CONDITIONAL / STATE DEPENDENT.
- [P25 — Evaluation Form and Evaluation History](04_EVALUATOR_WORKFLOW.md#p25) — VIEW, PRINT; CURRENT AND REACHABLE.
- [P26 — Edit evaluation information](04_EVALUATOR_WORKFLOW.md#p26) — EDIT; CURRENT AND REACHABLE.
- [P27 — Transferred / Previous School Grades](04_EVALUATOR_WORKFLOW.md#p27) — ADD, EDIT; CONDITIONAL / STATE DEPENDENT.
- [P39 — Read Announcements](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p39) — VIEW; CURRENT AND REACHABLE.
- [P45 — Notifications](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p45) — VIEW; CURRENT AND REACHABLE.
- [P46 — My Account](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p46) — EDIT; CURRENT AND REACHABLE.
- [P47 — Logout and inactivity](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p47) — SUBMIT; CURRENT AND REACHABLE.
