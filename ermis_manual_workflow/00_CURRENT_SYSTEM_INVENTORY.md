# Current system inventory

Source date: 8 October 2026. Workspace: C:/xampp/htdocs/rmis. The current PHP/navigation/action source was copied into an existing restricted sis_db_manual instance; 41 isolated table schemas were read. Production requests/data mutations were not used. Current checks replace earlier screenshot inventories as implementation evidence.

## Counts and counting method

One feature is one documented task group (procedure ID), not one button, program variant or URL. Conditional tasks count as current reachable when their prerequisite state can expose them. Broken groups are excluded from successful-function counts and listed separately. Shared personnel procedures count once for each eligible role.

| Role | Current reachable task groups, including conditional | Broken/incomplete groups separately | Live page contexts checked |
|---|---:|---:|---:|
| Registrar | 42 | 2 | 85 |
| Enrollment Coordinator | 27 | 0 | 83 |
| Evaluator / Records Personnel | 11 | 0 | 19 |
| Faculty | 11 | 0 | 10 |
| Student / Applicant | 13 | 0 | 8 Portal + 2 public |

Browser checks are evidence of rendered pages, not full execution of every child action. Registrar crawl reached its 85-page cap; explicit detail checks and source review supplement it. No screenshot archive was created.

## Verified role navigation

Registrar: Dashboard; New Student; Enrollment Requests; Student List (All Students / program / batch); Faculties & Subjects; Grades (program/year/student and For Verification); Student Profile; Promotional Report; Enrollment Report; Student Progression; Course List; Subject List (All Subjects / program); Announcements; Requirements (Requirements manager and Student Requirements); Activity Logs; User List; Position List (maintenance broken); Back Up Database; Grade Submission Deadline. Top bar: bell → See All Notifications; role menu → My Account / Logout. Dashboard Edit provides academic details and grade-input restrictions.

Enrollment Coordinator: Dashboard; Announcements; New Student; Enrollment Requests; Enrollment Statistics; Enrollment Report Statistics; Tally; Student List; Student Profile; Enrollment Report; Student Progression; Requirements (batch/student checklist). Top bar: Notifications, My Account, Logout. No Faculties & Subjects/Subject List menu; direct front-controller access blocked.

Evaluator: Dashboard; Announcements; Transferee Evaluations; Student List. Student links resolve Evaluation Form, Edit, Evaluation History, Print, and for transferees Edit Transferee Grades. Top bar calls the role Academic Evaluator. Identity/institutional grade editing is restricted as described in P26. No general Class/Section management.

Faculty: Dashboard; Announcements; Subjects & Section; Grades. Add Subject still has Section selector; Manage Students is explicit owned subject/period roster. Top bar: Notifications, My Account, Logout.

Student: public Login Personnel/Student tabs → Student ENROLL NOW → public Enrollment Form. After active account: Dashboard, My Profile, My Subjects, My Grades, Announcements, My Requirements, Settings, Logout. Seven allowlisted content pages; unknown page falls back to Dashboard. No current Student notification reader or self-service returning enrollment/add-drop route.

## Full task inventory and manual mapping

