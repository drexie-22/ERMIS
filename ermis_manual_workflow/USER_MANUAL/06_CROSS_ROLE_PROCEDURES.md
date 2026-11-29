# CROSS ROLE PROCEDURES

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P06"></a>

## P06 — Personnel New Student record

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Personnel New Student record

PURPOSE: A personnel-created student record and current-period academic snapshot exist.

WHEN TO USE: When personnel new student record is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: New Student

STEPS:

1. Open New Student for a student who does not already have a record.
2. Complete the staff form’s personal/contact, geographic address, school background and parent/guardian groups. Choose Course, Year and academic Status as appropriate.
3. Enter 11-digit Mobile # and Guardian Contact Number beginning with 09; review all required fields.
4. Click Save Student Details. Confirm the resulting STUDENT DETAILS page and generated Student ID.

EXPECTED RESULT: A personnel-created student record and current-period academic snapshot exist.

WHAT ERMIS DOES AUTOMATICALLY: Generates a permanent year-prefixed ID immediately, checks duplicate identity, normalizes descriptive text and creates academic_history.

WHAT HAPPENS NEXT: Add appropriate subjects and academic records; provide account assistance through the established account process.

RELATED ROLE / NEXT ROLE: Add appropriate subjects and academic records; provide account assistance through the established account process.

IMPORTANT NOTES: This is a staff-record path, distinct from processing a public application. It does not create an enrollment request or Student Portal account. The commented Create Student Account button has no current user workflow. Applicant form instructions appear only in the Student Manual.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P06-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/manage_student.php`; `classes/Master.php:save_student`; `classes/StudentId.php`; `classes/EnrollmentFields.php`

DATABASE TABLE(S): `student_list`, `academic_history`, `acad_info`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P07"></a>

## P07 — Student List and historical batches

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator; Evaluator / Records Personnel

FUNCTION: Student List and historical batches

PURPOSE: The record opens in its selected academic context.

WHEN TO USE: When student list and historical batches is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Student List

STEPS:

1. Open All Students or the available program group. Select the Academic Year/batch before interpreting year level.
2. In a program batch use the semester and year-level selectors if present; use table Search and pagination to locate the student.
3. Choose the row’s View/available record link. Registrar and Coordinator open STUDENT DETAILS; Evaluator opens Evaluation Form.
4. Use Back to List or Back to Student Lists to return to the same workflow.

EXPECTED RESULT: The record opens in its selected academic context.

WHAT ERMIS DOES AUTOMATICALLY: Derives period membership and standing from historical records/enrollment ledgers instead of replacing old years with current master standing.

WHAT HAPPENS NEXT: Personnel process academic/subject changes; Evaluator edits authorized evaluation information.

RELATED ROLE / NEXT ROLE: Personnel process academic/subject changes; Evaluator edits authorized evaluation information.

IMPORTANT NOTES: All Students, per-program batches and per-entry views have different context selectors. Missing historical standing is Not recorded; do not infer it from a current year.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P07-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/index.php`; `admin/students/studentpercourse.php`; `admin/students/studentperyear.php`; `admin/students/studentPerEntry.php`; `classes/AcademicHistory.php`; `classes/StudentAcademicProfile.php`; `admin/index.php`

DATABASE TABLE(S): `student_list`, `academic_history`, `subject_for_report`, `enrollment_requests`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P08"></a>

## P08 — Student Details: edit personal information

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Student Details: edit personal information

PURPOSE: The master student information is updated.

WHEN TO USE: When student details: edit personal information is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Student List → STUDENT DETAILS

STEPS:

1. Click Edit Details. Confirm the student and context shown.
2. Correct the editable personal/contact, school and parent/guardian information. Re-select geographic addresses if legacy text cannot be resolved.
3. Keep the permanent Student ID. Click Save Student Details and verify the updated details.

EXPECTED RESULT: The master student information is updated.

WHAT ERMIS DOES AUTOMATICALLY: Keeps the existing permanent ID even if a crafted request supplies another number; validates mobile/address and normalizes descriptive text.

WHAT HAPPENS NEXT: Other screens read the updated identity/contact information.

RELATED ROLE / NEXT ROLE: Other screens read the updated identity/contact information.

