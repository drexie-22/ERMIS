# Uncertainties, conflicts and verification boundaries

## Confirmed source conflicts / current incomplete controls

| Issue | Finding / manual treatment | Current source |
|---|---|---|
| Exact login label | Current Student tab uses ENROLL NOW, not a New Student? Enroll Here link. | admin/login.php |
| Position maintenance broken | save_position/delete_position absent; manage_position handler also targets uni_modal while list links open full page. View existing rows only. | admin/user/position.php; admin/user/manage_position.php; classes/Master.php |
| Supporting evaluation maintenance broken | save_student_subject_history/save_credited_units/save_transfer_history/save_record_ssh/delete_record_ssh/delete_credited absent. Existing View/Print and separate Edit Transferee Grades remain current. | admin/evaluate/eval_history.php; admin/evaluation_history/*; classes/Master.php |
| Faculty ownership versus residual section labels | Faculty can Add Subject themselves. Subject/Section selector and even a residual Class header remain, but student ownership is explicit by subject/year/semester. No Class chapter. | admin/faculty/*; classes/FacultySubjectStudents.php |
| Coordinator Faculty route/action disagreement | Coordinator cannot navigate faculty/subjects; save/delete faculty assignment handler still admits type 2. | admin/index.php; classes/Master.php |
| Role authorization gaps | Several user/maintenance/student/academic endpoints lack full role/target checks despite restricted menus. Matrix separates UI restriction from actual guard. | classes/Users.php; classes/Master.php; admin/index.php |
| 1–5 scale inconsistencies | Grade entry and final release support 1–5, but Portal Remarks and subject prerequisites use ≥75; passing 1–5 grade can appear Failed and fail prerequisites. No automatic conversion. | classes/Master.php; classes/PrerequisiteService.php; student/grades.php |
| Incoming exception differs from comment | Incoming New/first-year/no-history subject exception does not explicitly exclude transferee despite its source comment. | classes/PrerequisiteService.php |
| Public mandatory fields differ from labels | Middle Name, Email, Facebook Name and background fields required by shared validation even where no printed asterisk. Guardian N/A rejected; parent N/A supported. | classes/EnrollmentFields.php; dist/js/enrollment-form.js; student/apply_enrollment.php |
| Rejected application/account trap | Inactive account exists after public submission; second form detects existing portal account and directs to login; rejection does not activate it. No self-service resubmission/public tracker. | classes/Login.php; classes/Ajax.php |
| Approval does not enforce complete requirements | No checklist completeness query in approve_enrollment. Personnel must apply school policy; neither automatic approval nor automatic rejection is implied by missing documents. | classes/Ajax.php:approve_enrollment |
| Requirements have two different models | Fixed staff checklist counts Submitted as complete; Portal dynamic definitions use applicability/current AY/semester and no upload. Not Applicable counts Pending in fixed summary. | classes/StudentRequirements.php; student/requirements.php |
| Academic-year/progression scope | Target AY existence checked but no next-year chronology constraint. Current master cohort is progressed, not a user-selected source-year snapshot. Global period remains separate. | classes/Master.php:progress_preview/update_student_progression |
| Semester choices inconsistent | Progression rejects Summer/permits Third; subject/academic editors list Summer but not Third; public excludes semester id=3; reports allow historical variants. | classes/Master.php; classes/Login.php; admin/* |
| Portal history under current heading | Dashboard header current global period; My Currently Enrolled Subjects query returns all ledger periods. Header GWA overall; no per-semester GWA label. | student/dashboard.php; student/subjects.php; student/grades.php |
| Registrar evaluation editor bypasses normal grade reset | Older direct SQL editor can edit stored Final Grade without save_grade recalculation/approval reset; Evaluator branch blocks institutional grade editing. | admin/evaluate/manage_eval.php |
| Subject removal not fully synchronized | Ledger edit/removal does not automatically update/remove history or Faculty ownership. | classes/Master.php:edit_subject_for_report/delete_subject_for_report |
| Notification delivery not guaranteed | Student rows have no current reader. Individual grade approval attempts configured email; bulk approval not same helper. Requirement status changes log only. | classes/Master.php; student/index.php |
| Reporting populations differ | Historical dashboard/full statistics and approved-request report/tally do not use identical populations. Tally lacks export/print controls. | classes/CoordinatorAcademicPopulation.php; classes/EnrollmentStatisticsReport.php; admin/enrollment/tally.php |
| Read-driven state writes | config updates presence/deadlines; Notifications marks read; authorized first-time grade editor may create history. All browser work stayed in restricted copy. | config.php; admin/notifications/index.php; admin/grade/update_grade.php |

## What was and was not exercised

- Refreshed existing isolated application source, retaining token-gated router, restrictive sis_db_manual database account and disabled external mail/process execution. Health proved actual database, target-only grants and production SELECT denial.
- Read all 41 isolated table schemas/counts, with no student data export. Successful role-specific authentication and default/linked-page browser checks; recorded fields/labels/tabs/actions without screenshots or credential output.
- Current source/actions reviewed for public application, approval/rejection/return, evaluation, subject assignment, Faculty ownership, grade deadline/encoding/submission/verification/GWA, progression, requirements, reports, accounts, notifications and archive/password behavior.
- Business-changing submissions (application, approval/rejection, progression, grade changes/verification, personnel changes, document upload/archive/delete) were source-reviewed, not executed as an end-to-end mutation test. This is a practical verification limit, not evidence of failure. Existing copy/demo states supply reachable-page checks.
- Browser pagination/program variants are bounded; Registrar first pass reached 85 page contexts. Source inventories and targeted detail checks supplement it, but no claim of exhaustive browser execution of every possible row/state is made.
- No production application request was issued. Source app PHP/CSS/JS was not modified; the pre-existing workspace changes were preserved. Production checksums were not reset or used to claim that all unrelated concurrent activity was absent.
- Backup blocked by restricted router/disabled process execution. Excel generation/physical printing, email delivery and successful file-upload storage were not exercised. Instructions derive from current handlers/links/templates, and must not be represented as verified output samples.
- Isolated database is a previously prepared/anonymized copy, not a fresh production snapshot for this run. Academic data values and dates can differ from deployment. No schema mismatch/PHP/JS failure appeared in checked rendered pages, but fixture coverage does not prove every production row is valid.
- Institutional policy (which documents required before approval, accepted grade scale, who communicates rejection, exact production URL and inactivity timeout) is not inferred beyond implementation. Manuals give staff-contact guidance where current UI lacks a self-service path.

## Editorial decisions

Keep confirmed behavior and limitations in Word drafts. Do not replace missing controls with invented labels or fake screenshots. Source confidence is HIGH for identified guards/formulas/status transitions; real deployment output and complete mutated handoffs remain unexercised. Read coverage and screenshot plan before final layout.
