# Verified business rules

Confidence describes source certainty, not a claim that a business-changing action was executed. Live UI is checked in the isolated database; production data was not changed. All rules below cite the current implementation.

## BR01 — Student ID generation

RULE: Student ID generation

ROLE(S): Registrar; Enrollment Coordinator; Student / Applicant

TRIGGER: Public request approval or personnel New Student save

SYSTEM BEHAVIOR: YYYY-NNNNN uses the first academic-year year and max used suffix + 1 under a year advisory lock. Public application excludes Student ID and assigns it at approval only when missing and source is NEW_STUDENT_PORTAL; personnel save creates it immediately.

USER-FACING RESULT: Permanent identifier appears in Student Details/Portal after applicable processing.

SOURCE FILE(S): `classes/StudentId.php`; `classes/EnrollmentWorkflow.php:formatStudentId`; `classes/Ajax.php:approve_enrollment`; `classes/Master.php:save_student`

DATABASE TABLE(S): `student_list`, `enrollment_requests`, `acad_info`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: An enrollment request student_id is internal student_list.id, not the displayed permanent number. IDs are not login usernames.

## BR02 — ID persistence across years

RULE: ID persistence across years

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Edit, approval, progression or historical view

SYSTEM BEHAVIOR: Edit reloads existing student_id; approval preserves nonblank ID; progression changes year only.

USER-FACING RESULT: One student identity remains across periods.

SOURCE FILE(S): `classes/Master.php:save_student`; `classes/Master.php:update_student_progression`; `classes/Ajax.php:approve_enrollment`

DATABASE TABLE(S): `student_list`, `academic_history`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Do not create a new student or manually renumber for progression.

## BR03 — Active academic year

RULE: Active academic year

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Read latest acad_info or save Dashboard academic details

SYSTEM BEHAVIOR: Latest id is active context. Public application checks posted year still equals that latest school_year. New-year save resets grading restrictions; it does not progress students.

USER-FACING RESULT: Current header, enrollment validation and Faculty grades use active year.

SOURCE FILE(S): `admin/info/manage_acad_info.php`; `classes/Master.php:save_acad_info`; `classes/Login.php:submit_enrollment_form`; `student/_portal_data.php`

DATABASE TABLE(S): `acad_info`, `academic_year_personnel`, `grading_restriction`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Year must be valid YYYY-YYYY for new ID creation. save_acad_info itself lacks a Registrar role guard.

## BR04 — Semester context and aliases

RULE: Semester context and aliases

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Academic selection, subject/grade assignment, report filter

SYSTEM BEHAVIOR: Helpers normalize 1st/2nd/3rd Semester aliases to First/Second/Third Semester. Current active semester drives Faculty grading. Public enrollment excludes semester row id=3. Different editors have different choices.

USER-FACING RESULT: Period-specific records and history views depend on explicit semester.

SOURCE FILE(S): `classes/StudentSubjectContext.php`; `classes/AcademicHistory.php`; `classes/Login.php:submit_enrollment_form`; `admin/subjects/manage_subjects.php`; `classes/Master.php:progress_preview`

DATABASE TABLE(S): `semester`, `acad_info`, `academic_history`, `subject_for_report`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Progression: First/Second/Third, no Summer. Subject and academic editors: First/Second/Summer. Reports may include Third and Summer. Do not invent a universal semester policy.

## BR05 — Public regular application

RULE: Public regular application

ROLE(S): Registrar; Enrollment Coordinator; Student / Applicant

TRIGGER: Submit Enrollment Application with regular

SYSTEM BEHAVIOR: Validates mandatory fields, parent N/A/guardian, mobile/address, current period, active curriculum, duplicate identity/account/period; transaction saves New status student, zero-subject Pending Review request and inactive account.

USER-FACING RESULT: Success dialog then CLOSE returns to login; no immediate Portal access.

SOURCE FILE(S): `classes/Login.php:submit_enrollment_form`; `classes/EnrollmentFields.php`; `classes/EnrollmentWorkflow.php`

DATABASE TABLE(S): `student_list`, `enrollment_requests`, `users`, `student_notifications`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No additional institutional policy is inferred beyond the implementation.

## BR06 — Transferee application and evaluation

RULE: Transferee application and evaluation

ROLE(S): Enrollment Coordinator; Evaluator / Records Personnel; Student / Applicant

TRIGGER: Transferee application; evaluator save/complete

