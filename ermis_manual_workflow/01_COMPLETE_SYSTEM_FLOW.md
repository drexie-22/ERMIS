# Complete operational flow

The current workspace, inspected on 8 October 2026, is the authority. UI checks use the refreshed isolated sis_db_manual copy. No production browser requests or production business mutations were performed.

## Preparation

Registrar establishes the active academic year/semester and assigned report personnel from Dashboard, confirms active courses and curriculum subjects/prerequisites, prepares active accounts and requirement definitions, and schedules grading windows. Existing Section rows remain an assignment selector dependency; there is no current general Class workflow.

## New regular applicant

Login → Student → ENROLL NOW → Enrollment Form → Submit Enrollment Application → Pending Review and inactive linked account → Registrar or Coordinator review → subject checkboxes and staff document review → Approve → permanent ID if missing, confirmed subject ledger, academic snapshot, active linked account → Student Sign In → Portal. Set Under Review is available before the decision. Reject requires remarks and leaves the pending account inactive.

## New transferee

The same public form with Transferee → Pending Evaluation → Evaluator Transferee Evaluations → Edit eligible subjects/notes → Save Changes (Evaluation in Progress) or Complete & Forward → Forwarded to Enrollment Coordinator → Coordinator confirms an eligible subset, checks prerequisites/documents → Approve, Reject or Return to Evaluator. Returned work comes back to the Evaluator queue. Registrar cannot decide transferee requests. Passing Credited equivalents saved in Edit Transferee Grades can satisfy prerequisites; transferred grades are separate from institutional grades and Portal GWA.

## Existing / returning student

Existing active account → Student Sign In → Portal. There is no returning enrollment or add/drop menu in the seven-page allowlist. Personnel locate the existing identity, add an academic snapshot/authorized period record and add or auto-enroll eligible subjects for its context. Student Progression is the explicit bulk year-level path. No duplicate student/account or regenerated ID is required. A personnel New Student save creates an ID immediately and a snapshot but no portal account/request; do not equate it with the public approval path.

## Subject and Faculty preparation

Personnel approve request subjects or add/auto-enroll against a trusted historical snapshot → official subject_for_report rows → Registrar or Faculty adds Faculty subject assignment → owning Faculty uses Manage Students → explicit faculty_student_subject ownership for student/subject/year/semester → owned grade list and Portal Instructor. Same subject may be assigned to multiple Faculty, but one student/subject/period may have only one Faculty owner. Section selector labels remain; ownership no longer depends on general Class membership.

## Grading

Registrar deadline plus enabled period restriction → Faculty saves valid pending Prelim/Midterm/Final values during their respective Open windows → Faculty submits each period → Registrar For Verification approves each submitted period → all three verified and valid triggers automatic equal-mean Final Grade release → approved unit-weighted GWA and Student Portal visibility. No separate final approval; no queue reject action. Periods can be simultaneously open when configured; do not assume mandatory sequential entry.

## Next academic year

Registrar creates the intended target year → Registrar or Coordinator selects target year/semester/course in Student Progression → Preview Progression → inspect grouped students/details → Apply Progression for the entire eligible scope → one-year-level master update, target snapshot, eligible target subjects/grade rows, blocked/existing results and logs. IDs and older snapshots persist. Failed/missing prerequisites block individual subjects, not promotion. Changing the global year is a separate action; selecting an old year for a report reads old standing.

## Requirements, reporting and communication

Registrar definitions → Registrar/Coordinator batch/student checklist → Manage / Upload and status review → Portal view/download. Personnel fixed checklist summaries and Portal dynamic definition filtering differ. There is no implemented automatic requirement-completeness approval gate. Generate reports using explicit program/year/semester filters after relevant official data exists; print/export does not mutate enrollment or apply progression. Announcements follow role audience/date filters; personnel notifications mark read on visit, while stored Student notifications lack a current Portal reader.

## Distinguish these record states

| State / identifier | Meaning |
|---|---|
| Permanent Student ID | Persistent YYYY-NNNNN identity; different from internal student_list.id and Portal Username. |
| Academic status | New/Regular/Irregular/Returnee/Transferred In/Failed/Transferred Out/Drop out/Graduated standing. |
| Student type | Regular or Transferee; controls application evaluation and document lists. |
| Enrollment request status | Pending Review/evaluation/Coordinator decision/Approved/Rejected workflow for a period; separate from standing. |
| Account status | Active or inactive login permission; public submission starts inactive. |
| Requirement status | Document submission/review condition; does not automatically approve enrollment. |
| Period grade status | Pending/submitted/verified for each of Prelim, Midterm and Final. |
| Final grade approval | Release only after all three verified valid period inputs through the current verification workflow. |

Never substitute one state for another when writing instructions or interpreting a screen.
