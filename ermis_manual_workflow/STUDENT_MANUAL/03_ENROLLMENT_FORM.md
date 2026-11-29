# ENROLLMENT FORM

Verified against current workspace source on 8 October 2026. Read the accompanying uncertainties before preparing Word pages.

<a id="S02"></a>

## S02 — Complete Enrollment Form

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Complete Enrollment Form

PURPOSE: The form contains the information needed for staff review/evaluation and a pending portal account.

WHEN TO USE: When complete enrollment form is needed in the operational sequence.

PREREQUISITES: For public enrollment, no authenticated account is needed; active course/year/semester configuration must exist. 

STARTING PAGE: Enrollment Form

STEPS:

1. Select Student Type (Regular or Transferee), Course, Year Level and Semester. Enter First Name, Middle Name and Last Name.
2. Complete Sex, Date of Birth, Civil Status, Nationality, Email, Facebook Name, Mobile #, Place of Birth and Religion.
3. For Present Address select Province / equivalent area → Municipality / Town / City → Barangay. Select Permanent Address independently or check Same as Present Address.
4. Complete Senior High School, Senior High School Address, Senior High Academic Year, Strand, Previous College, College Address, College Academic Year and Previous Course.
5. Complete Father Name/Address/Number and Mother Name/Address/Number; use each parent’s N/A option where applicable. Complete Guardian Name, Guardian Address, Guardian Relationship and Guardian Contact Number. For Other relationship enter Other Relationship. Choose Preferred Contact.
6. Choose Portal Username, Password and Confirm Password. Review the field reference below and all entries before submission.

EXPECTED RESULT: The form contains the information needed for staff review/evaluation and a pending portal account.

WHAT ERMIS DOES AUTOMATICALLY: Geographic selectors filter by their parent; Same as Present copies validated geographic choices; descriptive text normalizes word beginnings on blur/submission.

WHAT HAPPENS NEXT: Submit the application after resolving required-field messages.

RELATED ROLE / NEXT ROLE: Submit the application after resolving required-field messages.

IMPORTANT NOTES: All eligible visible controls are made required by EnrollmentForm.attach, even where printed labels lack an asterisk. Middle Name, Email, Facebook Name and school-background fields are required by current validation. For unavailable background information seek staff guidance; no dedicated background N/A control exists. Only parent N/A is supported; a guardian/contact is required. Student ID, NSTP, Section, applicant subject selection and file uploads are absent.

ERROR / EMPTY STATE BEHAVIOR: If the record or permitted data is unavailable, return to the list, verify the selected academic period, and contact the Registrar. Do not treat an empty list as successful processing.

SCREENSHOT RECOMMENDATION: S02-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/apply_enrollment.php`; `inc/enrollment_address.php`; `dist/js/enrollment-form.js`; `dist/js/enrollment-address.js`; `classes/EnrollmentFields.php`; `classes/StudentAddress.php`

DATABASE TABLE(S): `student_list`, `acad_info`, `course_list`, `year_level`, `semester`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

<a id="S03"></a>

## S03 — Validate and submit application

MANUAL: ERMIS STUDENT MANUAL

ROLE: Student / Applicant

FUNCTION: Validate and submit application

PURPOSE: Regular request starts Pending Review; transferee starts Pending Evaluation.

WHEN TO USE: When validate and submit application is needed in the operational sequence.

PREREQUISITES: For public enrollment, no authenticated account is needed; active course/year/semester configuration must exist. 

STARTING PAGE: Enrollment Form

STEPS:

1. Use exactly 11 digits starting with 09 for Mobile # and Guardian Contact Number, without +63, spaces or punctuation.
2. Enter a valid Email and Date of Birth. Password must have at least six characters and match Confirm Password.
3. Click Submit Enrollment Application once. Correct highlighted/returned required-field or validation errors and retry only after reviewing the result.
4. On Enrollment submitted successfully. read the status, then click CLOSE to return to login.

EXPECTED RESULT: Regular request starts Pending Review; transferee starts Pending Evaluation.

WHAT ERMIS DOES AUTOMATICALLY: Checks active year/course, semester/year level, geographic combination, username/identity/period duplicates; saves student, request and inactive linked account atomically with zero subjects/units.

WHAT HAPPENS NEXT: Wait for personnel processing; submission alone does not allow portal login.

RELATED ROLE / NEXT ROLE: Wait for personnel processing; submission alone does not allow portal login.

IMPORTANT NOTES: Username/password/email/mobile are not title-cased. If academic year changed, refresh the form before retrying. No confirmation Print button or public status tracker is available.

ERROR / EMPTY STATE BEHAVIOR: Required-field/invalid-mobile/address/date/email errors stop submission. Duplicate Username requests a different username; an existing linked account directs the applicant to login. Network/server failure shows an error and re-enables Submit; ask staff to check whether the request exists before repeating uncertain submissions.

SCREENSHOT RECOMMENDATION: S03-SHOT; one normal screenshot or rectangular crop with the page title, relevant controls and resulting state. [SCREENSHOT PLACEHOLDER — USER WILL INSERT]

SOURCE FILE(S): `student/apply_enrollment.php`; `classes/Login.php:submit_enrollment_form`; `classes/EnrollmentFields.php`; `classes/EnrollmentWorkflow.php`

DATABASE TABLE(S): `student_list`, `enrollment_requests`, `users`, `student_notifications`

VERIFICATION: CURRENT AND REACHABLE. Source/action reviewed; UI evidence is recorded separately in evidence/runtime_inventory.json. Business-changing submissions were not executed for this procedure unless expressly stated in the evidence.

## Enrollment field reference

| Field group | Required / accepted behavior |
|---|---|
| Student Type, Course, Year Level, Semester | Select offered values; active course and server-current period required. Regular or Transferee determines the review route. Semester table row id 3 is omitted here. |
| First, Middle, Last Name | Required; normalized descriptive text. Duplicate first/last/date-of-birth applicant checks apply. |
| Sex, Date of Birth, Civil Status, Nationality | Required; use available choices and a valid date. No permanent Student ID entry exists. |
| Email, Facebook Name, Place of Birth, Religion | Required even where no printed asterisk appears; valid email format. |
| Mobile #, Guardian Contact Number | Exactly 11 digits beginning 09. No +63 or silent truncation. |
| Present / Permanent Address | Required province/equivalent, municipality/town/city and barangay selection from local hierarchy; changing a parent resets children. Same as Present Address copies the hierarchy. |
| Senior High School, address, academic year, Strand; Previous College, address, academic year, course | Required by current shared validation. No school-background N/A checkbox; seek staff guidance if unavailable. |
| Father / Mother Name, Address, Number | Required unless the corresponding parent N/A checkbox is selected. This exception does not exempt the guardian. |
| Guardian Name, Address, Relationship, Contact | Required; Other Relationship is conditionally required when Other is selected. N/A guardian is rejected. |
| Preferred Contact | Choose the available preferred parent/guardian contact. |
| Portal Username, Password, Confirm Password | Username must be available; password minimum 6 characters and matching confirmation. Keep credentials out of screenshots. |

Public inputs do not include NSTP, Section, subject selection or upload. Submission creates a pending inactive account; CLOSE returns to login. Read S02–S04 before presenting this table as instructions.

