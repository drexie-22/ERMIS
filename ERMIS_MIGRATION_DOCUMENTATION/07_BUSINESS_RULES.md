# 07. Business Rules

This document identifies all important business rules in the ERMIS system, verified through actual source code inspection.

## 1. Permanent Student ID Across Academic Years

### Rule
Each student receives a permanent Student ID at creation time that remains the same across all academic years.

### Implementation
- **File**: `classes/StudentId.php`
- **Method**: `StudentId::formatStudentId($academicYear, $sequence)`
- **Format**: `YYYY-XXXXX` where YYYY = first 4 digits of academic year, XXXXX = zero-padded 5-digit sequence
- **Concurrency**: Uses MySQL `GET_LOCK('student_id_YYYY', 15)` for atomic sequence generation
- **Storage**: `student_list.student_id` column
- **Verification**: Verified in `classes/EnrollmentWorkflow.php` `formatStudentId()`

### Difference Between Intended and Implemented
The ID includes the academic year prefix, which means the first 4 digits change based on when the student was created, but the full ID remains constant across all subsequent years.

## 2. Student Academic History

### Rule
Each student has one academic_history record per academic year/semester combination. Historical records are protected from modification.

### Implementation
- **File**: `classes/Master.php` `save_academic()` method (around line 779)
- **Protected fields**: `student_id`, `school_year`, `semester`, `course`, `year`
- **Additional protected for historical**: `status`, `end_status`
- **Error message**: "Existing academic snapshots retain their student, period, program and year level. Add a new period record for progression."

### Verification
- `academic_history` table has FK to `student_list` with ON DELETE CASCADE
- Protected fields checked via `preg_replace('/\s+/', '', ...)` comparison

---

## 3. Student Promotion Rules

### Rule
Students progress from one year level to the next based on eligibility determined by grades and prerequisite completion.

### Implementation

## 4. Enrollment Eligibility

### Rule
Enrollment requests must be approved before a student can be considered enrolled for an academic period.

### Implementation
- **File**: `classes/EnrollmentWorkflow.php`
- **Initial status**: Regular = 'Pending Review', Transferee = 'Pending Evaluation'
- **Approval authority**: 
  - Type 1 (Registrar): Can approve regular students in 'Pending Review', 'Submitted', 'Under Review'
  - Type 2 (Enrollment Coordinator): Can approve transferees in 'Forwarded to Enrollment Coordinator', 'Pending Approval'; also regular students
- **Transferee evaluation**: Must be evaluated by type 3 before EC can approve
- **Verification**: `EnrollmentWorkflow::canApprove($role, $studentType, $status)`

### Enrollment Status Flow
```
Draft → Submitted → Under Review → Pending Evaluation → Evaluation in Progress → Evaluated → Forwarded to Enrollment Coordinator → Pending Approval → Approved/Rejected
                    ↑                              ↓                                          ↓
                    └──────────────── Returned to Evaluator ←─────────────────────────────────┘
```

---

## 5. Regular and Transferee Requirements

### Rule
Different document requirements apply based on student type.

### Implementation

## 7. Grade Computation Using Subject Units

### Rule
Final grade is the average of Prelim, Midterm, and Initial (Final) grades.

### Implementation
- **File**: `admin/grade/manage_grade.php` (line 28) and `admin/grade/for_verification.php` (line 13)
- **Formula**: `(prelim_grade + midterm_grade + initial_grade) / 3`
- **Validation**: All three grades must be numeric (50-100 or 1-5 scale) for final grade computation
- **GWA**: Unit-weighted average computed by `AcademicGwa::value()` — only approved final grades count
- **File**: `classes/AcademicGwa.php`

### GWA Computation
```php
$accumulator['weighted'] += (float)$finalGrade * (float)$units;
$accumulator['units'] += (float)$units;
$gwa = $accumulator['weighted'] / $accumulator['units'];
```
- Only grades with `final_approval_status = 'approved'` are included
- Division by zero returns null (no GWA if no approved grades)

---

## 8. Prelim, Midterm, and Final Grading

### Rule
Grades are encoded in three periods: Prelim, Midterm, and Final (Initial). Each period has independent verification status.

### Implementation
- **File**: `admin/grade/manage_grade.php`
- **Fields**: `prelim_grade`, `midterm_grade`, `initial_grade`
- **Verification**: Separate verification status for each period (`prelim_verification_status`, `midterm_verification_status`, `finals_verification_status`)
- **Grade submission deadline**: Controlled by `grade_submission_deadlines` table per grading period
- **Grading restriction**: Controlled by `grading_restriction` table (prelim/midterm/final/finalgrade flags)

### Issue #4: Grade Encoding Should Support Prelim Through Midterm
The system supports Prelim, Midterm, and Final grades. Issue #4 refers to ensuring the workflow properly supports all three periods with independent verification.

---

## 9. Grade Verification and Approval

### Rule
Faculty submits grades; Registrar verifies and approves them. Only approved grades are visible to students.

### Implementation
- **File**: `admin/grade/for_verification.php` (Registrar only, type 1)
- **Verification states**: pending → submitted → verified → approved
- **Approval methods**: `approve_grade` (individual), `approve_subject` (all for subject), `approve_all_grades` (global)
- **Student visibility**: `student/grades.php` filters by `final_approval_status = 'approved'`
- **Notifications**: `user_notifications` table with type 'grade_approval'

