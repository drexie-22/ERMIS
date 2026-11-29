# Coverage audit

## Mapped procedures

Every task group is mapped to an explicit manual procedure or a current limitation. DOCUMENTED means content/source traced, not mutation-tested. CONDITIONAL means state/ownership gated. BROKEN means a current visible control cannot be promised to complete.

| ID | Function | Classification | Coverage / rationale |
|---|---|---|---|
| P01 | Personnel sign in | DOCUMENTED | USER_MANUAL/01_GETTING_STARTED.md; source: admin/login.php |
| P02 | Dashboard and navigation | DOCUMENTED | USER_MANUAL/01_GETTING_STARTED.md; source: admin/home.php |
| P03 | Academic year, semester and report personnel | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/home.php |
| P04 | Course List: view, create, edit and archive | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/courses/index.php |
| P05 | Subject List: view, create, edit and retire | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/subjects/index.php |
| P06 | Personnel New Student record | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/manage_student.php |
| P07 | Student List and historical batches | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/index.php |
| P08 | Student Details: edit personal information | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/view_student.php |
| P09 | Academic records: add, edit and delete | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/manage_academic.php |
| P10 | Update student academic status | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/update_status.php |
| P11 | Student Details: print or delete/archive | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/view_student.php |
| P12 | Enrollment Requests: locate and review | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/enrollment/index.php |
| P13 | Approve a regular enrollment request | CONDITIONAL | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: classes/Ajax.php:approve_enrollment |
| P14 | Reject a request | CONDITIONAL | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/enrollment/review.php |
| P15 | Transferee Evaluations: select subjects and forward | CONDITIONAL | USER_MANUAL/04_EVALUATOR_WORKFLOW.md; source: admin/evaluate/enrollment.php |
| P16 | Transferee approval or return | CONDITIONAL | USER_MANUAL/03_ENROLLMENT_COORDINATOR_WORKFLOW.md; source: admin/enrollment/review.php |
| P17 | Print enrollment assessment | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/enrollment/review.php |
| P18 | Manually add subjects | CONDITIONAL | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/manage_subject_history.php |
| P19 | Auto-enroll remaining eligible subjects | CONDITIONAL | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/view_student.php |
| P20 | Edit or remove a subject enrollment | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/students/edit_subject_for_report.php |
| P21 | Student Progression: preview, apply and inspect | CONDITIONAL | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/progression/index.php |
| P22 | Delete an unprocessed progression record | CONDITIONAL | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/progression/index.php |
| P23 | Student Requirements: review and manage a checklist | DOCUMENTED | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md; source: admin/requirements/students.php |
| P24 | Requirement definitions | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/requirements/index.php |
| P25 | Evaluation Form and Evaluation History | DOCUMENTED | USER_MANUAL/04_EVALUATOR_WORKFLOW.md; source: admin/evaluate/eval_student_new.php |
| P26 | Edit evaluation information | DOCUMENTED | USER_MANUAL/04_EVALUATOR_WORKFLOW.md; source: admin/evaluate/manage_eval.php |
| P27 | Transferred / Previous School Grades | CONDITIONAL | USER_MANUAL/04_EVALUATOR_WORKFLOW.md; source: admin/evaluate/transferee_grades.php |
| P28 | Evaluation History supporting records: current limits | BROKEN | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/evaluate/eval_history.php |
| P29 | Assign a subject to Faculty | DOCUMENTED | USER_MANUAL/05_FACULTY_WORKFLOW.md; source: admin/faculty/index.php |
| P30 | View or remove a Faculty subject assignment | CONDITIONAL | USER_MANUAL/05_FACULTY_WORKFLOW.md; source: admin/faculty/index.php |
| P31 | Manage Students in an owned subject | CONDITIONAL | USER_MANUAL/05_FACULTY_WORKFLOW.md; source: admin/faculty/manage_students.php |
| P32 | Grades: encode Prelim, Midterm and Final | CONDITIONAL | USER_MANUAL/05_FACULTY_WORKFLOW.md; source: admin/grade/index.php |
| P33 | Submit a grading period | CONDITIONAL | USER_MANUAL/05_FACULTY_WORKFLOW.md; source: admin/grade/manage_grade.php |
| P34 | Grades: review and authorized corrections | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/grade/year_selection.php |
| P35 | For Verification: approve submitted periods | CONDITIONAL | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/grade/for_verification.php |
| P36 | Grade Submission Deadline: add, edit or delete | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/deadline/index.php |
| P37 | Activate/Deactivate Grade Input | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/info/manage_grade_act.php |
| P38 | Announcements: publish, update, activate or archive | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/announcements/index.php |
| P39 | Read Announcements | DOCUMENTED | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md; source: admin/announcements/view.php |
| P40 | User List: create or edit personnel | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/user/list.php |
| P41 | User activation, deactivation, reset or delete | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/user/list.php |
| P42 | Position List: view and current limitation | BROKEN | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/user/position.php |
| P43 | Activity Logs | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/activity_logs/index.php |
| P44 | Back Up Database | CONDITIONAL | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: backup_db.php |
| P45 | Notifications | DOCUMENTED | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md; source: admin/inc/topBarNav.php |
| P46 | My Account | DOCUMENTED | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md; source: admin/user/index.php |
| P47 | Logout and inactivity | DOCUMENTED | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md; source: classes/Login.php:logout |
| P48 | Student Profile report: filter, print and Excel | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/report/student_selection.php |
| P49 | Enrollment Report: filter, print and Excel | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/report/enrollment_report.php |
| P50 | Promotional Report: filter, print and Excel | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/report/promotional_report.php |
| P51 | Enrollment Statistics | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/enrollment/statistics.php |
| P52 | Enrollment Report Statistics and Excel | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/enrollment/report_statistics.php |
| P53 | Tally sheet | DOCUMENTED | USER_MANUAL/07_REPORTS_AND_EXPORTS.md; source: admin/enrollment/tally.php |
| P54 | Requirements management tabs: upload, review and archive | DOCUMENTED | USER_MANUAL/02_REGISTRAR_WORKFLOW.md; source: admin/requirements/index.php |
| S01 | Open new student enrollment | DOCUMENTED | STUDENT_MANUAL/02_NEW_STUDENT_ENROLLMENT_FROM_LOGIN.md; source: admin/login.php |
| S02 | Complete Enrollment Form | DOCUMENTED | STUDENT_MANUAL/03_ENROLLMENT_FORM.md; source: student/apply_enrollment.php |
| S03 | Validate and submit application | DOCUMENTED | STUDENT_MANUAL/03_ENROLLMENT_FORM.md; source: student/apply_enrollment.php |
| S04 | After submission and staff decision | CONDITIONAL | STUDENT_MANUAL/04_AFTER_ENROLLMENT_SUBMISSION.md; source: classes/Login.php:submit_enrollment_form |
| S05 | Student Portal login | DOCUMENTED | STUDENT_MANUAL/05_STUDENT_PORTAL_LOGIN.md; source: admin/login.php |
| S06 | Dashboard | DOCUMENTED | STUDENT_MANUAL/06_STUDENT_DASHBOARD.md; source: student/dashboard.php |
| S07 | My Profile | DOCUMENTED | STUDENT_MANUAL/07_STUDENT_PROFILE.md; source: student/profile.php |
| S08 | My Subjects | DOCUMENTED | STUDENT_MANUAL/08_STUDENT_SUBJECTS.md; source: student/subjects.php |
| S09 | My Grades and GWA | DOCUMENTED | STUDENT_MANUAL/09_STUDENT_GRADES.md; source: student/grades.php |
| S10 | My Requirements | DOCUMENTED | STUDENT_MANUAL/10_STUDENT_REQUIREMENTS.md; source: student/requirements.php |
| S11 | Announcements | DOCUMENTED | STUDENT_MANUAL/11_STUDENT_ANNOUNCEMENTS.md; source: student/announcements.php |
| S12 | Settings: change password | DOCUMENTED | STUDENT_MANUAL/12_STUDENT_SETTINGS_ACCOUNT.md; source: student/settings.php |
| S13 | Logout | DOCUMENTED | STUDENT_MANUAL/14_STUDENT_LOGOUT.md; source: student/layout.php |