SYSTEM BEHAVIOR: Initial Pending Evaluation. Evaluator only for Pending Evaluation, Evaluation in Progress or Returned to Evaluator. Save → Evaluation in Progress; Complete requires selected active curriculum subjects → Forwarded to Enrollment Coordinator.

USER-FACING RESULT: Coordinator sees forwarded eligible subjects and notes.

SOURCE FILE(S): `classes/EnrollmentWorkflow.php`; `classes/Ajax.php:save_enrollment_evaluation`; `admin/evaluate/enrollment_review.php`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `enrollment_evaluation_events`, `enrollment_evaluation_subjects`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Evaluation selection is not itself a prerequisite bypass; approval validates final eligible subset.

## BR07 — Enrollment approval

RULE: Enrollment approval

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: Approve in permitted type/stage

SYSTEM BEHAVIOR: Regular: roles 1/2 in Pending Review, Submitted, Under Review. Transferee: role 2 only in Forwarded to Enrollment Coordinator/Pending Approval. At least one authorized eligible subject; no duplicate approved period. Atomic ledger/snapshot/account synchronization.

USER-FACING RESULT: Approved / Enrolled; missing public Student ID assigned; linked type-5 account active.

SOURCE FILE(S): `classes/EnrollmentWorkflow.php:canApprove`; `classes/Ajax.php:approve_enrollment`

DATABASE TABLE(S): `enrollment_requests`, `enrollment_request_subjects`, `subject_for_report`, `student_list`, `academic_history`, `users`, `student_notifications`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No requirement completeness gate. Grade rows are not created directly by the approval ledger loop; Faculty first-time editor/manual enrollment may create missing grade history later.

## BR08 — Rejection and return

RULE: Rejection and return

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: Reject or Return to Evaluator

SYSTEM BEHAVIOR: Reject checks same decision eligibility and requires remarks. Return is Coordinator-only for forwarded transferees with reason and persists event/subject snapshot.

USER-FACING RESULT: Rejected or Returned to Evaluator; pending account is not activated.

SOURCE FILE(S): `classes/Ajax.php:reject_enrollment`; `classes/Ajax.php:return_to_evaluator`; `classes/EnrollmentWorkflow.php`

DATABASE TABLE(S): `enrollment_requests`, `student_notifications`, `enrollment_evaluation_events`, `enrollment_evaluation_subjects`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No self-service public resubmission journey is established: existing account blocks a second public form even if rejected/inactive.

## BR09 — Personnel requirement checklists

RULE: Personnel requirement checklists

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: View batch/student; Manage / Upload

SYSTEM BEHAVIOR: Fixed regular/transferee document names in StudentRequirements; active matching type required for management. Batch membership from academic_history/enrollment_requests. Submitted and Verified category Submitted; Not Submitted/Rejected/Needs Resubmission Missing; Under Review/Not Applicable Pending.

USER-FACING RESULT: Complete only when all fixed documents count Submitted.

SOURCE FILE(S): `classes/StudentRequirements.php`; `admin/requirements/students.php`

DATABASE TABLE(S): `requirement_types`, `student_requirements`, `academic_history`, `enrollment_requests`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Complete does not mean every document is Verified; optional/type period metadata does not drive this fixed checklist.

## BR10 — Requirement upload/review/visibility

RULE: Requirement upload/review/visibility

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Student / Applicant

TRIGGER: Staff upload or status review; Student opens My Requirements

SYSTEM BEHAVIOR: Staff only uploads/updates. Maximum 15 MiB; allowed extensions/MIME and stored path validated. Upload sets Submitted. Verified/Rejected/Needs Resubmission set reviewer/time. Archive preserves database/file. Portal dynamically filters active applicable type and current year/semester; own file download only.

USER-FACING RESULT: Student views checklist/file/status but cannot upload or change it.

SOURCE FILE(S): `classes/Master.php:upload_student_requirement`; `classes/Master.php:update_student_requirement_status`; `classes/Master.php:delete_student_requirement`; `student/requirements.php`; `admin/requirements/download.php`

DATABASE TABLE(S): `student_requirements`, `requirement_types`, `users`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Evaluator reads transferee requirements/download only. Current status handler logs but does not create a Student notification.

## BR11 — Subject enrollment

RULE: Subject enrollment

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: Approval, Add Subject or Auto-Enroll Subjects

SYSTEM BEHAVIOR: Approval uses course/year/semester subjects or evaluator eligible set. Manual additions use resolved trusted snapshot and active curriculum. Both validate prerequisites. Manual bulk skips duplicates and creates missing grade history.