| ID | Function | Roles | Classification | Actions | Manual file |
|---|---|---|---|---|---|
| P01 | Personnel sign in | Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | SUBMIT | USER_MANUAL/01_GETTING_STARTED.md |
| P02 | Dashboard and navigation | Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | VIEW | USER_MANUAL/01_GETTING_STARTED.md |
| P03 | Academic year, semester and report personnel | Registrar | CURRENT AND REACHABLE | EDIT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P04 | Course List: view, create, edit and archive | Registrar | CURRENT AND REACHABLE | VIEW, ADD, EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P05 | Subject List: view, create, edit and retire | Registrar | CURRENT AND REACHABLE | VIEW, ADD, EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P06 | Personnel New Student record | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | ADD | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P07 | Student List and historical batches | Registrar; Enrollment Coordinator; Evaluator / Records Personnel | CURRENT AND REACHABLE | VIEW | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P08 | Student Details: edit personal information | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | EDIT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P09 | Academic records: add, edit and delete | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | ADD, EDIT, DELETE | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P10 | Update student academic status | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | EDIT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P11 | Student Details: print or delete/archive | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | PRINT, DELETE | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P12 | Enrollment Requests: locate and review | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | VIEW, EDIT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P13 | Approve a regular enrollment request | Registrar; Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | APPROVE | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P14 | Reject a request | Registrar; Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | REJECT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P15 | Transferee Evaluations: select subjects and forward | Evaluator / Records Personnel | CONDITIONAL / STATE DEPENDENT | VIEW, EDIT, SUBMIT | USER_MANUAL/04_EVALUATOR_WORKFLOW.md |
| P16 | Transferee approval or return | Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | APPROVE, REJECT, EDIT | USER_MANUAL/03_ENROLLMENT_COORDINATOR_WORKFLOW.md |
| P17 | Print enrollment assessment | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | PRINT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P18 | Manually add subjects | Registrar; Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | ADD | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P19 | Auto-enroll remaining eligible subjects | Registrar; Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | ADD | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P20 | Edit or remove a subject enrollment | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | EDIT, DELETE | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P21 | Student Progression: preview, apply and inspect | Registrar; Enrollment Coordinator | CONDITIONAL / STATE DEPENDENT | VIEW, SUBMIT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P22 | Delete an unprocessed progression record | Registrar | CONDITIONAL / STATE DEPENDENT | DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P23 | Student Requirements: review and manage a checklist | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | VIEW, EDIT, SUBMIT | USER_MANUAL/06_CROSS_ROLE_PROCEDURES.md |
| P24 | Requirement definitions | Registrar | CURRENT AND REACHABLE | ADD, EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P25 | Evaluation Form and Evaluation History | Registrar; Evaluator / Records Personnel | CURRENT AND REACHABLE | VIEW, PRINT | USER_MANUAL/04_EVALUATOR_WORKFLOW.md |
| P26 | Edit evaluation information | Registrar; Evaluator / Records Personnel | CURRENT AND REACHABLE | EDIT | USER_MANUAL/04_EVALUATOR_WORKFLOW.md |
| P27 | Transferred / Previous School Grades | Evaluator / Records Personnel | CONDITIONAL / STATE DEPENDENT | ADD, EDIT | USER_MANUAL/04_EVALUATOR_WORKFLOW.md |
| P28 | Evaluation History supporting records: current limits | Registrar | BROKEN / INCOMPLETE | VIEW, PRINT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P29 | Assign a subject to Faculty | Registrar; Faculty | CURRENT AND REACHABLE | ADD | USER_MANUAL/05_FACULTY_WORKFLOW.md |
| P30 | View or remove a Faculty subject assignment | Registrar; Faculty | CONDITIONAL / STATE DEPENDENT | VIEW, DELETE | USER_MANUAL/05_FACULTY_WORKFLOW.md |
| P31 | Manage Students in an owned subject | Faculty | CONDITIONAL / STATE DEPENDENT | VIEW, ADD, DELETE | USER_MANUAL/05_FACULTY_WORKFLOW.md |
| P32 | Grades: encode Prelim, Midterm and Final | Faculty | CONDITIONAL / STATE DEPENDENT | EDIT | USER_MANUAL/05_FACULTY_WORKFLOW.md |
| P33 | Submit a grading period | Faculty | CONDITIONAL / STATE DEPENDENT | SUBMIT | USER_MANUAL/05_FACULTY_WORKFLOW.md |
| P34 | Grades: review and authorized corrections | Registrar | CURRENT AND REACHABLE | VIEW, EDIT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P35 | For Verification: approve submitted periods | Registrar | CONDITIONAL / STATE DEPENDENT | APPROVE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P36 | Grade Submission Deadline: add, edit or delete | Registrar | CURRENT AND REACHABLE | VIEW, ADD, EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P37 | Activate/Deactivate Grade Input | Registrar | CURRENT AND REACHABLE | EDIT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P38 | Announcements: publish, update, activate or archive | Registrar | CURRENT AND REACHABLE | VIEW, ADD, EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P39 | Read Announcements | Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | VIEW | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md |
| P40 | User List: create or edit personnel | Registrar | CURRENT AND REACHABLE | VIEW, ADD, EDIT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P41 | User activation, deactivation, reset or delete | Registrar | CURRENT AND REACHABLE | EDIT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P42 | Position List: view and current limitation | Registrar | BROKEN / INCOMPLETE | VIEW | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P43 | Activity Logs | Registrar | CURRENT AND REACHABLE | VIEW | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P44 | Back Up Database | Registrar | CONDITIONAL / STATE DEPENDENT | EXPORT | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| P45 | Notifications | Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | VIEW | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md |
| P46 | My Account | Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | EDIT | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md |
| P47 | Logout and inactivity | Registrar; Enrollment Coordinator; Evaluator / Records Personnel; Faculty | CURRENT AND REACHABLE | SUBMIT | USER_MANUAL/08_ACCOUNT_NOTIFICATIONS_LOGOUT.md |
| P48 | Student Profile report: filter, print and Excel | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | VIEW, EXPORT, PRINT | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P49 | Enrollment Report: filter, print and Excel | Registrar; Enrollment Coordinator | CURRENT AND REACHABLE | VIEW, EXPORT, PRINT | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P50 | Promotional Report: filter, print and Excel | Registrar | CURRENT AND REACHABLE | VIEW, EXPORT, PRINT | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P51 | Enrollment Statistics | Enrollment Coordinator | CURRENT AND REACHABLE | VIEW | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P52 | Enrollment Report Statistics and Excel | Enrollment Coordinator | CURRENT AND REACHABLE | VIEW, EXPORT | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P53 | Tally sheet | Enrollment Coordinator | CURRENT AND REACHABLE | VIEW | USER_MANUAL/07_REPORTS_AND_EXPORTS.md |
| P54 | Requirements management tabs: upload, review and archive | Registrar | CURRENT AND REACHABLE | VIEW, SUBMIT, EDIT, APPROVE, REJECT, DELETE | USER_MANUAL/02_REGISTRAR_WORKFLOW.md |
| S01 | Open new student enrollment | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/02_NEW_STUDENT_ENROLLMENT_FROM_LOGIN.md |
| S02 | Complete Enrollment Form | Student / Applicant | CURRENT AND REACHABLE | ADD | STUDENT_MANUAL/03_ENROLLMENT_FORM.md |
| S03 | Validate and submit application | Student / Applicant | CURRENT AND REACHABLE | SUBMIT | STUDENT_MANUAL/03_ENROLLMENT_FORM.md |
| S04 | After submission and staff decision | Student / Applicant | CONDITIONAL / STATE DEPENDENT | VIEW | STUDENT_MANUAL/04_AFTER_ENROLLMENT_SUBMISSION.md |
| S05 | Student Portal login | Student / Applicant | CURRENT AND REACHABLE | SUBMIT | STUDENT_MANUAL/05_STUDENT_PORTAL_LOGIN.md |
| S06 | Dashboard | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/06_STUDENT_DASHBOARD.md |
| S07 | My Profile | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/07_STUDENT_PROFILE.md |
| S08 | My Subjects | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/08_STUDENT_SUBJECTS.md |
| S09 | My Grades and GWA | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/09_STUDENT_GRADES.md |
| S10 | My Requirements | Student / Applicant | CURRENT AND REACHABLE | VIEW, EXPORT | STUDENT_MANUAL/10_STUDENT_REQUIREMENTS.md |
| S11 | Announcements | Student / Applicant | CURRENT AND REACHABLE | VIEW | STUDENT_MANUAL/11_STUDENT_ANNOUNCEMENTS.md |
| S12 | Settings: change password | Student / Applicant | CURRENT AND REACHABLE | EDIT | STUDENT_MANUAL/12_STUDENT_SETTINGS_ACCOUNT.md |
| S13 | Logout | Student / Applicant | CURRENT AND REACHABLE | SUBMIT | STUDENT_MANUAL/14_STUDENT_LOGOUT.md |

## Tabs, fields, modals and endpoint coverage

Read [current field/control reference](evidence/field_reference.md) for literal labels, form names/types, modal paths and current source action references. [runtime inventory](evidence/runtime_inventory.json) records role navigation, headings, buttons, fields, options, links and PHP/JS outcomes. [detail checks](evidence/detail_ui_checks.json) supplements public form, selected editor/modal and denial paths. These working artifacts contain no passwords or session tokens.
