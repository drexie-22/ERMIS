# REGISTRAR WORKFLOW

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="P03"></a>

## P03 — Academic year, semester and report personnel

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Academic year, semester and report personnel

PURPOSE: The latest academic-information record controls the active period; report personnel are associated with the year and semester.

WHEN TO USE: When academic year, semester and report personnel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Dashboard → Edit

STEPS:

1. Click Edit in the current academic information banner.
2. In Update Academic Details choose Semester and enter School Year in YYYY-YYYY form.
3. Enter Enrollment Coordinator Designation and Records Staff Designation; select the corresponding active personnel.
4. Click Save. Reopen Dashboard and confirm the active year/semester.

EXPECTED RESULT: The latest academic-information record controls the active period; report personnel are associated with the year and semester.

WHAT ERMIS DOES AUTOMATICALLY: Logs period changes; a genuinely new year resets grading to Prelim open and Midterm/Final closed.

WHAT HAPPENS NEXT: Set grade deadlines and confirm curriculum; run Student Progression as a separate authorized action.

RELATED ROLE / NEXT ROLE: Set grade deadlines and confirm curriculum; run Student Progression as a separate authorized action.

IMPORTANT NOTES: Changing academic settings does not itself progress students, regenerate their IDs, enroll all subjects, or create all historical snapshots. Academic settings and personnel save through two requests; inspect both results. There is no standalone current Academic Year/ Semester maintenance sidebar.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P03-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/home.php`; `admin/info/manage_acad_info.php`; `classes/Master.php:save_acad_info`; `classes/Master.php:save_academic_year_personnel`

DATABASE TABLE(S): `acad_info`, `academic_year_personnel`, `grading_restriction`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P04"></a>

## P04 — Course List: view, create, edit and archive

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Course List: view, create, edit and archive

PURPOSE: The course is saved, updated or archived.

WHEN TO USE: When course list: view, create, edit and archive is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Course List

STEPS:

1. For a listed course choose Action → View to inspect Course Details.
2. For a new program click Create New; for a correction choose Action → Edit.
3. Select Department, enter Course and Description, and choose Status. Click Save.
4. To retire a course choose Action → Delete and review the archive confirmation; click Confirm Delete only for the intended course.

EXPECTED RESULT: The course is saved, updated or archived.

WHAT ERMIS DOES AUTOMATICALLY: Checks duplicate course names; archive marks the course deleted/inactive and preserves existing academic relationships.

WHAT HAPPENS NEXT: Configure its Subject List.

RELATED ROLE / NEXT ROLE: Configure its Subject List.

IMPORTANT NOTES: Department is an existing selector dependency; a standalone Department workflow is absent from current navigation. Inactive/archived courses are unavailable in public new enrollment.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P04-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/courses/index.php`; `admin/courses/manage_course.php`; `classes/Master.php:save_course`; `classes/Master.php:delete_course`

DATABASE TABLE(S): `course_list`, `department_list`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P05"></a>

## P05 — Subject List: view, create, edit and retire

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Subject List: view, create, edit and retire

PURPOSE: The curriculum subject is available according to its active status and selected program/year/semester.

WHEN TO USE: When subject list: view, create, edit and retire is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Subject List → All Subjects or a program

STEPS:

1. Open the appropriate subject list and use Action → View for an existing subject.
2. Click Create New or Action → Edit. Enter Subject Code, Descriptive Title and Units.
3. Choose Pre-Requisite, Year, Semester, Course and Status. Click Save.
4. For retirement use Action → Delete and read the confirmation. Complete password confirmation if shown.

EXPECTED RESULT: The curriculum subject is available according to its active status and selected program/year/semester.

WHAT ERMIS DOES AUTOMATICALLY: Checks subject identity and protects referenced academic records during deletion.

WHAT HAPPENS NEXT: Staff select eligible curriculum subjects during request processing, manual enrollment or progression.

RELATED ROLE / NEXT ROLE: Staff select eligible curriculum subjects during request processing, manual enrollment or progression.