## UI/control audit evidence

Current sidebar/top navigation recorded by role; tab/label/button/form/control references attached in evidence/field_reference.md, runtime_inventory.json and detail_ui_checks.json. Procedures cover enrollment/evaluation stage transitions; personnel row add/edit/status/delete; subject modal and auto-enroll; explicit Faculty roster; period-grade row edit/submission and single/group/global verification; requirement definitions plus management tabs and fixed batch checklist; report filters/print/Excel; password confirmation; account/reset/session actions. Removed routes, server-only endpoints and incomplete maintenance are separately classified. No separate student notification or returning enrollment manual function was added.

Remaining coverage limitations are explicit in 09_UNCERTAINTIES_AND_CONFLICTS.md: mutation handoffs, output/export/print/delivery/storage, production-specific states and crawler caps. Source candidates not connected to current menus/links are excluded or classified UNKNOWN / REQUIRES VERIFICATION in evidence/source_ui_candidates.json, not silently made current.

## Special accuracy check

- [x] Class excluded as a current function from both manuals. Residual labels recorded as a conflict, not a module.
- [x] Coordinator Student Progression included (P21), guarded roles 1/2.
- [x] Coordinator Requirements included (P23), guarded roles 1/2.
- [x] Login-page enrollment in Student Manual, exact ENROLL NOW entry.
- [x] Public enrollment separated from authenticated Portal.
- [x] Personnel does not duplicate applicant form completion.
- [x] Registrar/Evaluator current routes and restricted fields recorded.
- [x] Faculty explicit subject/student/period ownership described.
- [x] Student seven-page allowlist used; legacy routes excluded.
- [x] Period-grade submission/locking/approval and automatic final release traced.
- [x] Equal-mean Final Grade and unit-weighted GWA traced, scale conflicts disclosed.
- [x] Progression year/snapshot/subject blocking and ID persistence traced.
- [x] Prerequisite grade dependency and incoming exception traced; scale/type conflicts disclosed.
- [x] Requirements staff/Portal model difference and absent completeness gate disclosed.
- [x] Automatic work distinguished from user clicks.
- [x] No screenshot zoom/inset/overlay requested; placeholders retained.

## Package validation

Required root and manual files, procedure template fields, source targets, cross-file links and forbidden screenshot patterns are checked by the local documentation validator. Validation result is evidence/documentation_validation.json. This does not certify end-to-end business mutations or deployed output.
