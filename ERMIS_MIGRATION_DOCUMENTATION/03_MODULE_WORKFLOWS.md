# 03. Module Workflows

This document describes the complete workflow for each module in the ERMIS system, including purpose, authorized roles, access method, actions, input fields, validation, processing logic, database tables, related modules, expected output, and dependencies.

## 1. Dashboard

### Purpose
Displays system overview statistics, recent activities, active users, academic information, and grade deadline status.

### Authorized Roles
All roles (1-5)

### Access
- URL: `admin/index.php?page=home` or `student/index.php?page=dashboard`
- File: `admin/home.php` (staff), `student/dashboard.php` (student)

### Available Buttons and Actions
- View academic year/semester information
- Edit academic data (edit_data button)
- Activate/deactivate grade input (edit_activity button)
- View all activities link
- View recent activity log entries

### Input Fields
None (read-only dashboard)

### Processing Logic
- Queries `project_list` for project counts by status
- Queries `report_list` for report counts
- Queries `users` for active users (last_activity within timeframe)
- Queries `grade_submission_deadlines` for active deadlines
- Calls `Master::evaluateGradingStatus()` for grading period state

### Database Tables
- `project_list`, `report_list`, `users`, `grade_submission_deadlines`, `acad_info`

### Expected Output
Dashboard view with stat cards, recent activities, active users list, academic info banner

---

## 2. Academic Information

### Purpose
Manage the current active academic year and semester, and assign personnel (Enrollment Coordinator, Records Staff) to specific academic years.

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=info/manage_acad_info`
- File: `admin/info/manage_acad_info.php`
- AJAX: `classes/Master.php?f=save_acad_info` and `f=save_academic_year_personnel`

### Available Buttons and Actions
- Save academic info (school_year, semester)
- Save personnel assignments (Enrollment Coordinator, Records Staff, designations)

### Input Fields
- `semester` (select from `semester` table)
- `school_year` (text input)
- `enrollment_coordinator_id` (select from users)
- `records_staff_id` (select from users)
- `enrollment_coordinator_designation` (text, default: "Enrollment Coordinator")
- `records_staff_designation` (text, default: "Records Staff")

### Validation Rules

---

## 3. User Management

### Purpose
Manage staff and student user accounts, positions, and credentials.

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=user`
- File: `admin/user/index.php`, `admin/user/list.php`, `admin/user/manage_user.php`, `admin/user/manage_position.php`, `admin/user/position.php`
- AJAX: `classes/Users.php?f=save|delete|save_employee|delete_employee|verify_user|toggle_status|reset_password`

### Available Buttons and Actions
- Add new user
- Edit user details
- Delete/deactivate user (requires password confirmation)
- Toggle user status
- Reset password
- Manage positions (position_list)
- Manage employee records

### Input Fields
- `firstname`, `middlename`, `lastname`, `username`, `password`, `type`, `status`, `email` (for type 4)

### Validation Rules
- Username is required
- Username must be unique
- Password is MD5-hashed before storage
- Type 4 (Faculty) requires valid email
- Current password required for self-password changes
- Password confirmation required for deletions (120-second window)

### Processing Logic
1. Validate input fields
2. Check username uniqueness
3. Hash password with MD5
4. INSERT or UPDATE `users` table
5. Log action to `user_actions` table
6. Set flashdata success message

### Database Tables
- `users`, `employee_list`, `position_list`, `user_actions`


---

## 4. Academic Year Management

### Purpose
Manage academic year records (year levels per course).

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=year`
- File: `admin/year/index.php`, `admin/year/manage_year.php`, `admin/year/view_year.php`
- AJAX: `classes/Master.php?f=delete_year`

### Available Buttons and Actions
- Add new year level
- View year level details
- Edit year level
- Delete year level

### Input Fields
- `course` (from `course_list`)
- `year` (from `year_level` table: 1st Year, 2nd Year, 3rd Year, 4th Year)

### Processing Logic
- Query `year_level` joined with `course_list`
- CRUD operations on year_level records

### Database Tables
- `year_level`, `course_list`

### Related Modules
- Subject Management (subjects belong to year levels)
- Student Management (students have year levels)

### Expected Output
Year level records managed in database

---

## 5. New Student

### Purpose
Create new student records with personal information and auto-generated Student ID.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=students/manage_student`
- File: `admin/students/manage_student.php`
- AJAX: `classes/Master.php?f=delete_student`