USER-FACING RESULT: Official subject ledger becomes visible to student.

SOURCE FILE(S): `classes/Ajax.php:approve_enrollment`; `classes/Master.php:save_subject_for_report`; `classes/Master.php:auto_enroll_subjects`; `classes/StudentSubjectContext.php`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `subject_list`, `academic_history`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Manual context blocks completed/closed exact history, nonapproved request or absent valid exact enrollment/snapshot. Grade-history presence can also exclude a subject from available choices.

## BR12 — Prerequisites and approved grades

RULE: Prerequisites and approved grades

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Eligibility check for selected/target/Faulty candidate subject

SYSTEM BEHAVIOR: Must be active same curriculum and requested semester/year where specified. None/N/A/blank require none; unresolved configuration fails closed. Subject prerequisite requires any approved numeric final ≥75. A later approved passing retake can satisfy. Standing compares year ranks.

USER-FACING RESULT: Eligible subject can be selected; blocked reason distinguishes missing, incomplete, pending approval, failed, standing and unresolved configuration.

SOURCE FILE(S): `classes/PrerequisiteService.php`

DATABASE TABLE(S): `subject_list`, `subjects_history`, `student_list`, `course_list`, `year_level`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: The helper uses ≥75 even though grade-entry/release accepts 1–5 and regards ≤3 as passing: approved 1–5 prerequisites remain failed. Do not document consistent scale support.

## BR13 — Incoming entry exception

RULE: Incoming entry exception

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: PrerequisiteService isIncomingEntrySubject

SYSTEM BEHAVIOR: Status must be New (0); student and target subject first-year; every resolved prerequisite must be a subject; no academic_history, subjects_history, subject_for_report or other approved enrollment. Then incoming_entry is eligible.

USER-FACING RESULT: Some new first-year prerequisite subjects are selectable without prior institutional grades.

SOURCE FILE(S): `classes/PrerequisiteService.php:isIncomingEntrySubject`; `classes/PrerequisiteService.php:hasInstitutionalHistory`

DATABASE TABLE(S): `student_list`, `subject_list`, `academic_history`, `subjects_history`, `subject_for_report`, `enrollment_requests`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Actual guard has no explicit student_type exclusion despite comment mentioning transferees. A new first-year transferee with no institutional history can meet it. Transfer credit is separate.

## BR14 — Transferred credit prerequisites

RULE: Transferred credit prerequisites

ROLE(S): Evaluator / Records Personnel; Enrollment Coordinator

TRIGGER: Save Edit Transferee Grades; later eligibility check

SYSTEM BEHAVIOR: Only Evaluator type/login_type 3 for a transferee. Valid equivalent curriculum subject, 50–100 grade with ≤2 decimal places, Pending/Credited/Not Credited; Credited requires ≥75. Unique student/equivalent subject.

USER-FACING RESULT: Credited passing equivalent can satisfy unresolved institutional prerequisite attempt.

SOURCE FILE(S): `classes/Master.php:save_transferee_grade`; `classes/PrerequisiteService.php`; `admin/evaluate/transferee_grades.php`

DATABASE TABLE(S): `credited_units`, `student_list`, `subject_list`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Does not become an institutional grade or count in Portal approved-grade GWA automatically.

## BR15 — Faculty subject assignment

RULE: Faculty subject assignment

ROLE(S): Registrar; Faculty

TRIGGER: Add Subject

SYSTEM BEHAVIOR: Same Faculty/subject duplicate prevented. Faculty actor forced to own id. Subject/Section selected in live form. Existing assignment editing is rejected; used assignment deletion blocked.

USER-FACING RESULT: Faculty sees the assigned subject and can manage owned students.

SOURCE FILE(S): `classes/Master.php:save_faculty_subject`; `classes/Master.php:delete_faculty_subject`; `admin/faculty/manage_subject.php`

DATABASE TABLE(S): `faculty_subject`, `section_list`, `subject_list`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Coordinator action admits role 2 but front-controller blocks faculty/subjects; classify authorization conflict. A residual Class column label is present in Registrar subject detail but no Class module is allowed.

## BR16 — Student ownership by Faculty

RULE: Student ownership by Faculty

ROLE(S): Faculty

TRIGGER: Manage Students Add Students / Remove Selected

