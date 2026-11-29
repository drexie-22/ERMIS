# Course/year grouping and structured enrollment addresses

Implemented and verified locally on September 22?23, 2026.

## Files modified

- `admin/classroom/index.php`
- `admin/classroom/manage_classroom.php`
- `admin/classroom/new_manage_classroom.php`
- `admin/classroom/view_classroom.php`
- `admin/enrollment/review.php`
- `admin/enrollment/statistics.php`
- `admin/faculty/index.php`
- `admin/faculty/view_faculty.php`
- `admin/grade/admin_grade.php`
- `admin/grade/for_verification.php`
- `admin/grade/index.php`
- `admin/grade/manage_grade.php`
- `admin/grade/update_grade.php`
- `admin/inc/navigation.php`
- `admin/index.php`
- `admin/report/enrollment_report.php`
- `admin/report/report_data.php`
- `admin/report/update_excel.php`
- `admin/requirements/students.php`
- `admin/section/enter_students.php`
- `admin/section/index.php`
- `admin/section/view_section.php`
- `admin/students/manage_student.php`
- `student/academic_status.php`
- `student/apply_enrollment.php`
- `student/enrollment.php`
- `student/evaluation_print.php`
- `student/subjects.php`
- `student/_portal_data.php`
- `classes/Ajax.php`
- `classes/EnrollmentStatisticsReport.php`
- `classes/Login.php`
- `classes/Master.php`
- `classes/StudentRequirements.php`
- `tests/EnrollmentFormValidationTest.php`
- `tests/EnrollmentStatisticsReportTest.php`
- `config.php`

New files:

- `admin/faculty/manage_students.php`
- `classes/FacultySubjectStudents.php`
- `classes/StudentAddress.php`
- `inc/enrollment_address.php`
- `dist/js/enrollment-address.js`
- `assets/geography/philippines.json`
- `assets/geography/README.md`
- `assets/geography/LICENSE`
- `database/course_year_subject_assignments.sql`
- `database/structured_student_addresses.sql`
- `tests/CourseYearWorkflowTest.php`
- `tests/CourseYearPagesTest.php`

This report: `docs/course-year-address-revision.md`.

## Section dependencies discovered

Enrollment approval wrote student sections and subject-ledger sections. Faculty grade lists, edit authorization, submission and verification inferred faculty ownership through sections. Progression searched for a destination section. Student Portal pages, requirement views, report filters and enrollment statistics displayed or queried student sections. The existing Faculty subject registrations use `faculty_subject.section_id`.

## Section-related structures retained for compatibility

Retained `section_list`, `student_list.section_id`, `student_section_assignments`, `subject_for_report.section_id` and `faculty_subject.section_id`. Historical report queries may still read these retained columns, but cannot filter current students by a supplied section. No historical student, grade, enrollment or subject record was deleted by this transition.

## Section-related active functionality removed

Removed section entry navigation, current student section displays, the enrollment-approval selector/requirement, report section filters and destination-section progression requirements. Retired section/student-classroom entry routes return guidance to Student Lists, and their write actions reject assignment changes. New subject enrollments use NULL section references. The Faculty Subjects & Section area and its existing faculty subject registrations remain available.

## Course + Year Level grouping

Student pages retain Course and Year Level. Enrollment statistics group by the configured `course_list.description` abbreviation and `year_level.alt`; the installed configuration supplies BSCS, BSCrim, BSHM and HMT. No course examples are hard-coded. Progression changes the year and preserves the course and historical section value.

## Faculty subject/student assignment structure

`faculty_student_subject` links the existing `faculty_subject` registration to student, subject, academic year and semester. Manage Students lists approved subject enrollees in the matching curriculum, excludes inactive/withdrawn students and checks the existing PrerequisiteService. Approved subject enrollment supplies year eligibility, including irregular students. Adding/removing faculty ownership does not create or delete subject-history or enrollment rows.

## Duplicate assignment prevention

A unique database key covers `student_id, subject_id, academic_year, semester`. Transactions and student-row locks serialize changes; duplicate-key failures return a normal validation response. Every request checks faculty ownership of the registration and a CSRF token. Different subjects or academic periods can use different faculty members. Removal deletes only the faculty ownership relationship.

## Faculty Grades became subject-based

