# 04. Student Lifecycle

## Overview

The student lifecycle in ERMIS covers the complete journey from initial registration through academic promotion and graduation. The system tracks students across academic years and semesters, with status changes synchronized between the master student record and period-specific academic records.

## 1. Student Registration

### Process
A new student enters the system through one of two paths:

**Path A: Staff-created (Registrar/Enrollment Coordinator)**
1. Staff navigates to `admin/index.php?page=students/manage_student`
2. Fills in student personal information in the form
3. System auto-generates a permanent Student ID using `StudentId::acquire()` and `StudentId::next()`
   - Format: `YYYY-XXXXX` where YYYY is the first 4 digits of the academic year and XXXXX is a zero-padded 5-digit sequence
   - Uses MySQL `GET_LOCK` for concurrency safety
4. Record saved to `student_list` table
5. Student is now in the system but not yet enrolled in any academic year

**Path B: Student self-registration (Student Portal)**
1. Student navigates to `student/apply_enrollment.php` or clicks "ENROLL NOW" on login page
2. Fills in enrollment application form with all personal and academic information
3. Creates portal account (username, password)
4. Submits via AJAX to `classes/Login.php?f=submit_enrollment_form`
5. System creates enrollment request with status 'Pending Review' (regular) or 'Pending Evaluation' (transferee)
6. Portal user account created in `users` table (type 5)
7. Student waits for admin approval

### Database Tables
- `student_list` — master student record
- `users` — portal account (type 5) for self-registration path
- `enrollment_requests` — enrollment application (self-registration path)

### Student ID
- **Format**: `YYYY-XXXXX` (e.g., `2025-00001`)
- **Permanent**: Same ID used across all academic years
- **Generation**: `StudentId::formatStudentId()` in `classes/StudentId.php`
- **Concurrency**: MySQL `GET_LOCK('student_id_YYYY', 15)` prevents race conditions

## 2. Enrollment Request Submission

### Process
1. Student submits enrollment application via portal
2. Or staff creates enrollment request on behalf of student
3. System records the request in `enrollment_requests` with:
   - `student_id` (links to `student_list`)
   - `student_type` ('regular' or 'transferee')
   - `academic_year`, `semester`
   - `course`, `year`
   - `total_units`
   - `status` (initial: 'Pending Review' for regular, 'Pending Evaluation' for transferee)
4. Subjects are recorded in `enrollment_request_subjects` with `selection_stage` and `selection_status`

### Initial Status by Student Type
| Student Type | Initial Status | Next Step |
|-------------|---------------|-----------|
| Regular | Pending Review | Registrar/Enrollment Coordinator review |
| Transferee | Pending Evaluation | Evaluator evaluates, then forwards to Enrollment Coordinator |

### Database Tables
- `enrollment_requests`
- `enrollment_request_subjects`

## 3. Enrollment Review

### Process (Regular Students)
1. Enrollment Coordinator or Registrar views request in `admin/enrollment/index.php`
2. Clicks "Review" to see details at `admin/enrollment/review.php?id=`
3. Can set status to 'Under Review' or directly approve/reject

### Process (Transferee Students)
1. Evaluator (type 3) evaluates the request via `admin/evaluate/eval_student_new.php`
2. Evaluator selects eligible subjects from curriculum
3. Evaluator completes evaluation → status becomes 'Forwarded to Enrollment Coordinator'
4. Enrollment Coordinator (type 2) reviews forwarded request
5. Can approve, reject, or return to evaluator

## 4. Approval or Rejection

### Approval Process
1. Authorized staff (Registrar type 1 or Enrollment Coordinator type 2) clicks "Approve"
2. Status changes to 'Approved'
3. System may create portal user account if not already created
4. Student becomes officially enrolled for that academic year/semester

### Rejection Process
1. Staff clicks "Reject" and provides remarks
2. Status changes to 'Rejected'
3. Remarks stored in `enrollment_requests.remarks`
4. Student notified (via portal or email)