SYSTEM BEHAVIOR: Server verifies assignment belongs to current Faculty. Resolved AY is active; assignment subject semester determines semester. Candidate requires permitted snapshot/standing/curriculum, active subject and prerequisites. Exact enrollment can allow irregular year differences. Any existing claim for student/subject/period prevents a second owner.

USER-FACING RESULT: Owned roster populates Grades; Portal Instructor reads matching ownership.

SOURCE FILE(S): `classes/FacultySubjectStudents.php`; `admin/faculty/manage_students.php`

DATABASE TABLE(S): `faculty_student_subject`, `faculty_subject`, `academic_history`, `subject_for_report`, `enrollment_requests`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Ownership is independent of student section. Roster removal does not remove ledger or grade history. Grade save still requires active global semester, so a different-semester subject roster does not grant grade entry.

## BR17 — Grade input

RULE: Grade input

ROLE(S): Registrar; Faculty

TRIGGER: Edit → Save grade

SYSTEM BEHAVIOR: Valid numeric ranges 50–100 or 1–5. Faculty must own student/subject/current year/current semester. Only changed pending period and enabled restriction/Open own deadline can save. Registrar bypasses Faculty timing/ownership.

USER-FACING RESULT: Saved pending period grade; mean available with all three valid inputs.

SOURCE FILE(S): `classes/Master.php:save_grade`; `admin/grade/update_grade.php`

DATABASE TABLE(S): `subjects_history`, `faculty_student_subject`, `acad_info`, `grade_submission_deadlines`, `grading_restriction`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No grade-scale conversion or mixed-scale prevention. Editing any period resets final release.

## BR18 — Deadline opening, closing and transition

RULE: Deadline opening, closing and transition

ROLE(S): Registrar; Faculty

TRIGGER: Save deadline; request-driven evaluateGradingStatus

SYSTEM BEHAVIOR: Upcoming before start, Open at/after start but before deadline, Closed at/after deadline. Enabled period flag AND Open deadline required. Expiry disables period, enables next flag; next own deadline still required.

USER-FACING RESULT: Faculty fields/submission lock when expired; countdown uses server time.

SOURCE FILE(S): `classes/Master.php:compute_deadline_status`; `classes/Master.php:evaluateGradingStatus`; `classes/Ajax.php:get_deadlines`; `config.php`

DATABASE TABLE(S): `grade_submission_deadlines`, `grading_restriction`, `announcements`, `user_actions`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Asia/Manila in app; UTC+08 matches user timezone. Maintenance is triggered by requests; no standalone scheduler verified. Saving new year initializes flags only, not deadlines.

## BR19 — Prelim submission and verification

RULE: Prelim submission and verification

ROLE(S): Faculty; Registrar

TRIGGER: Faculty Submit Prelim for Verification → Registrar Approve period

SYSTEM BEHAVIOR: Faculty action marks valid nonblank pending prelim_grade as prelim_verification_status submitted and sets prelim_submitted_by for current owned/ledger rows. Registrar verifies only submitted valid period. Submitted/verified blocks Faculty edits.

USER-FACING RESULT: Period status progresses pending → submitted → verified.

SOURCE FILE(S): `classes/Master.php:submit_for_verification`; `classes/Master.php:approve_grade`; `classes/Master.php:approve_subject`; `admin/grade/for_verification.php`

DATABASE TABLE(S): `subjects_history`, `subject_for_report`, `faculty_student_subject`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Each period independent; all may be open if configured. Blank/invalid grades skipped. No queue Reject action. Final period is not calculated Final Grade.

## BR20 — Midterm submission and verification

RULE: Midterm submission and verification

ROLE(S): Faculty; Registrar

TRIGGER: Faculty Submit Midterm for Verification → Registrar Approve period

SYSTEM BEHAVIOR: Faculty action marks valid nonblank pending midterm_grade as midterm_verification_status submitted and sets midterm_submitted_by for current owned/ledger rows. Registrar verifies only submitted valid period. Submitted/verified blocks Faculty edits.

USER-FACING RESULT: Period status progresses pending → submitted → verified.

SOURCE FILE(S): `classes/Master.php:submit_for_verification`; `classes/Master.php:approve_grade`; `classes/Master.php:approve_subject`; `admin/grade/for_verification.php`

DATABASE TABLE(S): `subjects_history`, `subject_for_report`, `faculty_student_subject`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Each period independent; all may be open if configured. Blank/invalid grades skipped. No queue Reject action. Final period is not calculated Final Grade.