IMPORTANT NOTES: Historical academic year/course/year-level views come from snapshots. Editing master information is not Student Progression.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P08-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/view_student.php`; `admin/students/manage_student.php`; `classes/Master.php:save_student`; `classes/StudentAddress.php`

DATABASE TABLE(S): `student_list`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P09"></a>

## P09 — Academic records: add, edit and delete

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Academic records: add, edit and delete

PURPOSE: The academic record is saved or safely removed/archived according to references.

WHEN TO USE: When academic records: add, edit and delete is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: STUDENT DETAILS → Academic History

STEPS:

1. Click Add Academic for a returning student or a missing authorized academic-period record.
2. Complete Date of Registration, Course, Semester, Year, Academic Year and Status using the modal’s current labels. Click Save.
3. For a correction select the academic row’s Action → Edit.
4. For removal choose Action → Delete, review the confirmation and provide the current account password when requested.

EXPECTED RESULT: The academic record is saved or safely removed/archived according to references.

WHAT ERMIS DOES AUTOMATICALLY: Preserves referenced academic history; loads period snapshots for later lists and reports.

WHAT HAPPENS NEXT: Assign curriculum subjects for that saved period; Faculty prepares rosters.

RELATED ROLE / NEXT ROLE: Assign curriculum subjects for that saved period; Faculty prepares rosters.

IMPORTANT NOTES: An existing student has no current self-service returning enrollment route. Staff use the existing student record; do not create a duplicate identity. Deletion is not a way to undo applied progression.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P09-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/manage_academic.php`; `admin/students/view_student.php`; `classes/Master.php:save_academic`; `classes/Master.php:delete_academic`

DATABASE TABLE(S): `academic_history`, `student_list`, `subjects_history`, `subject_for_report`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P10"></a>

## P10 — Update student academic status

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Update student academic status

PURPOSE: The academic standing/status changes.

WHEN TO USE: When update student academic status is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: STUDENT DETAILS → Update Status

STEPS:

1. Click Update Status.
2. Choose the appropriate academic status in the modal. Review it against the student’s record.
3. Click Save and verify the status displayed.

EXPECTED RESULT: The academic standing/status changes.

WHAT ERMIS DOES AUTOMATICALLY: Records the status change in Activity Logs.

WHAT HAPPENS NEXT: Use the appropriate historical snapshot when reporting an older period.

RELATED ROLE / NEXT ROLE: Use the appropriate historical snapshot when reporting an older period.

IMPORTANT NOTES: Academic statuses are New, Regular, Irregular, Returnee, Transferred In, Failed, Transferred Out, Drop out and Graduated. These are distinct from request status, account activation and student_type regular/transferee.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P10-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/update_status.php`; `classes/Master.php:update_student_status`

DATABASE TABLE(S): `student_list`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P11"></a>

## P11 — Student Details: print or delete/archive

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Student Details: print or delete/archive

PURPOSE: Print prepares the student record; deletion preserves dependent academic data where required.

WHEN TO USE: When student details: print or delete/archive is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: STUDENT DETAILS

STEPS:

1. For a paper record click Print and review the browser print preview.
2. For removal click Delete only after identifying the record.
3. Review the confirmation and complete current-account password confirmation where requested. Confirm Delete.
4. Read the result; referenced records may be archived instead of physically removed.

EXPECTED RESULT: Print prepares the student record; deletion preserves dependent academic data where required.

WHAT ERMIS DOES AUTOMATICALLY: Checks references and logs the resulting delete/archive action.

WHAT HAPPENS NEXT: Return to Student List and verify the intended record state.

RELATED ROLE / NEXT ROLE: Return to Student List and verify the intended record state.

IMPORTANT NOTES: Never delete a student to resolve an enrollment, grade or progression issue. Audit work did not execute removal or change production data.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P11-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/view_student.php`; `classes/Master.php:delete_student`; `classes/Master.php:archive_student`; `dist/js/script.js`

DATABASE TABLE(S): `student_list`, `academic_history`, `enrollment_requests`, `subjects_history`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P12"></a>

## P12 — Enrollment Requests: locate and review

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Enrollment Requests: locate and review

PURPOSE: The staff review page opens; eligible regular requests can move to Under Review.

WHEN TO USE: When enrollment requests: locate and review is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Enrollment Requests

STEPS:

1. Choose My Queue, History or All Visible. Read the Period column to identify academic year and semester; the current list has no year/semester filter controls.
2. Locate a regular request and click Review. Coordinator may also review a transferee forwarded by Evaluator.
3. Read student identity, guardian contact, period, account status and request status. Inspect the subject list and blocked-prerequisite messages.
4. For a regular Pending Review/Submitted request click Set Under Review when staff review begins.