IMPORTANT NOTES: The editor offers First Semester, Second Semester and Summer; progression offers Third Semester and rejects Summer. Report these inconsistent choices rather than assuming one universal semester list. A prerequisite may be a subject code or year standing.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P05-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/subjects/index.php`; `admin/subjects/subjectpercourse.php`; `admin/subjects/manage_subjects.php`; `classes/Master.php:save_subject`; `classes/Master.php:delete_subject`

DATABASE TABLE(S): `subject_list`, `course_list`, `year_level`, `subjects_history`, `subject_for_report`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P22"></a>

## P22 — Delete an unprocessed progression record

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Delete an unprocessed progression record

PURPOSE: The unprocessed progression tracking record is removed.

WHEN TO USE: When delete an unprocessed progression record is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Student Progression → Details

STEPS:

1. Open Details for the progression record.
2. If Delete Progression Record appears, confirm it belongs to the intended unprocessed entry.
3. Click Delete Progression Record and confirm the prompt.

EXPECTED RESULT: The unprocessed progression tracking record is removed.

WHAT ERMIS DOES AUTOMATICALLY: Rejects deletion of processed records to preserve applied history.

WHAT HAPPENS NEXT: Re-preview the appropriate target period when needed.

RELATED ROLE / NEXT ROLE: Re-preview the appropriate target period when needed.

IMPORTANT NOTES: This action does not reverse year-level promotion or delete academic history; Coordinator does not receive this action. The Master dispatcher requires a current-account password confirmation for every delete_ action, including this one.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P22-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/progression/index.php`; `classes/Master.php:delete_student_progression`

DATABASE TABLE(S): `student_progression`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P24"></a>

## P24 — Requirement definitions

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Requirement definitions

PURPOSE: The definition is created/updated; referenced definitions are archived when deleted.

WHEN TO USE: When requirement definitions is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Requirements → Requirements

STEPS:

1. Click Requirement Type, or use the listed Edit control for a definition.
2. Enter Requirement Name and Description; choose Applicable Student Type, Required / Optional and Status.
3. Optionally set Academic Year, Semester and Submission Deadline. Select Publish/update a Student announcement for this requirement deadline if needed.
4. Click Save. To retire a definition use Delete and confirm the displayed prompt.

EXPECTED RESULT: The definition is created/updated; referenced definitions are archived when deleted.

WHAT ERMIS DOES AUTOMATICALLY: Registrar may synchronize a Student deadline announcement; referenced type removal preserves submissions.

WHAT HAPPENS NEXT: Staff manage student checklists; Portal filters applicable active types by current year/semester.

RELATED ROLE / NEXT ROLE: Staff manage student checklists; Portal filters applicable active types by current year/semester.

IMPORTANT NOTES: Coordinator backend can manage definitions and the index accepts roles 1/2, but its normal menu leads to student checklists. Do not describe definition editing as a normal Coordinator sidebar workflow. Exact fixed checklist names must match requirement definitions for Manage / Upload to be available.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P24-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/requirements/index.php`; `admin/requirements/manage_type.php`; `classes/Master.php:save_requirement_type`; `classes/Master.php:delete_requirement_type`

DATABASE TABLE(S): `requirement_types`, `student_requirements`, `announcements`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P28"></a>

## P28 — Evaluation History supporting records: current limits

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Evaluation History supporting records: current limits

PURPOSE: Saved supporting records remain viewable/printable; successful maintenance is not supported by the current dispatcher.

WHEN TO USE: When evaluation history supporting records: current limits is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Student Details ? Evaluate ? Evaluation History

STEPS:

1. Open Evaluation History and read existing previous-school and credited-unit rows. Use View on a previous-school row to inspect its saved details.
2. Use Print for the displayed supporting history.
3. Add Record from previous school, Add Credited Unit, Edit Previous School and existing row Edit/Delete/Remove controls are present but their save/delete actions are incomplete; report failed maintenance to the maintainer.

EXPECTED RESULT: Saved supporting records remain viewable/printable; successful maintenance is not supported by the current dispatcher.

WHAT ERMIS DOES AUTOMATICALLY: Reads existing supporting records; does not establish a successful missing save action.

WHAT HAPPENS NEXT: Evaluator uses the separate current Edit Transferee Grades action for equivalent-subject credits.

RELATED ROLE / NEXT ROLE: Evaluator uses the separate current Edit Transferee Grades action for equivalent-subject credits.

IMPORTANT NOTES: save_student_subject_history, save_credited_units, save_transfer_history, save_record_ssh, delete_record_ssh and delete_credited are absent from Master dispatcher/functions. Do not instruct users that these old controls save successfully.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P28-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/evaluate/eval_history.php`; `admin/evaluate/view_record.php`; `admin/evaluate/manage_record.php`; `admin/evaluation_history/manage_evaluation_history.php`; `admin/evaluation_history/manage_credited_unit.php`; `admin/evaluation_history/manage_transfer_history.php`; `classes/Master.php`