## BR21 — Final submission and verification

RULE: Final submission and verification

ROLE(S): Faculty; Registrar

TRIGGER: Faculty Submit Final for Verification → Registrar Approve period

SYSTEM BEHAVIOR: Faculty action marks valid nonblank pending initial_grade as finals_verification_status submitted and sets finals_submitted_by for current owned/ledger rows. Registrar verifies only submitted valid period. Submitted/verified blocks Faculty edits.

USER-FACING RESULT: Period status progresses pending → submitted → verified.

SOURCE FILE(S): `classes/Master.php:submit_for_verification`; `classes/Master.php:approve_grade`; `classes/Master.php:approve_subject`; `admin/grade/for_verification.php`

DATABASE TABLE(S): `subjects_history`, `subject_for_report`, `faculty_student_subject`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Each period independent; all may be open if configured. Blank/invalid grades skipped. No queue Reject action. Final period is not calculated Final Grade.

## BR22 — Automatic Final Grade release

RULE: Automatic Final Grade release

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: All three periods valid and verified

SYSTEM BEHAVIOR: Final Grade = (Prelim + Midterm + Final)/3, formatted to 2 decimals. Release sets final_approval_status approved, verification_status approved, final_approved_by/at and Passed/Failed. Percentage pass ≥75; 1–5 pass ≤3.

USER-FACING RESULT: Student can see all row grades after final release.

SOURCE FILE(S): `classes/Master.php:_calculated_final_grade`; `classes/Master.php:_release_approved_periods`; `classes/Master.php:final_approve_grade`

DATABASE TABLE(S): `subjects_history`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: final_approve_grade intentionally refuses a separate approval. Missing period stays unreleased; displayed draft mean is not official release.

## BR23 — Semester GWA

RULE: Semester GWA

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Official academic view computes approved period accumulator

SYSTEM BEHAVIOR: Σ(approved numeric positive Final Grade × positive units) / Σ(positive units); include passing and failing applicable rows. Round display to two decimals; no applicable units yields empty/null.

USER-FACING RESULT: Per-period GWA in views which actually render a semester accumulator.

SOURCE FILE(S): `classes/AcademicGwa.php`; `classes/EvaluationFormData.php`; `admin/evaluate/eval_student_new.php`

DATABASE TABLE(S): `subjects_history`, `subject_list`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Student My Grades groups rows by period but does not render a separate per-semester GWA total; do not add one to instructions.

## BR24 — Overall GWA

RULE: Overall GWA

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Student My Grades or evaluation form overall accumulator

SYSTEM BEHAVIOR: Combines approved rows/weighted sums across academic periods; does not average semester averages. Portal uses current subject_list unit values. No scale conversion or retake exclusion established in AcademicGwa.

USER-FACING RESULT: Portal header GWA is overall across displayed approved rows.

SOURCE FILE(S): `classes/AcademicGwa.php`; `student/grades.php`; `classes/EvaluationFormData.php`

DATABASE TABLE(S): `subjects_history`, `subject_list`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Worked example: 80×3 + 90×2 gives 84.00. Two semester averages with unequal units must not be averaged without unit weights.

## BR25 — Student Progression access and scope

RULE: Student Progression access and scope

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: Preview Progression / Apply Progression

SYSTEM BEHAVIOR: Roles 1/2 only. Target AY must exist in acad_info; Summer rejected. Course filter scopes current master students; increments one year rank up to course maximum. Deleted/status 6/7/8 excluded; final year skipped; any target-year academic history already processed.

USER-FACING RESULT: Preview groups eligibility; apply processes entire eligible course scope.

SOURCE FILE(S): `classes/Master.php:_progression_can_manage`; `classes/Master.php:_evaluate_progression`; `classes/Master.php:progress_preview`; `classes/Master.php:update_student_progression`

DATABASE TABLE(S): `acad_info`, `student_list`, `student_progression`, `academic_history`, `course_list`, `subject_list`, `year_level`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No server requirement that target year is next chronologically or later than active year; user must select intended next year. Preview does not choose a historical source cohort.

## BR26 — Progression historical preservation

RULE: Progression historical preservation

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Apply progression; select old academic year

SYSTEM BEHAVIOR: Creates target academic_history course/year/standing snapshot, changes master year, stores processed progression. Older snapshots retained. Historical lists/reports use period snapshot/ledger and do not substitute current standing. Existing snapshot fields protected by save_academic.