EXPECTED RESULT: The staff review page opens; eligible regular requests can move to Under Review.

WHAT ERMIS DOES AUTOMATICALLY: Filters queues by role and type/stage; checks state again at the action endpoint.

WHAT HAPPENS NEXT: Review subject selection and requirements, then Approve or Reject.

RELATED ROLE / NEXT ROLE: Review subject selection and requirements, then Approve or Reject.

IMPORTANT NOTES: Registrar cannot approve/reject a transferee request; Coordinator must wait for forwarding. Password display is masked/account information, not a recoverable plaintext password.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P12-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/index.php`; `admin/enrollment/review.php`; `classes/Ajax.php:get_enrollment_requests`; `classes/Ajax.php:set_under_review`; `classes/EnrollmentWorkflow.php`

DATABASE TABLE(S): `enrollment_requests`, `student_list`, `users`, `enrollment_request_subjects`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P13"></a>

## P13 — Approve a regular enrollment request

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Approve a regular enrollment request

PURPOSE: Request becomes Approved / Enrolled, confirmed subjects appear in the student ledger, and the linked account becomes active.

WHEN TO USE: When approve a regular enrollment request is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Enrollment Requests → Review

STEPS:

1. Confirm the regular request is Pending Review, Submitted or Under Review.
2. Review applicable requirements through Student Requirements and resolve concerns under school policy.
3. Check at least one selectable eligible curriculum subject; gray Blocked rows cannot be selected. Enter Remarks if needed.
4. Click Approve and read the result. This control sends the decision immediately; review your selection before clicking.

EXPECTED RESULT: Request becomes Approved / Enrolled, confirmed subjects appear in the student ledger, and the linked account becomes active.

WHAT ERMIS DOES AUTOMATICALLY: Rechecks course/year/semester, subject eligibility and duplicates; assigns a missing NEW_STUDENT_PORTAL ID; stores confirmed subjects/units and an academic snapshot; activates linked student users and creates an approval notification within the transaction.

WHAT HAPPENS NEXT: Student signs in using the chosen Portal Username and password; Faculty subsequently claims eligible subject students.

RELATED ROLE / NEXT ROLE: Student signs in using the chosen Portal Username and password; Faculty subsequently claims eligible subject students.

IMPORTANT NOTES: Approval does not automatically select every subject. At least one eligible subject is mandatory. No requirement-completeness condition exists in approve_enrollment: incomplete documents need staff handling, not an invented system block.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P13-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `classes/Ajax.php:approve_enrollment`; `classes/EnrollmentWorkflow.php`; `classes/StudentId.php`; `classes/PrerequisiteService.php`; `admin/enrollment/review.php`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `student_list`, `subject_for_report`, `academic_history`, `users`, `student_notifications`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P14"></a>

## P14 — Reject a request

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Reject a request

PURPOSE: The request becomes Rejected with reviewer, review date and remarks.

WHEN TO USE: When reject a request is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Enrollment Requests → Review

STEPS:

1. Confirm your role may decide this request at its present stage.
2. Enter the rejection reason in Remarks.
3. Click Reject and read the result. This control sends the decision immediately.

EXPECTED RESULT: The request becomes Rejected with reviewer, review date and remarks.

WHAT ERMIS DOES AUTOMATICALLY: Records a student enrollment-rejection notification.

WHAT HAPPENS NEXT: Personnel communicate the decision and next steps to the applicant.

RELATED ROLE / NEXT ROLE: Personnel communicate the decision and next steps to the applicant.

IMPORTANT NOTES: Rejection does not activate a pending account. There is no current public application-status tracker. A duplicate applicant with an existing portal account is told to use login even when that account is inactive; resubmission therefore needs staff assistance.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P14-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/review.php`; `classes/Ajax.php:reject_enrollment`; `classes/Login.php:submit_enrollment_form`

DATABASE TABLE(S): `enrollment_requests`, `student_notifications`, `users`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P17"></a>

## P17 — Print enrollment assessment

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Print enrollment assessment

PURPOSE: The assessment renders two saved-data copies with subject units.

WHEN TO USE: When print enrollment assessment is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Enrollment Requests → Review → Print Assessment

STEPS:

1. Open the authorized request review.
2. Click Print Assessment. Confirm the application/student identifier, period and saved subject set.
3. The page opens the browser print dialog automatically. Use PRINT ASSESSMENT to reopen it if needed; CLOSE returns from the assessment.

EXPECTED RESULT: The assessment renders two saved-data copies with subject units.