Grades lists faculty subjects and retrieves students by explicit faculty ownership plus subject, AY and semester. Both the edit modal and save action enforce this ownership; unrestricted legacy history writes cannot be used by Faculty. Submission operates on the same owned set. Registrar verification groups by subject, period and submitting faculty. Grade computation, deadline state logic, final approval and GWA calculation are unchanged.

## Address data source

Bundled local JSON from [fish-and-bear/psgc](https://github.com/fish-and-bear/psgc), snapshot `e360c9da26ae9455f357ab7d048389a1a8f05c2a`, distributed under MIT. Upstream describes its source as PSA PSGC Q1 2026. The local copy contains 102 province/equivalent parent groups, 1,656 cities/municipalities and 42,010 barangays. Every parent reference was checked. See assets/geography/README.md for provenance and update guidance. Enrollment makes no external geographic API requests.

## Address database fields

Added nullable string codes: `present_province_code`, `present_municipality_code`, `present_barangay_code`, `permanent_province_code`, `permanent_municipality_code`, `permanent_barangay_code`. Existing `present_address` and `permanent_address` are generated server-side as Barangay, Municipality/City, Province. Existing profiles, evaluation views, Student Portal and reports continue using these synchronized strings.

## Present Address

Shared PHP markup and JavaScript implement Province ? Municipality/Town/City ? Barangay. Parent changes clear lower selections. Required selectors prevent incomplete submissions. Saved codes reconstruct selections on edit; exact unambiguous legacy three-part addresses can also be preselected.

## Permanent Address

Uses the same independent cascading selectors and server validation. It never reverts to manual free text.

## Same as Present Address

Checking the box copies and disables permanent selectors, keeps them synchronized as present selections change, and posts the checkbox plus present codes. The server independently copies and validates the source codes. Unchecking re-enables permanent selectors with the currently displayed values. Matching saved structured addresses automatically check the box.

## Backend geographic validation

Both student save and enrollment submission validate ten-digit codes against the local hierarchy and verify city?province and barangay?city relationships. Unknown codes, malformed codes and valid codes with incorrect parents fail before writes. Posted free-text address values cannot override the generated address. Existing capitalization, exact 11-digit 09 mobile validation, account fields and Regular/Transferee routing remain in place.

## Tests performed

- EnrollmentFormValidationTest.php: 111 checks; regular/transferee signup, staff create/edit, structured address persistence/rendering, names, mobile validation and direct invalid requests.
- CourseYearWorkflowTest.php: 45 checks; ownership, prerequisites, inactive students, duplicate rejection, removal/reassignment, different subjects/years/semesters, grade privacy, period grades, final calculation, submission deadlines, Registrar verification/final approval, section-free enrollment approval/ID generation, progression, independent addresses and HTTP geographic tampering.
- CourseYearPagesTest.php: 65 authenticated HTTP and data-preservation checks across all five roles, including Faculty ownership/CSRF denials.
- EnrollmentStatisticsReportTest.php: 593 checks including Excel, reports, transferee approval/rejection and preservation of historical section data.
- EvaluationFormTest.php: 408 checks for complete/partial/missing grades.
- registrar_student_requirements.php: 97 checks.
- TransfereeGradeTest.php: 39 checks, including prerequisite relationships.
- EnrollmentWorkflowTest.php and AcademicGwaTest.php passed.
- Chrome: 14 cascading/synchronization/validation checks and 10 saved-address edit/reload checks; Faculty Manage Students controls, subject navigation and grade columns verified. No page JavaScript errors reported.
- PHP lint passed for 43 changed/new PHP files; new JavaScript syntax checked.

Successful write tests used connection-local temporary tables or rollback-only connections. HTTP role tests compared student, grade, subject-ledger, enrollment and credited-unit contents before/after and confirmed preservation.

## Remaining issues and legacy-data handling

No known failing check in the revised workflows. Migration imported 17 unambiguous legacy faculty ownership rows. Four ambiguous historical student/subject/period groups were not guessed; none is in the active academic period. Their academic records remain available to authorized staff. Unmatched historical free-text addresses remain stored and visible on edit, but require the user to choose valid geographic components before saving.

## Database migration deployment

Both migrations were applied to the local sis_db installation. For another installation, back up its database and apply `database/course_year_subject_assignments.sql`, then `database/structured_student_addresses.sql` before deploying the updated PHP. The first migration has a one-time legacy import marker so rerunning it cannot resurrect a deliberately removed faculty assignment. No DROP TABLE or destructive historical cleanup is included.