USER-FACING RESULT: Old years retain old year level; current profile year updates; permanent ID unchanged.

SOURCE FILE(S): `classes/Master.php:update_student_progression`; `classes/Master.php:save_academic`; `classes/AcademicHistory.php`; `classes/StudentAcademicProfile.php`

DATABASE TABLE(S): `student_list`, `academic_history`, `student_progression`, `subject_for_report`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Applied progression record deletion blocked; Registrar can delete only unprocessed tracking entries. Changing global AY is separate.

## BR27 — Automatic progression subject enrollment

RULE: Automatic progression subject enrollment

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Apply eligible progression

SYSTEM BEHAVIOR: Plans active target curriculum/year/semester; applies PrerequisiteService to each; inserts eligible missing ledger/grade rows; reports added, existing, blocked; failed prerequisites do not block year progression.

USER-FACING RESULT: Target subjects appear in Portal; blocked subjects remain absent with recorded reasons in progression Details.

SOURCE FILE(S): `classes/ProgressionSubjectEnrollment.php`; `classes/Master.php:update_student_progression`; `classes/Master.php:insert_enrollment_subject`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `student_progression`, `subject_list`, `user_actions`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Repeat run skips any target-year academic history. No need to re-add already enrolled subjects manually.

## BR28 — Blocked subjects and current corrections

RULE: Blocked subjects and current corrections

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Read subject selector or bulk outcome

SYSTEM BEHAVIOR: Unavailable prerequisites/curriculum/current period cause disabled subject choices or transaction failure. Manual edit changes ledger metadata without full addition checks; remove deletes ledger only.

USER-FACING RESULT: User sees reason/blocked totals; corrections need downstream verification.

SOURCE FILE(S): `classes/PrerequisiteService.php`; `classes/StudentSubjectContext.php`; `classes/Master.php:edit_subject_for_report`; `classes/Master.php:delete_subject_for_report`

DATABASE TABLE(S): `subject_for_report`, `subjects_history`, `faculty_student_subject`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Removal is not synchronized deletion of academic grades/ownership. Historical selection limits only history attempts in explicit historical_context checks.

## BR29 — Notifications

RULE: Notifications

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Enrollment/status/login actions and personnel notification view

SYSTEM BEHAVIOR: Personnel user_notifications scoped by user and marked read on opening Notifications. Student notification rows stored for enrollment events but absent from current Portal navigation. Individual grade approval attempts configured Faculty email; bulk approvals do not call that helper.

USER-FACING RESULT: Personnel can read their own notification history; no guaranteed student-facing delivery of stored rows.

SOURCE FILE(S): `classes/Ajax.php:get_notifications`; `admin/notifications/index.php`; `classes/Login.php:submit_enrollment_form`; `classes/Ajax.php:approve_enrollment`; `classes/Master.php:notify_faculty_grade_approval`; `classes/FacultyEmailNotifier.php`

DATABASE TABLE(S): `user_notifications`, `student_notifications`, `users`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: No email delivery tested: isolated server disables mail. Do not promise an automatic email for every approval/status action.

## BR30 — Announcements

RULE: Announcements

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Publish/read deadline or general announcement

SYSTEM BEHAVIOR: Registrar CRUD; audience options All Users/Students/Faculty/Enrollment Coordinator/Evaluator/Staff. Reader requires active/nonarchived and publish/expiry window. Deadline announcements updated in-place and archived on expiry/deletion.

USER-FACING RESULT: Messages visible only to the intended roles/dates.

SOURCE FILE(S): `classes/Master.php:announcements_audience_for_role`; `classes/Master.php:sync_deadline_announcement`; `student/announcements.php`; `admin/announcements/view.php`

DATABASE TABLE(S): `announcements`, `grade_submission_deadlines`, `requirement_types`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Coordinator/Evaluator see All Users + Staff + their specific audience; Faculty All Users + Faculty; Student All Users + Students. Registrar manager may view all management records.

## BR31 — Activity logging and presence

RULE: Activity logging and presence

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Configured authenticated actions/automatic transitions

SYSTEM BEHAVIOR: Selected handlers log structured module/action/record/role/category/time; credentials excluded. Authentication/presence update users.last_login/last_activity; config heartbeat throttled once per minute. Deadline closure and transition log system activities.

USER-FACING RESULT: Registrar Activity Logs and Active Users/recent activity support investigation.