### Available Buttons and Actions
- Save student details
- Cancel (return to student list)
- Delete student (requires password confirmation)

### Input Fields
- `student_id` (readonly, auto-assigned on save)
- `firstname`, `middlename`, `lastname` (required)
- `course` (select from `course_list`)
- `year` (select from `year_level`)
- `gender`, `dob`, `civil_status`, `nationality`, `religion`, `email`, `fb_name`, `contact`
- `birthplace`, `present_address`, `permanent_address`
- `shs_name`, `shs_address`, `shs_year`, `strand_name`
- `college_name`, `college_address`, `college_year`, `course_name`
- Father, mother, guardian details (name, address, number, relationship, occupation)
- `preferred_contact` (1=father, 2=mother, 3=guardian)
- N/A checkboxes for middle name, father, mother, guardian groups

---

## 6. Enrollment Request

### Purpose
Manage enrollment applications submitted by students, including review, approval, and rejection workflow.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=enrollment`
- File: `admin/enrollment/index.php`, `admin/enrollment/review.php`
- AJAX: `classes/Ajax.php?f=reject_enrollment|return_to_evaluator|set_under_review`

### Available Buttons and Actions
- Review enrollment request (view details)
- Approve enrollment
- Reject enrollment (requires remarks)
- Return to evaluator (requires reason, for transferees)
- Set under review
- Filter by status (pending, history, all)

### Input Fields (Review Page)
- Request details (student, type, course, year, period, units)
- Subject selection (for transferee evaluation)
- Remarks (for rejection/return)
- Status actions (Approve, Reject, Return, Set Under Review)

### Validation Rules
- Request ID must exist
- Role-based access: type 1 can see all regular requests; type 2 can see regular + forwarded transferee requests
- Rejection requires remarks
- Return to evaluator requires reason
- Only Enrollment Coordinator can approve/reject transferee requests in certain statuses

### Processing Logic
1. Load enrollment request with student details and account status
2. Display subject list based on student type and status
3. On approve: update status to 'Approved', create portal account if needed
4. On reject: update status to 'Rejected', store remarks
5. On return to evaluator: update status to 'Returned to Evaluator', store remarks
6. Log actions appropriately

### Database Tables
- `enrollment_requests`, `enrollment_request_subjects`, `student_list`, `users`, `subject_list`

### Related Modules
- Student Portal (enrollment application submission)
- Evaluator (transferee evaluation)
- Student Lists (approved students appear in lists)

---

## 7. Student Lists

### Purpose
View and manage the list of all students in the system.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2), Evaluator (type 3 - redirected to evaluation)

### Access
- URL: `admin/index.php?page=students`
- File: `admin/students/index.php`
- For Evaluator (type 3): `admin/students/preserved_lists/index.php`

### Available Buttons and Actions
- Add New Student (types 1,2)
- Lists toggle (Enrollment Coordinator)
- Update All Students to New Year Level (types 1,2)
- View student details
- Delete student (commented out in UI)

### Input Fields
None (read-only list with filters)

### Processing Logic
- Query `student_list` with all student records
- Display student ID, name, course, year, status badge
- For Evaluator: load preserved lists instead

### Database Tables
- `student_list`

### Related Modules
- New Student (creation)
- Student Profile (details)
- Academic History (records)

### Expected Output
Table of all students with view actions

---

## 8. Student Profile

### Purpose
View detailed student information including personal data, academic history, and subjects.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2), Evaluator (type 3)

### Access
- URL: `admin/index.php?page=students/view_student&id=`
- File: `admin/students/view_student.php`
- Includes: `classes/StudentAcademicProfile.php`

### Available Buttons and Actions
- Add Academic (types 1,2)
- Add Subject (types 1,2)
- Edit evaluation (types 1,3)
- Print student records
- Delete academic/subject history records

### Input Fields
- Student ID (from URL parameter)
- Academic year/semester filters

### Processing Logic
1. Load student record from `student_list`
2. Resolve academic snapshot using `StudentAcademicProfile::students()`
3. Display academic history, subject history, grades
4. Print view opens in new window with `window.print()`


---

## 10. Requirements

### Purpose
Manage student document requirements, types, submissions, and verification.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=requirements`
- File: `admin/requirements/index.php`, `admin/requirements/manage_type.php`, `admin/requirements/manage_submission.php`, `admin/requirements/download.php`
- AJAX: `classes/Master.php?f=delete_requirement_type|delete_student_requirement`