---

## 10. Academic-Year-Specific Personnel Assignments

### Rule
Personnel (Enrollment Coordinator, Records Staff, Scholarship Coordinator) are assigned to specific academic years/semesters. Changes to current year should not modify historical assignments.

### Implementation
- **File**: `admin/info/manage_acad_info.php`
- **Table**: `academic_year_personnel` with UNIQUE KEY on (academic_year, semester)
- **AJAX**: `classes/Master.php?f=save_academic_year_personnel`
- **Issue #1**: Changing assigned personnel for current academic year should NOT modify historical academic-year assignments — this appears to be implemented via the UNIQUE constraint per (academic_year, semester)

---

## 11. Student Status Synchronization

### Rule
Student status changes should properly synchronize Student Profile and Enrollment Data without requiring re-encoding.

### Implementation
- **Issue #3**: Status synchronization between `student_list.status` and `academic_history.status`/`end_status` may not be fully implemented
- **Migration**: `ermis_enhancements.sql` attempts to add sync logic
- **Current behavior**: Status is stored in both `student_list` and `academic_history`; changes may not propagate automatically between them

---

## 12. Grade Submission Deadlines

### Rule
Faculty can only encode grades when the submission deadline is 'Open' for the current grading period.

### Implementation
- **Table**: `grade_submission_deadlines`
- **Status computation**: Upcoming (now < start), Open (start <= now <= deadline), Closed (now > deadline)
- **Auto-update**: Migration SQL updates expired deadlines to 'Closed'
- **File**: `classes/Master.php` `evaluateGradingStatus()` and `compute_deadline_status()`
- **Frontend**: Polls every 5 seconds via AJAX for deadline status changes

---

## 13. Enrollment Workflow Authorization

### Rule
Different roles have different authorization levels for enrollment actions.

### Implementation
- **File**: `classes/EnrollmentWorkflow.php`
- **canEvaluate()**: Only type 3 (Evaluator) can evaluate transferee requests
- **canApprove()**: Types 1 and 2 can approve; specific statuses per student type
- **canReturnToEvaluator()**: Only type 2 can return transferee requests to evaluator

---

## 14. Password and Security Rules

### Rule
- Passwords are MD5-hashed before storage
- Password confirmation required for delete operations (120-second window)
- Maximum 5 password attempts within 5 minutes before lockout
- Username must be unique
- Faculty (type 4) requires valid email address

### Implementation
- **File**: `classes/Master.php` `confirm_delete_password()` and `require_delete_password_confirmation()`
- **File**: `classes/Login.php` `login()` method
- **File**: `classes/Users.php` `save_users()` method

---

## 15. Requirement Status Categories

### Rule
Requirement statuses are grouped into categories for summary display.

### Implementation
- **File**: `classes/StudentRequirements.php` `category($status)` method
- **Submitted**: 'Submitted', 'Verified'
- **Missing**: 'Not Submitted', 'Rejected', 'Needs Resubmission'
- **Pending**: 'Under Review', 'Not Applicable'
- **Complete**: All requirements are 'Submitted' or 'Verified'
- **File**: `classes/StudentRequirements.php` `documents($studentType)` method
- **Table**: `requirement_types` with `applicable_student_type` column

### Regular Student Requirements
- FORM 138, FORM 137, PSA BIRTH CERTIFICATE, DIPLOMA, GOOD MORAL / BRGY. CLEARANCE

### Transferee Requirements
- FORM 138, FORM 137, HONORABLE DISMISSAL, OTR

### Requirement Status Flow
```
Not Submitted → Submitted → Under Review → Verified / Rejected / Needs Resubmission
                                      ↑                                      ↓
                                      └────────────── Not Applicable ────────┘
```

---

## 6. Subject Assignment

### Rule
Subjects are assigned to faculty, and students are assigned to faculty-subject combinations per academic period.

### Implementation
- **File**: `classes/FacultySubjectStudents.php`
- **Tables**: `faculty_subject`, `faculty_student_subject`
- **Validation**: 
  1. Faculty must be assigned to the subject
  2. Student must be eligible (prerequisites checked via PrerequisiteService)
  3. Student must not already have a faculty assignment for same subject/period
  4. Student must be in the correct academic period
- **Concurrency**: Uses SELECT ... FOR UPDATE for locking

### Context Resolution
- **File**: `classes/StudentSubjectContext.php`
- **Method**: `resolve()` determines course, year level, standing from academic_history, subject_for_report, or current student record
- **File**: `classes/ProgressionSubjectEnrollment.php`
- **Table**: `student_progression`
- **Eligibility values**: `eligible`, `not_eligible`, `already_processed`, `excluded`, `final_year`
- **Processed flag**: `processed` = 1 means promotion actually applied
- **Prerequisite checking**: Via `PrerequisiteService::check()`

### Database Schema
- `student_progression` table with UNIQUE KEY on (student_id, academic_year)
- Tracks from_year_level, to_year_level, eligibility, reasons, failed_subjects, prereq_violations