### Return to Evaluator (Transferees Only)
1. Enrollment Coordinator returns request with reason
2. Status changes to 'Returned to Evaluator'
3. Evaluator can re-evaluate

### Authorization (`EnrollmentWorkflow::canApprove()`)
- Type 1 (Registrar): Can approve regular students in 'Pending Review', 'Submitted', 'Under Review'
- Type 2 (Enrollment Coordinator): Can approve transferees in 'Forwarded to Enrollment Coordinator', 'Pending Approval'; can approve regular students in same statuses as Registrar

### Database Tables
- `enrollment_requests`
- `users` (portal account creation if needed)

## 5. Student Record Creation

### Process
After enrollment approval:
1. If student record doesn't exist yet (self-registration path), one is created from enrollment form data
2. Student ID is assigned (auto-generated if new)
3. Academic history record may be created for the period
4. Subject enrollments are recorded

### Database Tables
- `student_list` (if not already created)
- `academic_history` (period record)
- `subject_for_report` (subject snapshot for reporting)

## 6. Student List Inclusion

### Process
Approved students appear in the student list at `admin/students/index.php`:
- Query: `SELECT * FROM student_list WHERE delete_flag = 0 ORDER BY lastname, firstname`
- Displayed with: Student ID, Name, Course, Year, Status badge
- Evaluators see preserved lists instead

### Database Tables
- `student_list`

## 8. Subject Assignment

### Process
1. Subjects are defined in `subject_list` with course, year_level, semester, units, prerequisite
2. Faculty are assigned to subjects via `faculty_subject`
3. Students are assigned to faculty-subject combinations via `faculty_student_subject`
4. Assignment includes academic_year and semester context

### Faculty Assignment Validation (`FacultySubjectStudents`)
- Faculty must be assigned to the subject (`faculty_subject` table)
- Student must be eligible for the subject (prerequisites checked via `PrerequisiteService`)
- Student must not already have a faculty assignment for same subject/period
- Student must be in the correct academic period

### Database Tables
- `subject_list`
- `faculty_subject`
- `faculty_student_subject`

## 9. Grade Encoding

### Process
1. Registrar sets grade submission deadlines via `admin/deadline/manage_deadline.php`
2. Deadline must be 'Open' for faculty to encode grades
3. Faculty navigates to `admin/grade/manage_grade.php?id=` for their assigned subject
4. Faculty enters Prelim, Midterm, and Initial (Final) grades for each student
5. Faculty submits for verification → status becomes 'submitted'

### Grade Computation
- Final Grade = (Prelim + Midterm + Initial) / 3
- Passing grade: 75 (on 50-100 scale) or equivalent on 1-5 scale
- Grade values validated: numeric, 50-100 or 1-5 range

### Database Tables
- `subjects_history`
- `grade_submission_deadlines`
- `grading_restriction`

## 10. Grade Verification

### Process
1. Registrar navigates to `admin/grade/for_verification.php`
2. Views all grades with verification_status = 'submitted'
3. Groups by class, subject, period, faculty
4. Approves individual grades, subjects, or all grades
5. On approval: verification_status → 'approved', final_approval_status set, final_approved_by recorded

### Verification States
- 'pending' — Faculty saved grade, not yet submitted
- 'submitted' — Faculty submitted for Registrar verification
- 'approved' — Registrar approved, grade is official


---

## Student Types

### Regular Students
- Standard enrollment path
- Initial status: 'Pending Review'
- Requirements: FORM 138, FORM 137, PSA BIRTH CERTIFICATE, DIPLOMA, GOOD MORAL / BRGY. CLEARANCE
- Evaluation not required before approval

### Transferees
- Transfer from another school
- Initial status: 'Pending Evaluation'
- Must be evaluated by Evaluator (type 3) before Enrollment Coordinator can approve
- Requirements: FORM 138, FORM 137, HONORABLE DISMISSAL, OTR
- Previous school info in `transfer_history` table

### Returning Students
- System supports returning students via status values
- Student status `3` = 'Returnee' in `academic_history.status` comment
- Student status `2` = 'Irregular' in `student_list.status` comment
- Returning student detection: checks `enrollment_requests.enrollment_source` for 'return' keyword