WHAT ERMIS DOES AUTOMATICALLY: Reads saved request subjects; uses Application No. when a permanent Student ID has not yet been assigned.

WHAT HAPPENS NEXT: Provide the printed assessment according to institutional processing.

RELATED ROLE / NEXT ROLE: Provide the printed assessment according to institutional processing.

IMPORTANT NOTES: Printing does not enroll subjects. The public submission success dialog has only CLOSE; do not teach an applicant-facing Print Assessment button. Student ownership/token access exists in the endpoint but has no current Portal menu.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P17-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/enrollment/review.php`; `student/evaluation_print.php`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `subject_list`, `enrollment_evaluation_events`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P18"></a>

## P18 — Manually add subjects

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Manually add subjects

PURPOSE: Selected eligible subjects are recorded in the selected period.

WHEN TO USE: When manually add subjects is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: STUDENT DETAILS → Add Subject

STEPS:

1. Confirm the selected academic year/semester and academic snapshot. Click Add Subject.
2. Review semester/year context and available curriculum subjects. Select the subjects to enroll.
3. Read prerequisite reasons; leave blocked subjects unselected. Click Save.
4. Review Added / Already assigned and the updated subject table.

EXPECTED RESULT: Selected eligible subjects are recorded in the selected period.

WHAT ERMIS DOES AUTOMATICALLY: Resolves trusted snapshot context, validates curriculum and prerequisites, skips duplicates, creates ledger entries and missing grade-history rows.

WHAT HAPPENS NEXT: Faculty may assign eligible students to their own subject roster.

RELATED ROLE / NEXT ROLE: Faculty may assign eligible students to their own subject roster.

IMPORTANT NOTES: Student cannot add/drop subjects. Missing trusted historical course/year context blocks writes rather than substituting current master standing.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P18-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/manage_subject_history.php`; `classes/StudentSubjectContext.php`; `classes/Master.php:save_subject_for_report`; `classes/PrerequisiteService.php`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `academic_history`, `subject_list`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P19"></a>

## P19 — Auto-enroll remaining eligible subjects

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Auto-enroll remaining eligible subjects

PURPOSE: Only unassigned eligible curriculum subjects are added.

WHEN TO USE: When auto-enroll remaining eligible subjects is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: STUDENT DETAILS → Subjects

STEPS:

1. Confirm the intended academic snapshot and semester.
2. Click Auto-Enroll Subjects for the displayed year. Review and confirm the prompt.
3. Read the Added, skipped/already assigned and blocked result; inspect the resulting subject table.

EXPECTED RESULT: Only unassigned eligible curriculum subjects are added.

WHAT ERMIS DOES AUTOMATICALLY: Checks prerequisites and duplicate enrollments; creates subject and missing grade-history records.

WHAT HAPPENS NEXT: Resolve blocked prerequisites through approved academic records; rerun only when warranted.

RELATED ROLE / NEXT ROLE: Resolve blocked prerequisites through approved academic records; rerun only when warranted.

IMPORTANT NOTES: This is an explicit bulk action. Student Progression performs its own automatic subject enrollment; staff need not manually repeat that work.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P19-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/view_student.php`; `classes/Master.php:auto_enroll_subjects`; `classes/StudentSubjectContext.php`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `subject_list`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P20"></a>

## P20 — Edit or remove a subject enrollment

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Edit or remove a subject enrollment

PURPOSE: The enrollment ledger row is updated or removed.

WHEN TO USE: When edit or remove a subject enrollment is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: STUDENT DETAILS → Subjects row Action

STEPS:

1. Use Action → Edit to correct Semester or Year Level. Click Save and verify the row.
2. To remove an erroneous enrollment choose Action → Delete and confirm the displayed removal prompt.
3. Recheck both the subject table and grade records after correction.

EXPECTED RESULT: The enrollment ledger row is updated or removed.

WHAT ERMIS DOES AUTOMATICALLY: Logs a dropped subject; removal deletes the ledger entry.

WHAT HAPPENS NEXT: Personnel verify downstream roster/grade consistency.

RELATED ROLE / NEXT ROLE: Personnel verify downstream roster/grade consistency.

IMPORTANT NOTES: edit_subject_for_report updates ledger metadata without the full prerequisite/context validation used for additions. delete_subject_for_report does not also remove subjects_history or faculty_student_subject. Do not promise synchronized grade/roster deletion.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P20-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/students/edit_subject_for_report.php`; `admin/students/view_student.php`; `classes/Master.php:edit_subject_for_report`; `classes/Master.php:delete_subject_for_report`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `faculty_student_subject`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P21"></a>