DATABASE TABLE(S): `student_subject_history`, `credited_units`, `transfer_history`

VERIFICATION: BROKEN / INCOMPLETE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P34"></a>

## P34 — Grades: review and authorized corrections

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Grades: review and authorized corrections

PURPOSE: Grades are displayed in the selected student/year context; an authorized correction changes the stored row.

WHEN TO USE: When grades: review and authorized corrections is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Grades → program → academic year → student

STEPS:

1. Expand Grades and select the program, academic year and student.
2. Review Prelim, Midterm, Final, Final Grade and approval state.
3. For an authorized correction choose the row Edit control, correct the period value/remarks and click Save.
4. Recheck period verification and student-visible release after the correction.

EXPECTED RESULT: Grades are displayed in the selected student/year context; an authorized correction changes the stored row.

WHAT ERMIS DOES AUTOMATICALLY: save_grade recalculates the mean, resets a changed period to pending and resets final release if any period value changes.

WHAT HAPPENS NEXT: Changed grades require the applicable submission/verification workflow again.

RELATED ROLE / NEXT ROLE: Changed grades require the applicable submission/verification workflow again.

IMPORTANT NOTES: Registrar is not subject to Faculty deadline/ownership restrictions at save_grade. Registrar cannot submit as Faculty. The evaluator editor’s older Registrar correction path differs and does not perform this reset.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P34-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/grade/year_selection.php`; `admin/grade/student_selection.php`; `admin/grade/admin_grade.php`; `admin/grade/update_grade.php`; `classes/Master.php:save_grade`

DATABASE TABLE(S): `subjects_history`, `subject_list`, `academic_history`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P35"></a>

## P35 — For Verification: approve submitted periods

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: For Verification: approve submitted periods

PURPOSE: The selected submitted period(s) become verified; rows with all three valid verified periods are officially released.

WHEN TO USE: When for verification: approve submitted periods is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Grades → For Verification

STEPS:

1. Open For Verification and identify the Faculty, subject, period, academic year and semester group.
2. For one student click Approve Prelim, Approve Midterm or Approve Finals as displayed.
3. For the displayed subject/Faculty/period group click Approve All after reviewing that group.
4. Use Approve All Submitted only when all valid submitted periods across the system are intended. Confirm the prompt and review the result.

EXPECTED RESULT: The selected submitted period(s) become verified; rows with all three valid verified periods are officially released.

WHAT ERMIS DOES AUTOMATICALLY: Recalculates Final Grade, sets final_approval_status approved, reviewer/time and Passed/Failed, and makes released rows eligible for Portal/GWA.

WHAT HAPPENS NEXT: Student sees released grades; Faculty sees the new status. Individual approvals attempt email only when an active assigned Faculty has an email and notification delivery is configured; delivery is not guaranteed.

RELATED ROLE / NEXT ROLE: Student sees released grades; Faculty sees the new status. Individual approvals attempt email only when an active assigned Faculty has an email and notification delivery is configured; delivery is not guaranteed.

IMPORTANT NOTES: There is no separate Final Grade approval and no grade-rejection/return action in this queue. Approve All Submitted is global, not restricted by a visible selected year/course filter.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P35-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/grade/for_verification.php`; `classes/Master.php:approve_grade`; `classes/Master.php:approve_subject`; `classes/Master.php:approve_all_grades`; `classes/Master.php:_release_approved_periods`