---

## Student Status

### Student List Status (`student_list.status`)
Comment in migration: `0=New,1=Regular,2=Irregular,3=Returnee,4=Transferred In,5=Failed,6=Transferred Out,7=Drop out,8=Graduated`

### Academic History Status (`academic_history.status`)
Comment: `1= New, 2= Regular, 3= Returnee, 4= Transferee`

### Academic History End Status (`academic_history.end_status`)
Comment: `0=pending, 1=Completed, 2=Dropout, 3=failed, 4=Transferred-out, 5=Graduated`

### Status Synchronization Issue (Issue #3)
Student status changes should properly synchronize Student Profile and Enrollment Data without requiring re-encoding. Currently, this synchronization may not be fully implemented — changing status in one place may not propagate to the other.

---

## Permanent Student ID

- Generated once at student creation
- Format: `YYYY-XXXXX` where YYYY = first 4 digits of academic year
- Remains the same across all academic years
- Used as primary reference in all tables (`student_list.id` is the internal PK, `student_list.student_id` is the permanent ID)
- Cross-year queries use `student_id` to find all records for a student
### Database Tables
- `subjects_history`
- `users` (Registrar who approves)

## 11. Student Promotion

### Process
1. At end of academic year, Registrar/Enrollment Coordinator runs promotion process
2. System checks each student's grades and prerequisite completion
3. Eligibility determined: 'eligible', 'not_eligible', 'already_processed', 'excluded', 'final_year'
4. If eligible, student progresses to next year level
5. Record stored in `student_progression` table

### Promotion Criteria
- Based on passing grades (75+)
- Prerequisite subjects must be passed
- Failed subjects may block promotion

### Database Tables
- `student_progression`
- `student_list` (year level updated)
- `subjects_history` (grades checked)

## 12. Academic-Year Progression

### Process
1. New academic year is set in `acad_info` table
2. `academic_year_personnel` assigns staff to the new year
3. Students' academic_history records are preserved for each year
4. New enrollment requests are created for the new year
5. Student IDs remain the same across years (permanent)

### Database Tables
- `acad_info`
- `academic_year_personnel`
- `academic_history`
- `enrollment_requests`

## 13. Student Profile History

### Process
1. Each student's profile shows all academic history across years
2. `StudentAcademicProfile::students()` resolves snapshots per academic year
3. History includes: course, year, semester, status, end_status
4. Subject history includes grades per subject per period

### Database Tables
- `academic_history`
- `subjects_history`
- `subject_for_report`
- `student_list`

## 7. Requirements Evaluation

### Process
1. Requirement types are defined in `requirement_types` with `applicable_student_type` ('All Students', 'Regular Students', 'Transferees')
2. Students submit documents via portal or staff uploads on their behalf
3. Submissions recorded in `student_requirements` with status tracking
4. Staff verifies/rejects submissions

### Requirement Statuses
- 'Not Submitted' → 'Submitted' → 'Under Review' → 'Verified' / 'Rejected' / 'Needs Resubmission'
- 'Not Applicable' for requirements that don't apply

### Regular Student Requirements
- FORM 138, FORM 137, PSA BIRTH CERTIFICATE, DIPLOMA, GOOD MORAL / BRGY. CLEARANCE

### Transferee Requirements
- FORM 138, FORM 137, HONORABLE DISMISSAL, OTR

### Database Tables
- `requirement_types`
- `student_requirements`

### Evaluation Workflow States (`EnrollmentWorkflow::canEvaluate()`)
- Only Evaluator (role 3) can evaluate transferee requests
- Valid statuses: 'Pending Evaluation', 'Evaluation in Progress', 'Returned to Evaluator'
- Actions: 'start', 'save', 'complete'

### Database Tables
- `enrollment_requests`
- `enrollment_request_subjects`
- `enrollment_evaluation_events` (evaluation audit trail)
- `enrollment_evaluation_subjects` (evaluated subjects)