### Available Buttons and Actions
- Add requirement type
- Edit requirement type
- Delete/archive requirement type
- Upload student requirement document
- Review student requirement submission
- Download submitted document
- Archive submission

### Input Fields
- Requirement type: name, description, applicable_student_type, is_required, academic_year_id, semester, deadline, status
- Submission: student_id, requirement_type_id, file_path, original_filename, status, remarks, verified_by

### Validation Rules
- Requirement type name must be unique
- File upload validation (handled by DBConnection::upload_error)
- Status transitions: Not Submitted → Submitted → Under Review → Verified/Rejected/Needs Resubmission

### Processing Logic
1. Manage requirement types (CRUD)
2. Manage student submissions (upload, review, verify, reject)
3. Download files from `uploads/` directory
4. Archive submissions (soft delete via archived flag)

### Database Tables
- `requirement_types`, `student_requirements`, `users` (for verified_by)

### Related Modules
- Student Portal (student views requirements)
- Enrollment (requirements may be part of enrollment)

### Expected Output
Requirement types and submissions managed with status tracking

---

## 11. Student Promotion

### Purpose
Manage student progression from one academic year to the next.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=progression`
- File: `admin/progression/index.php`, `admin/progression/progression_detail.php`

---

## 14. Grade Encoding

### Purpose
Faculty encode grades (Prelim, Midterm, Initial/Final) for assigned subjects and students.

### Authorized Roles
Faculty (type 4)

### Access
- URL: `admin/index.php?page=grade/manage_grade&id=`
- File: `admin/grade/manage_grade.php`
- AJAX: `classes/Master.php` for grade updates

### Available Buttons and Actions
- Edit grade values
- Submit for verification
- View deadline status (countdown)

### Input Fields
- `prelim_grade`, `midterm_grade`, `initial_grade` (numeric, 50-100 or 1-5)
- Student IDs, subject IDs

### Validation Rules
- Grade values must be numeric (50-100 or 1-5 scale)
- Final grade computed as (Prelim + Midterm + Initial) / 3
- Submission only allowed when deadline is Open
- Faculty can only encode for their assigned subjects/students

### Processing Logic
1. Verify faculty assignment to subject via `FacultySubjectStudents::assignment()`
2. Check `grade_submission_deadlines` for open status
3. Load students assigned to faculty subject
4. Display grade input form
5. On submit, save grades to `subjects_history`
6. Set verification status to 'submitted'

### Database Tables
- `subjects_history`, `faculty_subject`, `faculty_student_subject`, `subject_list`, `student_list`, `grade_submission_deadlines`, `grading_restriction`

### Related Modules
- Grade Verification (Registrar verifies submitted grades)
- Student Portal (students view approved grades)
- GWA Computation (AcademicGwa class)

### Expected Output
Grades encoded with 'submitted' verification status, pending Registrar approval

---

## 15. Grade Verification

### Purpose
Registrar verifies and approves grades submitted by faculty.

### Authorized Roles
Registrar (type 1)

---

## 17. Enrollment Reports

### Purpose
Generate enrollment statistics and reports.

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=report/enrollment_report`
- File: `admin/report/enrollment_report.php`, `admin/report/report_data.php`, `admin/report/report_export.php`
- Classes: `classes/EnrollmentStatisticsReport.php`

### Available Buttons and Actions
- Filter by academic year, semester, course
- Export to Excel
- View enrollment statistics

### Input Fields
- Academic year, semester, course filters

