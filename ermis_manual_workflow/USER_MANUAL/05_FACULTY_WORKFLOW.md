# FACULTY WORKFLOW

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P29"></a>

## P29 — Assign a subject to Faculty

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Faculty

FUNCTION: Assign a subject to Faculty

PURPOSE: The subject is assigned to that Faculty; duplicate same-Faculty/same-subject assignments are rejected.

WHEN TO USE: When assign a subject to faculty is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Registrar Faculties & Subjects; Faculty Subjects & Section

STEPS:

1. Registrar opens the Faculty’s subject list; Faculty opens Subjects & Section for their own account.
2. Click Add Subject. Choose Subject and the existing Section selector shown in the modal.
3. Click Save and confirm the resulting subject assignment.

EXPECTED RESULT: The subject is assigned to that Faculty; duplicate same-Faculty/same-subject assignments are rejected.

WHAT ERMIS DOES AUTOMATICALLY: Faculty submissions force faculty_id to the current account; logs the assignment.

WHAT HAPPENS NEXT: Faculty opens Manage Students to establish period-specific student ownership.

RELATED ROLE / NEXT ROLE: Faculty opens Manage Students to establish period-specific student ownership.

IMPORTANT NOTES: Section is still a required assignment label/selector. Student ownership now uses explicit faculty_student_subject by student, subject, year and semester, independent of general Class membership. Do not introduce a separate Class/Section creation workflow. Coordinator route is blocked even though action admits role 2.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P29-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/faculty/index.php`; `admin/faculty/view_faculty.php`; `admin/faculty/manage_subject.php`; `classes/Master.php:save_faculty_subject`

DATABASE TABLE(S): `faculty_subject`, `subject_list`, `section_list`, `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P30"></a>

## P30 — View or remove a Faculty subject assignment

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Faculty

FUNCTION: View or remove a Faculty subject assignment

PURPOSE: Unused assignments may be removed; assignments with students are blocked.

WHEN TO USE: When view or remove a faculty subject assignment is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Faculties & Subjects / Subjects & Section

STEPS:

1. Read Subject and Section on the assignment list. Use the available View/subject link to inspect the assignment.
2. For an unused assignment choose its Delete control and confirm the prompt.
3. If student assignments exist, stop and have the owning Faculty review the roster before removing the subject.

EXPECTED RESULT: Unused assignments may be removed; assignments with students are blocked.

WHAT ERMIS DOES AUTOMATICALLY: Checks student-assignment references and Faculty ownership.

WHAT HAPPENS NEXT: Create the correct new assignment if required.

RELATED ROLE / NEXT ROLE: Create the correct new assignment if required.

IMPORTANT NOTES: save_faculty_subject rejects updating an existing assignment; remove and recreate only when unused. Do not invent an assignment Edit procedure.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P30-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/faculty/index.php`; `admin/faculty/view_faculty.php`; `classes/Master.php:delete_faculty_subject`

DATABASE TABLE(S): `faculty_subject`, `faculty_student_subject`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P31"></a>

## P31 — Manage Students in an owned subject

MANUAL: ERMIS USER MANUAL

ROLE: Faculty

FUNCTION: Manage Students in an owned subject

PURPOSE: Selected eligible students are explicitly assigned to your subject in the resolved period.

WHEN TO USE: When manage students in an owned subject is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Subjects & Section → Manage Students

STEPS:

1. Open Manage Students on your own subject assignment. Confirm its academic year and semester.
2. Select students in Available students and click Add Students.
3. To release your assignment select students in Assigned students and click Remove Selected.
4. Read the result and refresh the roster.

EXPECTED RESULT: Selected eligible students are explicitly assigned to your subject in the resolved period.

WHAT ERMIS DOES AUTOMATICALLY: Checks snapshot/course/standing, active subject, prerequisites, prior claims and token; serializes changes and prevents duplicate ownership.

WHAT HAPPENS NEXT: Grades shows owned subject students; Student Portal may show the assigned Instructor.

RELATED ROLE / NEXT ROLE: Grades shows owned subject students; Student Portal may show the assigned Instructor.

IMPORTANT NOTES: No students available can mean no eligible snapshot, wrong course/year, unmet prerequisites or another Faculty already owns the student/subject/period. Explicit enrollment permits appropriate irregular year-level differences. Removal releases ownership but does not delete official enrollment or grades.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P31-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/faculty/manage_students.php`; `classes/FacultySubjectStudents.php`; `admin/index.php`

DATABASE TABLE(S): `faculty_student_subject`, `faculty_subject`, `student_list`, `academic_history`, `subject_for_report`, `enrollment_requests`, `enrollment_request_subjects`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P32"></a>

## P32 — Grades: encode Prelim, Midterm and Final

MANUAL: ERMIS USER MANUAL

ROLE: Faculty