SOURCE FILE(S): `classes/Master.php:log_action`; `classes/Master.php:log_system_action`; `classes/Login.php`; `config.php`; `admin/activity_logs/index.php`

DATABASE TABLE(S): `user_actions`, `users`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Not every direct SQL editor logs; activity logs are not a complete immutable audit guarantee. Public submission handler stores Student notification, not a general activity log in its success path.

## BR32 — Delete/password confirmation

RULE: Delete/password confirmation

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty

TRIGGER: Confirmation Delete for delete/archive UI callbacks

SYSTEM BEHAVIOR: Shared _conf prompts current account password for callback names starting delete/archive. confirm_delete_password checks active user role 1–4, rate limit five attempts/five minutes, issues one-use 120-second session authorization. Master dispatcher consumes for every delete_ action; Users delete consumes in its function.

USER-FACING RESULT: Wrong/missing password leaves record unchanged; dependent academic records often archive/block instead of physical delete.

SOURCE FILE(S): `admin/inc/footer.php`; `classes/Master.php:confirm_delete_password`; `classes/Master.php:require_delete_password_confirmation`; `classes/Master.php dispatcher`; `classes/Users.php:delete_users`

DATABASE TABLE(S): `users`, `student_list`, `academic_history`, `student_requirements`, `user_actions`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Faculty Remove Selected ownership is separate token-protected action, without this delete password guard. Password confirmation proves identity, not comprehensive per-role target authorization.

## BR33 — Role permissions and enforcement gaps

RULE: Role permissions and enforcement gaps

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Menu, front-controller, direct page and action checks

SYSTEM BEHAVIOR: Personnel type/login_type 1–4; Student login_type 5 with linked own record. Strong guards for grade ownership, progression, requirements, transferee decisions and report routes. Front-controller blocks Class for all; Coordinator faculty/subjects; Evaluator section/classroom/faculty. Some older endpoints lack role/target checks.

USER-FACING RESULT: Use visible authorized workflow; hidden-route access is not a legitimate manual procedure.

SOURCE FILE(S): `admin/index.php`; `admin/inc/sess_auth.php`; `student/index.php`; `classes/Master.php`; `classes/Users.php`; `classes/EnrollmentWorkflow.php`

DATABASE TABLE(S): `users`, `faculty_subject`, `faculty_student_subject`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: save_users/activate/deactivate/reset and several maintenance/student/academic handlers cannot be called securely Registrar-only just because their menus are restricted. See permissions matrix for exact claims.

## BR34 — Portal Settings and activation

RULE: Portal Settings and activation

ROLE(S): Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty; Student / Applicant

TRIGGER: Student login/change password; staff account status

SYSTEM BEHAVIOR: Student login checks users.status=1 not separately request Approved. settings checks current OR temporary hash, min six matching new password, clears temporary and must_change. Portal allows other pages with warning flag.

USER-FACING RESULT: Active linked account can sign in; successful password change updates account.

SOURCE FILE(S): `classes/Login.php:student_login`; `student/settings.php`; `student/index.php`; `classes/Users.php:verify_user`

DATABASE TABLE(S): `users`, `student_list`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Normal enrollment approval activates account, but separate account activation can also permit login; do not document an absolute Approved-request login guard.

## BR35 — Reporting sources and outputs

RULE: Reporting sources and outputs

ROLE(S): Registrar; Enrollment Coordinator

TRIGGER: Select report program/year/semester and print/export

SYSTEM BEHAVIOR: Promotion Registrar only; enrollment/profile Registrar/Coordinator. Register output shares context/data with Excel. Coordinator statistics report/tally use deduplicated modern Approved requests; Coordinator Dashboard/Enrollment Statistics use historical academic population.

USER-FACING RESULT: Correct selected-period report or empty state; output does not alter records.

SOURCE FILE(S): `admin/report/register_context.php`; `admin/report/profile_context.php`; `admin/report/register_excel.php`; `classes/EnrollmentStatisticsReport.php`; `classes/CoordinatorAcademicPopulation.php`; `admin/enrollment/tally.php`

DATABASE TABLE(S): `academic_history`, `subjects_history`, `subject_for_report`, `enrollment_requests`, `academic_year_personnel`

CONFIDENCE: HIGH — current handler/helper inspected; live business submission not executed

NOTES: Tally is view-only with no dedicated Print/Export. Report Statistics only sex/year totals, no student_type table in its current formal sheet. Old status-mutating report endpoints lack current links and are not instructions.