DATABASE TABLE(S): `subjects_history`, `subject_for_report`, `users`, `user_notifications`, `user_actions`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P36"></a>

## P36 — Grade Submission Deadline: add, edit or delete

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Grade Submission Deadline: add, edit or delete

PURPOSE: The chosen deadline windows are saved, updated or deleted.

WHEN TO USE: When grade submission deadline: add, edit or delete is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Grade Submission Deadline

STEPS:

1. Click Create Deadline to open the deadline form. Confirm Academic Year and Semester.
2. Choose the intended Grading Period(s); enter Start Date and Time and Deadline Date and Time.
3. Click Save. Review Upcoming/Open/Closed and the countdown.
4. For an existing entry use Edit; its period/year/semester remain the original context. For removal use Delete and confirm.

EXPECTED RESULT: The chosen deadline windows are saved, updated or deleted.

WHAT ERMIS DOES AUTOMATICALLY: Computes status from the server clock; synchronizes Faculty deadline announcements; enables saved current-period nonclosed restrictions. On expiry disables that period and enables the next restriction.

WHAT HAPPENS NEXT: Faculty can encode/submit only while its period restriction is enabled and its own window is Open.

RELATED ROLE / NEXT ROLE: Faculty can encode/submit only while its period restriction is enabled and its own window is Open.

IMPORTANT NOTES: The closing instant is closed (now ≥ deadline). Deadline must be later than opening. Automatic next-period enablement does not bypass a missing/upcoming/closed next deadline. Automatic maintenance runs during requests, not a verified independent scheduler.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P36-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/deadline/index.php`; `admin/deadline/manage_deadline.php`; `classes/Master.php:save_deadline`; `classes/Master.php:evaluateGradingStatus`; `classes/Master.php:delete_deadline`

DATABASE TABLE(S): `grade_submission_deadlines`, `grading_restriction`, `announcements`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P37"></a>

## P37 — Activate/Deactivate Grade Input

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Activate/Deactivate Grade Input

PURPOSE: The period restriction flags are updated.

WHEN TO USE: When activate/deactivate grade input is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Dashboard → grading activity Edit

STEPS:

1. Click Edit in the grading restriction area.
2. Choose Open or Close separately for Prelim, Midterm and Final.
3. Click Save. Recheck the corresponding deadline windows.

EXPECTED RESULT: The period restriction flags are updated.

WHAT ERMIS DOES AUTOMATICALLY: Deadline evaluation may subsequently close expired flags and enable the next period.

WHAT HAPPENS NEXT: Faculty uses only periods with both an enabled flag and an Open deadline.

RELATED ROLE / NEXT ROLE: Faculty uses only periods with both an enabled flag and an Open deadline.

IMPORTANT NOTES: Calculated Final Grade has no independent input field or manual approval flag in the current dialog.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P37-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/info/manage_grade_act.php`; `classes/Master.php:save_grade_act`; `classes/Master.php:evaluateGradingStatus`

DATABASE TABLE(S): `grading_restriction`, `grade_submission_deadlines`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P38"></a>

## P38 — Announcements: publish, update, activate or archive

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Announcements: publish, update, activate or archive

PURPOSE: The announcement is saved and appears only to its applicable audience within its visibility dates.

WHEN TO USE: When announcements: publish, update, activate or archive is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Announcements

STEPS:

1. Click New Announcement or a listed Edit control.
2. Enter Title and Content; choose Category and Audience. Set publish/expiration dates and Status as appropriate.
3. Click Save. Check which roles receive the message.
4. Use Activate/Deactivate or Delete as displayed; read the archive confirmation.

EXPECTED RESULT: The announcement is saved and appears only to its applicable audience within its visibility dates.

WHAT ERMIS DOES AUTOMATICALLY: Filters active, nonarchived announcements by role and publication/expiration dates.

WHAT HAPPENS NEXT: Personnel and students read announcements in their respective menus.

RELATED ROLE / NEXT ROLE: Personnel and students read announcements in their respective menus.