### Processing Logic
1. Query enrollment data with filters
2. Compute statistics
3. Export to Excel using PHPExcel/PhpSpreadsheet templates

### Database Tables
- `enrollment_requests`, `student_list`, `subject_list`, `course_list`

### Related Modules
- Enrollment Request (data source)
- Reports (export functionality)

### Expected Output
Enrollment report with statistics and Excel export

---

## 18. Promotional Reports

### Purpose
Generate promotional reports (students promoted to next year level).

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=report/promotional_report`
- File: `admin/report/promotional_report.php`, `admin/report/excel_promotional.php`

### Available Buttons and Actions
- Filter by academic year, course
- Export to Excel

### Input Fields
- Academic year, course filters

### Processing Logic
1. Query student progression data
2. Generate promotional report
3. Export to Excel template

### Database Tables
- `student_progression`, `student_list`, `academic_history`

### Related Modules
- Student Promotion (data source)
- Reports

### Expected Output
Promotional report with Excel export

---

## 19. Student Portal

### Purpose
Student-facing portal for enrollment application, viewing grades, subjects, requirements, and profile.

### Authorized Roles
Student (type 5)

### Access
- URL: `student/index.php?page=*`
- File: `student/index.php` (router), `student/layout.php`, individual page files

### Available Buttons and Actions
- Submit enrollment application
- View enrolled subjects
- View approved grades with GWA
- View announcements
- View requirement checklist
- Change password
- View profile
- Logout

### Input Fields
- Enrollment application: all student personal info + academic info + portal credentials
- Password change: current, new, confirm

### Processing Logic
- `_portal_data.php` loads student data from session
- Student identified by `student_list_id` in session
- Enrollment status computed from `enrollment_requests`
- Grades filtered by `final_approval_status = 'approved'`

### Database Tables
- `student_list`, `users`, `enrollment_requests`, `subjects_history`, `subject_for_report`, `requirement_types`, `student_requirements`, `announcements`

### Related Modules
- Enrollment Request (admin side)
- Grade Verification (grades must be approved)
- Requirements (admin side)

### Expected Output
Student portal with personal data, academic info, grades, subjects, requirements

---

## 20. Student Enrollment Form

### Purpose
Student submits enrollment application through the portal.

### Authorized Roles
Student (type 5) - public registration

### Access
- URL: `student/apply_enrollment.php`
- File: `student/apply_enrollment.php`
- AJAX: `classes/Login.php?f=submit_enrollment_form`

### Available Buttons and Actions
- Submit enrollment application
- Pre-fill from existing student record (if already approved)

### Input Fields
All enrollment fields from `EnrollmentFields::required(true)`:
- firstname, middlename, lastname, course, year, gender, dob, civil_status, nationality, religion, email, fb_name, contact, birthplace
- shs_name, shs_address, shs_year, strand_name, college_name, college_address, college_year, course_name
- father_name, father_address, father_number, mother_name, mother_address, mother_number
- guardian_name, guardian_address, guardian_relationship, guardian_number
- preferred_contact
- student_type, academic_year, semester, username, new_password, confirm_password

### Validation Rules
- All fields from `EnrollmentFields::validate()` apply
- Email must be valid
- DOB must be valid date
- Contact: 11 digits starting with 09, or "N/A"
- Guardian relationship must be valid selection
- Student type: regular or transferee
- Passwords must match

### Processing Logic
1. Validate all enrollment fields
2. Handle N/A groups
3. Create enrollment request in `enrollment_requests`
4. Create portal user account in `users` (type 5)
5. Link user to student via `student_list_id`
6. Redirect to admin login after success

### Database Tables
- `enrollment_requests`, `enrollment_request_subjects`, `users`, `student_list`

### Related Modules
- Enrollment Request (admin review)
- Student Portal (post-approval access)

### Expected Output
Enrollment request submitted with status 'Pending Review' (regular) or 'Pending Evaluation' (transferee); portal account created

### Access
- URL: `admin/index.php?page=grade/for_verification`
- File: `admin/grade/for_verification.php`
- AJAX: `classes/Master.php?f=approve_grade|approve_subject|approve_all_grades`

### Available Buttons and Actions
- Approve individual grade
- Approve all grades for a subject
- Approve all grades globally
- View verification status by period (Prelim, Midterm, Finals)

### Input Fields
- Grade IDs, period (prelim/midterm/final)
- Subject code, faculty ID, academic year, semester

### Validation Rules
- Only grades with verification_status = 'submitted' can be approved
- Only Registrar can approve

### Processing Logic
1. Query `subjects_history` where verification_status = 'submitted'
2. Group by class, subject, period, faculty
3. Display for Registrar review
4. On approve: update verification_status to 'approved'
5. Set final_approval_status and final_approved_by
6. Compute final grade if all periods approved

### Database Tables
- `subjects_history`, `users` (faculty), `student_list`

### Related Modules
- Grade Encoding (faculty submits grades)
- Student Portal (approved grades visible to students)
- GWA Computation (only approved grades counted)

### Expected Output
Grades verified and approved, final grades computed

---

## 16. Grade Deadline

### Purpose
Manage grade submission deadlines per academic year, semester, and grading period.

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=deadline`
- File: `admin/deadline/index.php`, `admin/deadline/manage_deadline.php`
- AJAX: `classes/Master.php?f=save_deadline|delete_deadline`

