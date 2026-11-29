# Required enrollment fields and Coordinator access

Implemented for the request in attachment `721bf5b8-3e75-4100-b442-141d763f9fff`.

## Forms and validation

Registrar and Enrollment Coordinator share `admin/students/manage_student.php`.
Every editable admission field on New Student is required, including middle name,
email, Facebook name, school history, strand, parents and guardian information.
The login enrollment form, `student/apply_enrollment.php`, applies the same rule
to its visible personal, academic, address, family and account fields. Previous
college fields remain required because they are visible in the existing form.
The Other Relationship input is required when its conditional row is displayed.

`classes/EnrollmentFields.php` validates the required field contract before any
record writes. It rejects omitted, empty and whitespace-only values, including
Unicode whitespace; validates email, date of birth, guardian mobile and fixed
select values. Course/year selections are checked against the database; the
public flow retains its active academic-year and semester checks. Existing
`StudentAddress` validation checks the geographic hierarchy and derives address
strings. Same as Present Address still copies the selected address safely.

`dist/js/enrollment-form.js` requires editable controls, rejects trimmed empty
values and validates both student and guardian mobile numbers. HTML requirements
and mobile patterns are also present. AJAX failures retain entered values and
show the server message; invalid requests create no partial student/account.

Student IDs remain read-only and automatically allocated. Hidden/generated
fields and optional choice checkboxes do not require manual entry. Existing
explicit parent N/A choices remain supported and save N/A rather than blanks.
New records cannot use Guardian N/A to bypass mandatory guardian information.
Legacy editing retains its prior requirements; adding a guardian number enforces
the mobile convention, and existing missing/N/A values remain readable/editable.

## Guardian Contact Number

Reused the existing string column `student_list.guardian_number`. No SQL migration,
schema alteration, ID renumbering or historical-data backfill is required.

Both forms show Guardian Contact Number with guardian information. New
applications require exactly 11 digits starting with 09. The public handler saves
it on creation and on the existing-applicant update path. It reloads in the staff
editor and is displayed in Student Details and Enrollment Request Details for
both staff roles. Old missing values display Not recorded. Unassigned student
numbers in application review display Assigned on approval.

## Coordinator navigation and permissions

The existing shared Progression link and Coordinator Requirements link were
nested inside a Registrar-only maintenance condition, which hid them from
Coordinators. They now sit outside that condition, with one entry each.
Registrar maintenance items retain their original restriction.

Coordinator Requirements opens the existing Student Requirements checklist at
`requirements/students`; it reuses the same batch membership, required documents,
statuses, stored file records, download route and edit/upload modal as Registrar.
The checklist page, modal and save action now accept authenticated Registrar and
Coordinator roles only. Their login role must match their user role. Existing
tokens, document applicability and upload/status protections remain in place.
Registrar's Requirements menu and general module remain available.

Progression reuses the existing role 1/2 service and UI. No duplicate promotion
logic was introduced. Its denied page now returns HTTP 403. Successful promotion
inserts the target-year history and leaves the previous-year snapshot unchanged;
repeat processing does not add duplicate snapshots.

## Production files changed

- `classes/EnrollmentFields.php` (new)
- `classes/Login.php`
- `classes/Master.php`
- `dist/js/enrollment-form.js`
- `student/apply_enrollment.php`
- `admin/students/manage_student.php`
- `admin/students/view_student.php`
- `admin/enrollment/review.php`
- `admin/inc/navigation.php`
- `admin/requirements/students.php`
- `admin/requirements/manage_student_requirement.php`
- `admin/progression/index.php`

Test files added/updated: `EnrollmentFormValidationTest.php`,
`AcademicHistoryRevisionTest.php`, `registrar_student_requirements.php`,
`RequiredEnrollmentPagesTest.php`, `RequiredEnrollmentBrowserTest.ps1`.

## Verification

- PHP syntax checks on changed files and JavaScript syntax check passed.
- EnrollmentFormValidationTest: 806 checks. Blank/whitespace required fields,
  invalid guardian numbers and selections, successful public/staff saves,
  automatic IDs, saved guardian reload, application review and Student Details
  display, editor persistence, unchanged mobile/account conventions.
- Requirements: 154 checks. Both staff roles can save checklist statuses and load
  existing records; unauthorized roles, foreign batches and inapplicable documents
  are rejected. Test changes were rolled back.
- AcademicHistoryRevisionTest: 296 checks. Both roles create students and progress
  fixtures; previous-year rows are identical after progression, target-year levels
  are correct, and repeat processing creates no duplicates.
- RequiredEnrollmentPagesTest: 27 live HTTP checks. Both staff menus contain one
  link per module; pages and modal permissions work; unauthorized roles are denied;
  invalid saves leave real tables unchanged; public semester lookup works.
- Headless Edge: Registrar 94, Coordinator 94 and public form 98 checks. Required
  controls, blank/whitespace rejection, guardian format, valid corrected forms,
  generated student IDs and retained values. These tests use captured page files
  in OS temporary storage; public semester options come from the live lookup.
  An isolated browser profile permits the file captures to fetch local assets.
- Existing regression suites passed: 29,953 live historical list/profile/detail/
  XLSX checks, 966 historical profile checks, 141 original-layout checks,
  16 Student Details/Add Subjects checks, and enrollment role/stage guards.

Successful creation/progression tests use connection-local temporary tables.
Requirements action tests use a rollback boundary. Live page tests verify hashes
of real student, academic, enrollment, progression and requirements tables.
No real student, enrollment or academic history was changed by these tests.

No remaining blocker found for this revision. Existing Student List and Student
Profile layouts, historical year retrieval and report exports are preserved.