IMPORTANT NOTES: Only Registrar manages announcements. System-generated grade-deadline announcements target Faculty; optional requirement-deadline announcements target Students. Do not manually duplicate these messages.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P38-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/announcements/index.php`; `admin/announcements/manage_announcement.php`; `classes/Master.php:save_announcement`; `classes/Master.php:toggle_announcement_status`; `classes/Master.php:delete_announcement`

DATABASE TABLE(S): `announcements`, `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P40"></a>

## P40 — User List: create or edit personnel

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: User List: create or edit personnel

PURPOSE: Personnel account details are saved.

WHEN TO USE: When user list: create or edit personnel is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: User List

STEPS:

1. Click Create New or Action → Edit.
2. Enter First Name, Middle Name, Last Name and Username. Set Password for a new account or leave it blank to preserve an existing password.
3. Choose User Type and Account Status; provide Faculty Email Address when relevant.
4. Click Save. Verify the listed role and status.

EXPECTED RESULT: Personnel account details are saved.

WHAT ERMIS DOES AUTOMATICALLY: Checks duplicate usernames and Faculty email format; logs create/update.

WHAT HAPPENS NEXT: Personnel uses Personnel login.

RELATED ROLE / NEXT ROLE: Personnel uses Personnel login.

IMPORTANT NOTES: The current creation selector has Registrar, Enrollment Coordinator, Academic Evaluator and Faculty; it does not create linked Student accounts. Backend save_users lacks a strict Registrar/self-only role/target gate: matrix records this enforcement gap rather than asserting secure denial.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P40-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/user/list.php`; `admin/user/manage_user.php`; `classes/Users.php:save_users`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P41"></a>

## P41 — User activation, deactivation, reset or delete

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: User activation, deactivation, reset or delete

PURPOSE: The account is activated/deactivated, its password is reset, or it is safely removed/deactivated.

WHEN TO USE: When user activation, deactivation, reset or delete is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: User List → Action

STEPS:

1. Use Activate for an inactive account or Deactivate for an active account; review the confirmation.
2. Use Reset Password only for the intended account, confirm and securely communicate the temporary password displayed in the result.
3. Use Delete only after reviewing account dependencies; complete current-password confirmation if requested.
4. Check account status and the result message.

EXPECTED RESULT: The account is activated/deactivated, its password is reset, or it is safely removed/deactivated.

WHAT ERMIS DOES AUTOMATICALLY: Reset marks must_change_password; referenced account deletion preserves dependency data.

WHAT HAPPENS NEXT: User changes password through their own account/Settings workflow.

RELATED ROLE / NEXT ROLE: User changes password through their own account/Settings workflow.

IMPORTANT NOTES: Reset uses the implementation’s displayed default password; never insert credentials into a screenshot/manual example. Student account activation is separate from enrollment approval and can make an otherwise pending linked account loggable. Activation/reset endpoints lack strict Registrar role guards.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P41-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/user/list.php`; `classes/Users.php:verify_user`; `classes/Users.php:toggle_status`; `classes/Users.php:reset_password`; `classes/Users.php:delete_users`

DATABASE TABLE(S): `users`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P42"></a>

## P42 — Position List: view and current limitation

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Position List: view and current limitation

PURPOSE: Existing position rows can be viewed; create/edit/delete are incomplete.

WHEN TO USE: When position list: view and current limitation is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Position List

STEPS:

1. Open Position List and review its current records.
2. Do not rely on Add New Position, Edit or Delete to complete a change in this build. Report the missing action to the maintainer.

EXPECTED RESULT: Existing position rows can be viewed; create/edit/delete are incomplete.

WHAT ERMIS DOES AUTOMATICALLY: No successful save/delete behavior is established for this module.

WHAT HAPPENS NEXT: Use Registrar/maintainer support to resolve the implementation issue.

RELATED ROLE / NEXT ROLE: Use Registrar/maintainer support to resolve the implementation issue.