### Available Buttons and Actions
- Create new deadline
- Edit deadline
- Delete deadline
- Reopen closed deadline

### Input Fields
- `academic_year` (from acad_info, disabled)
- `semester` (from acad_info, disabled)
- `grading_period` (Prelim, Midterm, Final)
- `start_date`, `deadline` (datetime-local)

### Validation Rules
- Unique constraint on (academic_year, semester, grading_period)
- Start date must be before deadline
- Deadline status auto-computed: Upcoming/Open/Closed

### Processing Logic
1. Load or create deadline record
2. Validate dates
3. Save to `grade_submission_deadlines`
4. Auto-update status based on current time vs start/deadline
5. Faculty grade encoding checks this deadline

### Database Tables
- `grade_submission_deadlines`

### Related Modules
- Grade Encoding (faculty checks deadline before encoding)
- Dashboard (displays active deadlines)

### Expected Output
Deadline records with computed status
- Classes: `classes/ProgressionSubjectEnrollment.php`

### Available Buttons and Actions
- View progression status per student
- Update all students to new year level
- View detailed progression for a student

### Input Fields
- Student ID, academic year, from_year_level, to_year_level, eligibility, reasons

### Processing Logic
1. Check student eligibility for promotion (based on grades, prerequisites)
2. Record progression in `student_progression` table
3. Update student year level if promoted
4. Handle failed subjects, prerequisite violations

### Database Tables
- `student_progression`, `student_list`, `subjects_history`, `subject_list`

### Related Modules
- Grade Encoding (grades determine promotion eligibility)
- Academic Year Management (target year)
- Student Lists (updated year levels)

### Expected Output
Student progression records with eligibility status

---

## 12. Faculty Management