FUNCTION: Grades: encode Prelim, Midterm and Final

PURPOSE: Pending period grades are saved for owned students in the current active period.

WHEN TO USE: When grades: encode prelim, midterm and final is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Grades → owned subject

STEPS:

1. Open Grades and the owned subject’s grade table.
2. Use the row Edit control. Confirm the student and subject.
3. Enter only the open, pending period fields: Prelim, Midterm or Final. Valid values are 50–100 or 1–5.
4. Click Save. Review the period value and calculated Final Grade when all three inputs exist.

EXPECTED RESULT: Pending period grades are saved for owned students in the current active period.

WHAT ERMIS DOES AUTOMATICALLY: Checks explicit ownership/current year and semester; enforces period restriction plus an Open deadline; calculates the arithmetic mean when all three grades are valid.

WHAT HAPPENS NEXT: Submit the relevant period for Registrar verification.

RELATED ROLE / NEXT ROLE: Submit the relevant period for Registrar verification.

IMPORTANT NOTES: Saved grades are not yet student-visible. Submitted/verified fields lock for Faculty. Mixed scales are accepted by the handler but no conversion rule exists: use the institution’s consistent scale. Grade history may be created when opening an authorized first-time editor.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P32-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/grade/index.php`; `admin/grade/manage_grade.php`; `admin/grade/update_grade.php`; `classes/Master.php:save_grade`; `classes/FacultySubjectStudents.php`

DATABASE TABLE(S): `subjects_history`, `faculty_student_subject`, `faculty_subject`, `subject_for_report`, `acad_info`, `grading_restriction`, `grade_submission_deadlines`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P33"></a>

## P33 — Submit a grading period

MANUAL: ERMIS USER MANUAL

ROLE: Faculty

FUNCTION: Submit a grading period

PURPOSE: Only valid nonblank pending grades for the selected owned subject/current period become submitted.

WHEN TO USE: When submit a grading period is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Grades → owned subject grade table

STEPS:

1. Check the period’s deadline/countdown and saved grades.
2. Use the displayed Submit Prelim for Verification, Submit Midterm for Verification or Submit Final for Verification control for the intended period.
3. Confirm its prompt. Read the submission result.
4. Check that the submitted period becomes locked while other open pending periods remain editable.

EXPECTED RESULT: Only valid nonblank pending grades for the selected owned subject/current period become submitted.

WHAT ERMIS DOES AUTOMATICALLY: Scopes by assignment and ledger ownership; records submitted_by and status; logs submission.

WHAT HAPPENS NEXT: Registrar reviews For Verification.

RELATED ROLE / NEXT ROLE: Registrar reviews For Verification.

IMPORTANT NOTES: Blank/invalid values are skipped; a successful no-new-valid-grades message does not mean all students were submitted. A restriction being Open alone is insufficient without an Open deadline.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P33-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/grade/manage_grade.php`; `classes/Master.php:submit_for_verification`

DATABASE TABLE(S): `subjects_history`, `subject_for_report`, `faculty_student_subject`, `grading_restriction`, `grade_submission_deadlines`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Complete role procedure index in operational order

Read access and Dashboard first; prepare prerequisites, process student records, complete subjects/grades/progression, then reports and session tasks. Every shared procedure below applies to this role; it is not an optional appendix.

- [P01 — Personnel sign in](01_GETTING_STARTED.md#p01) — SUBMIT; CURRENT AND REACHABLE.
- [P02 — Dashboard and navigation](01_GETTING_STARTED.md#p02) — VIEW; CURRENT AND REACHABLE.
- [P29 — Assign a subject to Faculty](05_FACULTY_WORKFLOW.md#p29) — ADD; CURRENT AND REACHABLE.
- [P30 — View or remove a Faculty subject assignment](05_FACULTY_WORKFLOW.md#p30) — VIEW, DELETE; CONDITIONAL / STATE DEPENDENT.
- [P31 — Manage Students in an owned subject](05_FACULTY_WORKFLOW.md#p31) — VIEW, ADD, DELETE; CONDITIONAL / STATE DEPENDENT.
- [P32 — Grades: encode Prelim, Midterm and Final](05_FACULTY_WORKFLOW.md#p32) — EDIT; CONDITIONAL / STATE DEPENDENT.
- [P33 — Submit a grading period](05_FACULTY_WORKFLOW.md#p33) — SUBMIT; CONDITIONAL / STATE DEPENDENT.
- [P39 — Read Announcements](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p39) — VIEW; CURRENT AND REACHABLE.
- [P45 — Notifications](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p45) — VIEW; CURRENT AND REACHABLE.
- [P46 — My Account](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p46) — EDIT; CURRENT AND REACHABLE.
- [P47 — Logout and inactivity](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p47) — SUBMIT; CURRENT AND REACHABLE.