IMPORTANT NOTES: Add New Position and Edit navigate to manage_position as a full page, while its handler binds to a uni_modal form. save_position/delete_position also have no Master dispatcher cases/functions. Do not teach successful position maintenance.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P42-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/user/position.php`; `admin/user/manage_position.php`; `classes/Master.php`

DATABASE TABLE(S): `position_list`

VERIFICATION: BROKEN / INCOMPLETE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P43"></a>

## P43 — Activity Logs

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Activity Logs

PURPOSE: Recorded actions and system activities are available for review.

WHEN TO USE: When activity logs is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Activity Logs

STEPS:

1. Open Activity Logs.
2. Use the displayed search, User, Role, Module, Activity type and date filters to narrow records.
3. Read All Activities, Students, Faculty, Staff and System Activities, including timestamps and affected records.
4. Check Active Users/recent activity when investigating a workflow.

EXPECTED RESULT: Recorded actions and system activities are available for review.

WHAT ERMIS DOES AUTOMATICALLY: Logs selected authentication, enrollment, subject, progression, requirements and deadline events; heartbeat tracks recent authenticated activity.

WHAT HAPPENS NEXT: Use the record to investigate discrepancies with the responsible role.

RELATED ROLE / NEXT ROLE: Use the record to investigate discrepancies with the responsible role.

IMPORTANT NOTES: Not every historical/direct SQL handler calls log_action. An absent log is not proof no change occurred. Filters and tabs are enumerated in the field reference; no export/print control should be invented.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P43-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/activity_logs/index.php`; `classes/Master.php:log_action`; `classes/Login.php`; `config.php`

DATABASE TABLE(S): `user_actions`, `users`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P44"></a>

## P44 — Back Up Database

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Back Up Database

PURPOSE: A timestamped backup SQL file is downloaded when the configured dump program is available.

WHEN TO USE: When back up database is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. The record must also meet the state/ownership conditions stated below.

STARTING PAGE: Back Up Database

STEPS:

1. Click Back Up Database using the Registrar account.
2. Wait for the SQL download and save it to an institution-approved location.
3. If Backup failed appears, retain the failure message and have the maintainer inspect the PHP error log and command-line system check.

EXPECTED RESULT: A timestamped backup SQL file is downloaded when the configured dump program is available.

WHAT ERMIS DOES AUTOMATICALLY: Checks Registrar type/login_type; creates and cleans a temporary database dump.

WHAT HAPPENS NEXT: Handle storage/restore according to the institution’s backup policy.

RELATED ROLE / NEXT ROLE: Handle storage/restore according to the institution’s backup policy.

IMPORTANT NOTES: Backup was source-reviewed only: the isolated router deliberately blocks this root endpoint and process-execution functions. This manual does not provide a restore feature absent from the UI.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P44-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `backup_db.php`; `classes/DatabaseDump.php`

DATABASE TABLE(S): `All configured database tables`

VERIFICATION: CONDITIONAL / STATE DEPENDENT. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="P54"></a>

## P54 — Requirements management tabs: upload, review and archive

MANUAL: ERMIS USER MANUAL

ROLE: Registrar

FUNCTION: Requirements management tabs: upload, review and archive

PURPOSE: Document upload sets Submitted; review updates status; archive preserves the row/file but hides it from active lists.

WHEN TO USE: When requirements management tabs: upload, review and archive is needed in the operational sequence.

PREREQUISITES: An active personnel account with the role shown above; any referenced student, curriculum, period or assignment must already exist. 

STARTING PAGE: Requirements ? Requirements

STEPS:

1. Use Requirement Types, Student Requirements, Pending, Submitted, Verified, Incomplete, Rejected / Needs Resubmission or Transferee Requirements tabs. For submissions choose Student and click Filter.
2. Click Upload Document. Select Student and Requirement, choose Document and click Save.
3. For an existing submission click Review, read/download the document, choose Status and Remarks, then Save.
4. To retire a submission use the archive icon (Archive requirement submission), read the confirmation, provide the current account password and click Confirm Delete.

EXPECTED RESULT: Document upload sets Submitted; review updates status; archive preserves the row/file but hides it from active lists.

WHAT ERMIS DOES AUTOMATICALLY: Enforces staff role, file type/MIME/size and ownership context; stores reviewer/time for Verified, Rejected or Needs Resubmission; logs changes.

WHAT HAPPENS NEXT: Staff/student readers show the applicable current status; personnel follow up missing/resubmission items.