### Purpose
Manage faculty members and their subject assignments.

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=faculty`
- File: `admin/faculty/index.php`, `admin/faculty/manage_subject.php`, `admin/faculty/view_faculty.php`, `admin/faculty/manage_students.php`

### Available Buttons and Actions
- View faculty list
- Manage faculty subjects
- View faculty details
- Manage students assigned to faculty subjects

### Input Fields
- Faculty details (from `users` or `employee_list`)
- Subject assignments (from `faculty_subject` table)

### Processing Logic
1. Query faculty users (type 4)
2. Manage `faculty_subject` assignments
3. Manage `faculty_student_subject` linkages

### Database Tables
- `users` (type 4), `employee_list`, `faculty_subject`, `faculty_student_subject`, `subject_list`

### Related Modules
- Grade Encoding (faculty encodes grades for assigned subjects)
- Subject Management (subjects assigned to faculty)

### Expected Output
Faculty records with subject assignments

---

## 13. Subject Management

### Purpose
Manage curriculum subjects with course, year level, semester, units, and prerequisites.

### Authorized Roles
Registrar (type 1)

### Access
- URL: `admin/index.php?page=subjects`
- File: `admin/subjects/index.php`, `admin/subjects/manage_subjects.php`, `admin/subjects/view_subjects.php`, `admin/subjects/subjectpercourse.php`
- AJAX: `classes/Master.php?f=delete_subject`

### Available Buttons and Actions
- Add subject
- View subject details
- Edit subject
- Delete subject (archived if has academic records)

### Input Fields
- `code`, `title`, `unit`, `prerequisite`, `course_id`, `year_level`, `semester`, `status`

### Validation Rules
- Subjects with academic records are archived instead of deleted
- Status: 1=Active, 0=Inactive

### Processing Logic
- CRUD on `subject_list` table
- Validate subject belongs to valid course
- Check for existing academic records before deletion

### Database Tables
- `subject_list`, `course_list`

### Related Modules
- Faculty Management (subjects assigned to faculty)
- Grade Encoding (grades recorded per subject)
- Student Lists (subjects per student)

### Expected Output
Subject records managed in curriculum
### Database Tables
- `student_list`, `academic_history`, `subjects_history`, `subject_for_report`, `subject_list`

### Related Modules
- Academic History (records)
- Grade Encoding (subjects_history)
- Subject Management (subject_list)

### Expected Output
Detailed student profile with academic history and subjects

---

## 9. Enrollment Data

### Purpose
Manage student academic data per period (academic history).

### Authorized Roles
Registrar (type 1), Enrollment Coordinator (type 2)

### Access
- URL: `admin/index.php?page=students/manage_academic`
- File: `admin/students/manage_academic.php`
- AJAX: `classes/Master.php?f=save_academic|delete_academic`

### Available Buttons and Actions
- Add academic record
- Edit academic record
- Delete academic record

### Input Fields
- `student_id`, `course`, `semester`, `year`, `school_year`, `status`, `end_status`, `dor`

### Validation Rules
- Existing academic snapshots retain their student, period, program and year level (protected fields)
- Cannot modify: student_id, school_year, semester, course, year for historical records
- For historical records: also protected: status, end_status

### Processing Logic
1. Load or create academic_history record
2. Validate protected fields are not changed for existing records
3. INSERT or UPDATE `academic_history`
4. Log action to `user_actions`

### Database Tables
- `academic_history`, `student_list`

### Related Modules
- Student Profile (displays academic history)
- Enrollment Request (post-approval records)
- Student Promotion (progression tracking)

### Expected Output
Academic history record saved or updated
- Academic History (post-approval academic records)

### Expected Output
Enrollment request status updated; student may be enrolled and portal account created

### Validation Rules
- firstname, lastname required
- course, year required for new students
- Email must be valid format
- Contact number: exactly 11 digits starting with 09, or "N/A"
- Guardian contact: same rules or "N/A" when guardian_na checked
- Gender: Male/Female
- Civil Status: Single/Married/Widowed/Common-in-law
- Preferred Contact: 1/2/3

### Processing Logic
1. If editing, load existing student data
2. On save, validate all required fields
3. Handle N/A groups (set fields to 'N/A')
4. Generate Student ID using `StudentId::acquire()` (MySQL GET_LOCK) and `StudentId::next()`
5. INSERT or UPDATE `student_list` table
6. Set flashdata success message

### Database Tables
- `student_list`

### Related Modules
- Enrollment Request (student must exist before enrollment)
- Academic History (student academic records)
- Requirements (student requirements)

### Expected Output
Student record created with permanent Student ID (format: `YYYY-XXXXX`)
### Related Modules
- All modules (authentication dependency)
- Activity Logs

### Expected Output
User account created/updated/deactivated with success/error message
- School year and semester are required
- Personnel IDs must reference valid users

### Processing Logic
1. Save `acad_info` record (school_year, semester)
2. Save `academic_year_personnel` record with unique constraint on (academic_year, semester)
3. Personnel changes for current academic year should NOT modify historical assignments (see Issue #1)

### Database Tables
- `acad_info`, `academic_year_personnel`, `users`

### Related Modules
- All modules that depend on current academic year/semester
- Grade deadline management
- Enrollment request processing

### Expected Output
Updated academic year/semester and personnel assignments stored in database