## P21 — Student Progression: preview, apply and inspect

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Student Progression: preview, apply and inspect

PURPOSE: Eligible students advance one year level and receive a target-period academic snapshot and eligible curriculum subjects.

WHEN TO USE: When student progression: preview, apply and inspect is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Student Progression

STEPS:

1. Choose Course, target Academic Year and Semester. The target year must already exist in Registrar academic information.
2. Click Preview Progression. Review Eligible, Cannot Progress, Already Processed, Excluded and Final Year tabs.
3. Open Details for reasons and subject eligibility. Review all students in the chosen course scope.
4. Click Apply Progression and confirm the displayed prompt only when the whole eligible scope is intended.
5. Read the promoted and subject added/blocked/existing totals; inspect Details and the target-period Student List.

EXPECTED RESULT: Eligible students advance one year level and receive a target-period academic snapshot and eligible curriculum subjects.

WHAT ERMIS DOES AUTOMATICALLY: Keeps Student IDs, preserves older snapshots, skips students already having target-year history, excludes inactive terminal statuses and final-year students; automatically enrolls eligible target subjects and stores blocked reasons.

WHAT HAPPENS NEXT: Faculty establishes target subject ownership; students see updated master year and new ledger subjects.

RELATED ROLE / NEXT ROLE: Faculty establishes target subject ownership; students see updated master year and new ledger subjects.

IMPORTANT NOTES: A missing/failed prerequisite blocks that subject, not promotion itself. Preview uses current master students rather than a selected source-year cohort. The backend checks target-year existence, not chronological next-year adjacency: select the intended next year carefully. Summer is rejected. Applying progression does not change the global active period or create a new enrollment request.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P21-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/progression/index.php`; `classes/Master.php:progress_preview`; `classes/Master.php:update_student_progression`; `classes/ProgressionSubjectEnrollment.php`

DATABASE TABLE(S): `student_progression`, `student_list`, `academic_history`, `subject_for_report`, `subjects_history`, `subject_list`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P23"></a>

## P23 — Student Requirements: review and manage a checklist

MANUAL: ERMIS USER MANUAL

ROLE: Registrar; Enrollment Coordinator

FUNCTION: Student Requirements: review and manage a checklist

PURPOSE: Staff save a checklist status or document; the student’s applicable Portal list can show it.

WHEN TO USE: When student requirements: review and manage a checklist is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Registrar Requirements → Student Requirements; Coordinator Requirements

STEPS:

1. Choose View for the batch, then View Requirements for the student.
2. Read Total Requirements, Submitted, Pending, Missing and Complete/Incomplete summaries.
3. Click Manage / Upload beside an available requirement. Choose Status, optionally attach Document and enter Remarks.
4. Click Save. Reopen the checklist and confirm status/filename. Download an existing document through its filename link.

EXPECTED RESULT: Staff save a checklist status or document; the student’s applicable Portal list can show it.

WHAT ERMIS DOES AUTOMATICALLY: Validates batch membership, student type and active requirement; uploads set status Submitted; records status/reviewer details and logs.

WHAT HAPPENS NEXT: Staff review Submitted/Under Review items and record Verified, Rejected or Needs Resubmission as appropriate.

RELATED ROLE / NEXT ROLE: Staff review Submitted/Under Review items and record Verified, Rejected or Needs Resubmission as appropriate.

IMPORTANT NOTES: Regular checklist: FORM 138, FORM 137, PSA BIRTH CERTIFICATE, DIPLOMA, GOOD MORAL / BRGY. CLEARANCE. Transferee: FORM 138, FORM 137, HONORABLE DISMISSAL, OTR. The fixed personnel checklist differs from Portal’s dynamic applicable types. Complete counts Submitted and Verified alike; Under Review and Not Applicable count Pending. No student upload control exists.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P23-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/requirements/students.php`; `admin/requirements/manage_student_requirement.php`; `classes/StudentRequirements.php`; `classes/Master.php:save_student_requirement_checklist`; `admin/requirements/download.php`

DATABASE TABLE(S): `requirement_types`, `student_requirements`, `student_list`, `academic_history`, `enrollment_requests`, `student_notifications`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Handoff reference

Read [cross-role workflows](../02_CROSS_ROLE_WORKFLOWS.md) together with the numbered procedures above. Applicant completion instructions are in the separate Student Manual.