RELATED ROLE / NEXT ROLE: Staff/student readers show the applicable current status; personnel follow up missing/resubmission items.

IMPORTANT NOTES: Maximum file size is 15 MB (15 ? 1024 ? 1024 bytes). Allowed extensions: pdf, doc, docx, xls, xlsx, jpg, jpeg, png, gif, zip, rar, txt, rtf, ppt, pptx. PHP upload limits can be smaller. Status review does not create a Student notification in its current handler. Coordinator root menu opens the fixed batch checklist; backend/root definition/submission manager access also admits role 2, recorded separately in permissions.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: P54-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `admin/requirements/index.php`; `admin/requirements/manage_submission.php`; `classes/Master.php:upload_student_requirement`; `classes/Master.php:update_student_requirement_status`; `classes/Master.php:delete_student_requirement`

DATABASE TABLE(S): `student_requirements`, `requirement_types`, `student_list`, `user_actions`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Complete role procedure index in operational order

Read access and Dashboard first; prepare prerequisites, process student records, complete subjects/grades/progression, then reports and session tasks. Every shared procedure below applies to this role; it is not an optional appendix.

- [P01 — Personnel sign in](01_GETTING_STARTED.md#p01) — SUBMIT; CURRENT AND REACHABLE.
- [P02 — Dashboard and navigation](01_GETTING_STARTED.md#p02) — VIEW; CURRENT AND REACHABLE.
- [P03 — Academic year, semester and report personnel](02_REGISTRAR_WORKFLOW.md#p03) — EDIT; CURRENT AND REACHABLE.
- [P04 — Course List: view, create, edit and archive](02_REGISTRAR_WORKFLOW.md#p04) — VIEW, ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P05 — Subject List: view, create, edit and retire](02_REGISTRAR_WORKFLOW.md#p05) — VIEW, ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P06 — Personnel New Student record](06_CROSS_ROLE_PROCEDURES.md#p06) — ADD; CURRENT AND REACHABLE.
- [P07 — Student List and historical batches](06_CROSS_ROLE_PROCEDURES.md#p07) — VIEW; CURRENT AND REACHABLE.
- [P08 — Student Details: edit personal information](06_CROSS_ROLE_PROCEDURES.md#p08) — EDIT; CURRENT AND REACHABLE.
- [P09 — Academic records: add, edit and delete](06_CROSS_ROLE_PROCEDURES.md#p09) — ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P10 — Update student academic status](06_CROSS_ROLE_PROCEDURES.md#p10) — EDIT; CURRENT AND REACHABLE.
- [P11 — Student Details: print or delete/archive](06_CROSS_ROLE_PROCEDURES.md#p11) — PRINT, DELETE; CURRENT AND REACHABLE.
- [P12 — Enrollment Requests: locate and review](06_CROSS_ROLE_PROCEDURES.md#p12) — VIEW, EDIT; CURRENT AND REACHABLE.
- [P13 — Approve a regular enrollment request](06_CROSS_ROLE_PROCEDURES.md#p13) — APPROVE; CONDITIONAL / STATE DEPENDENT.
- [P14 — Reject a request](06_CROSS_ROLE_PROCEDURES.md#p14) — REJECT; CONDITIONAL / STATE DEPENDENT.
- [P17 — Print enrollment assessment](06_CROSS_ROLE_PROCEDURES.md#p17) — PRINT; CURRENT AND REACHABLE.
- [P18 — Manually add subjects](06_CROSS_ROLE_PROCEDURES.md#p18) — ADD; CONDITIONAL / STATE DEPENDENT.
- [P19 — Auto-enroll remaining eligible subjects](06_CROSS_ROLE_PROCEDURES.md#p19) — ADD; CONDITIONAL / STATE DEPENDENT.
- [P20 — Edit or remove a subject enrollment](06_CROSS_ROLE_PROCEDURES.md#p20) — EDIT, DELETE; CURRENT AND REACHABLE.
- [P21 — Student Progression: preview, apply and inspect](06_CROSS_ROLE_PROCEDURES.md#p21) — VIEW, SUBMIT; CONDITIONAL / STATE DEPENDENT.
- [P22 — Delete an unprocessed progression record](02_REGISTRAR_WORKFLOW.md#p22) — DELETE; CONDITIONAL / STATE DEPENDENT.
- [P23 — Student Requirements: review and manage a checklist](06_CROSS_ROLE_PROCEDURES.md#p23) — VIEW, EDIT, SUBMIT; CURRENT AND REACHABLE.
- [P24 — Requirement definitions](02_REGISTRAR_WORKFLOW.md#p24) — ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P25 — Evaluation Form and Evaluation History](04_EVALUATOR_WORKFLOW.md#p25) — VIEW, PRINT; CURRENT AND REACHABLE.
- [P26 — Edit evaluation information](04_EVALUATOR_WORKFLOW.md#p26) — EDIT; CURRENT AND REACHABLE.
- [P28 — Evaluation History supporting records: current limits](02_REGISTRAR_WORKFLOW.md#p28) — VIEW, PRINT; BROKEN / INCOMPLETE.
- [P29 — Assign a subject to Faculty](05_FACULTY_WORKFLOW.md#p29) — ADD; CURRENT AND REACHABLE.
- [P30 — View or remove a Faculty subject assignment](05_FACULTY_WORKFLOW.md#p30) — VIEW, DELETE; CONDITIONAL / STATE DEPENDENT.
- [P34 — Grades: review and authorized corrections](02_REGISTRAR_WORKFLOW.md#p34) — VIEW, EDIT; CURRENT AND REACHABLE.
- [P35 — For Verification: approve submitted periods](02_REGISTRAR_WORKFLOW.md#p35) — APPROVE; CONDITIONAL / STATE DEPENDENT.
- [P36 — Grade Submission Deadline: add, edit or delete](02_REGISTRAR_WORKFLOW.md#p36) — VIEW, ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P37 — Activate/Deactivate Grade Input](02_REGISTRAR_WORKFLOW.md#p37) — EDIT; CURRENT AND REACHABLE.
- [P38 — Announcements: publish, update, activate or archive](02_REGISTRAR_WORKFLOW.md#p38) — VIEW, ADD, EDIT, DELETE; CURRENT AND REACHABLE.
- [P40 — User List: create or edit personnel](02_REGISTRAR_WORKFLOW.md#p40) — VIEW, ADD, EDIT; CURRENT AND REACHABLE.
- [P41 — User activation, deactivation, reset or delete](02_REGISTRAR_WORKFLOW.md#p41) — EDIT, DELETE; CURRENT AND REACHABLE.
- [P42 — Position List: view and current limitation](02_REGISTRAR_WORKFLOW.md#p42) — VIEW; BROKEN / INCOMPLETE.
- [P43 — Activity Logs](02_REGISTRAR_WORKFLOW.md#p43) — VIEW; CURRENT AND REACHABLE.
- [P44 — Back Up Database](02_REGISTRAR_WORKFLOW.md#p44) — EXPORT; CONDITIONAL / STATE DEPENDENT.
- [P45 — Notifications](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p45) — VIEW; CURRENT AND REACHABLE.
- [P46 — My Account](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p46) — EDIT; CURRENT AND REACHABLE.
- [P47 — Logout and inactivity](08_ACCOUNT_NOTIFICATIONS_LOGOUT.md#p47) — SUBMIT; CURRENT AND REACHABLE.
- [P48 — Student Profile report: filter, print and Excel](07_REPORTS_AND_EXPORTS.md#p48) — VIEW, EXPORT, PRINT; CURRENT AND REACHABLE.
- [P49 — Enrollment Report: filter, print and Excel](07_REPORTS_AND_EXPORTS.md#p49) — VIEW, EXPORT, PRINT; CURRENT AND REACHABLE.
- [P50 — Promotional Report: filter, print and Excel](07_REPORTS_AND_EXPORTS.md#p50) — VIEW, EXPORT, PRINT; CURRENT AND REACHABLE.
- [P54 — Requirements management tabs: upload, review and archive](02_REGISTRAR_WORKFLOW.md#p54) — VIEW, SUBMIT, EDIT, APPROVE, REJECT, DELETE; CURRENT AND REACHABLE.
