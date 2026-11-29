# 08. Student Portal

## Overview

The Student Portal is a separate frontend application for students (role type 5). It provides access to enrollment applications, grades, subjects, requirements, announcements, and profile management.

## Portal Architecture

### Entry Point
- **URL**: `student/index.php`
- **Router**: `student/index.php` loads `$_GET['page']` and routes to the appropriate page file
- **Layout**: `student/layout.php` provides shared sidebar and topbar
- **Shared data**: `student/_portal_data.php` loads common variables for all pages

### Page Routes
| Page | File | Description |
|------|------|-------------|
| dashboard | `student/dashboard.php` | Welcome, academic info, enrollment status, subjects, grades |
| profile | `student/profile.php` | Personal and family information |
| subjects | `student/subjects.php` | Enrolled subjects with instructors |
| grades | `student/grades.php` | Approved grades with GWA |
| announcements | `student/announcements.php` | System announcements |
| requirements | `student/requirements.php` | Document requirement checklist |
| settings | `student/settings.php` | Password change |
| enrollment | `student/enrollment.php` | Enrollment applications list |

## Student Authentication

### Login
- **URL**: `admin/login.php` (student tab)
- **AJAX endpoint**: `classes/Login.php?f=student_login`
- **Credentials**: Username + MD5-hashed password against `users` table (type = 5)
- **Redirect on success**: `student/index.php`

### Session Data
After student login, `$_SESSION['userdata']` contains:
- `id` — user ID from `users` table
- `student_list_id` — links to `student_list.id` (critical for data isolation)
- `firstname`, `lastname`, `username`, `type` (= 5), `login_type` (= 5)
- Other standard user fields

### Student Identification
The portal identifies the correct student account via `$_SESSION['userdata']['student_list_id']`. This is set during login and used in all queries to filter data to the current student only.

## Academic Year and Semester Information

### Source
The current academic year and semester come from the `acad_info` table:
```php
$acad = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
$current_ay = $acad['school_year'];
$current_sem = $acad['semester'];
```

### How Portal Retrieves AY/Semester
**File**: `student/_portal_data.php`
1. Loads `acad_info` for current school_year and semester
2. Stores in `$current_ay` and `$current_sem` variables
3. These are used throughout the portal for filtering enrollment requests, grades, subjects, etc.

### Enrollment Status Detection
The portal computes enrollment status by:
1. Checking if `enrollment_requests` table exists
2. Checking for `academic_year`, `school_year`, `semester` columns
3. Querying `enrollment_requests` for the student's requests matching current AY/semester
4. Falling back to latest enrollment request if no match for current period
5. Status is displayed using `EnrollmentWorkflow::studentLabel()` and `EnrollmentWorkflow::statusColor()`

## Student Dashboard

### File: `student/dashboard.php`
Displays:
- Welcome message with student name
- Student ID, Course, Year Level
- Academic Year, Semester
- Overall enrollment status badge
- Includes `subjects.php` and `grades.php` inline

### Data Sources
- `$student` from `_portal_data.php` (student_list record)
- `$current_ay`, `$current_sem` from `acad_info`
- `$enrollment_status` computed from `enrollment_requests`

### Portal Access Validation
**File**: `student/_portal_data.php`
```php
if (!$user_id || (int)$login_type !== 5) {

---

## Student Profile

### File: `student/profile.php`
Displays read-only personal information:

**Personal Information**:
- Student ID
- Full Name
- Date of Birth

---

## Student Settings

### File: `student/settings.php`
Password change functionality.

### Password Change Rules
- Current password required
- New password minimum 6 characters
- New password and confirmation must match
- Current password verified against MD5 hash or `temporary_password`
- On success: updates password, clears temporary_password, sets must_change_password = 0

### Temporary Password
- Students may be required to change password on first login (`must_change_password = 1`)
- Warning banner displayed if temporary password is in use
- Sex (Gender)
- Civil Status
- Nationality
- Religion
- Birthplace

**Contact Information**:
- Email
- Mobile Number
- Facebook Name

**Addresses**:
- Present Address
- Permanent Address

---

## Student Logout

### Endpoint
- `classes/Login.php?f=student_logout`
- Logs auth event, clears `last_activity`, destroys session
- Redirects to `admin/login.php`

**Family/Guardian Information**:
- Father's Name, Address, Contact
- Mother's Name, Address, Contact
- Guardian's Name, Address, Relationship

### Data Source
- `student_list` table (filtered by `student_list_id` from session)


---

## Student Enrollment Application (Public Registration)

### File: `student/apply_enrollment.php`
Public enrollment application form for new students.

### Form Fields (from `EnrollmentFields::required(true)`)
- firstname, middlename, lastname
- course, year
- gender, dob, civil_status, nationality, religion
- email, fb_name, contact, birthplace
- shs_name, shs_address, shs_year, strand_name
- college_name, college_address, college_year, course_name
- father_name, father_address, father_number
- mother_name, mother_address, mother_number
- guardian_name, guardian_address, guardian_relationship, guardian_number
- preferred_contact
- student_type (regular/transferee)
- academic_year, semester
- username, new_password, confirm_password

### Pre-fill Logic
If the student is already logged in and has an approved enrollment request, the form pre-fills from the existing `student_list` record.

### Submission
- AJAX POST to `classes/Login.php?f=submit_enrollment_form`
- Validates all fields via `EnrollmentFields::validate($input, $portal = true)`
- Creates enrollment request in `enrollment_requests`
- Creates portal user account in `users` (type 5)
- Redirects to admin login on success

### Validation Rules
- All descriptive fields required
- Email must be valid format
- DOB must be valid date (YYYY-MM-DD)
- Contact: exactly 11 digits starting with 09, or "N/A"
- Guardian relationship: valid selection or "Other" with specification
- Student type: regular or transferee
- Passwords must match
---

## Student Subjects

### File: `student/subjects.php`
Displays enrolled subjects with instructor information.

### Query
```sql

---

## Student Grades

### File: `student/grades.php`
Displays approved final grades with GWA computation.

### Query
```sql
SELECT sh.*, s.code, s.title, s.unit, CONCAT(rv.firstname,' ',rv.lastname) as verified_by_name
FROM subjects_history sh
LEFT JOIN subject_list s ON sh.subject_code = s.id
LEFT JOIN users rv ON sh.final_approved_by = rv.id
WHERE sh.student_id = '{$student_list_id}' 
  AND sh.final_approval_status = 'approved'
ORDER BY sh.academic_year DESC, sh.semester DESC, s.code ASC
```

### GWA Computation
Uses `AcademicGwa` class:
- Only includes grades where `final_approval_status = 'approved'`
- Unit-weighted: `(grade * units) / total_units`
- Only grades with `final_grade_1 > 0` are included
- Passing mark: 75 (displayed as "Passed"/"Failed" badge)

### Data Displayed
- Grouped by Academic Year | Semester
- Code, Subject Name, Units
- Prelim, Midterm, Initial (shown as '—' if not available)
- Final Grade
- Pass/Fail status
- Overall GWA
SELECT sfr.*, s.code, s.title, s.unit, s.prerequisite,
       fsub.faculty_id, CONCAT(u.firstname,' ',u.lastname) as instructor_name
FROM subject_for_report sfr
LEFT JOIN subject_list s ON sfr.subject_code = s.id
LEFT JOIN faculty_student_subject fsub ON fsub.student_id=sfr.student_id 
    AND fsub.subject_id=sfr.subject_code 
    AND fsub.academic_year=sfr.academic_year 
    AND fsub.semester=sfr.semester
LEFT JOIN users u ON fsub.faculty_id = u.id
WHERE sfr.student_id = '{$student_list_id}'
ORDER BY sfr.academic_year DESC, sfr.semester DESC, s.code ASC

---

## Student Enrollment

### File: `student/enrollment.php`
Displays the student's enrollment applications with status tracking.

### Query
```sql
SELECT er.*, u.username as portal_username, 
       CONCAT(rv.firstname,' ',rv.lastname) as reviewer_name
FROM enrollment_requests er
LEFT JOIN users u ON u.student_list_id = er.student_id AND u.type = 5
LEFT JOIN users rv ON er.reviewed_by = rv.id
WHERE er.student_id = '{$student_list_id}'
ORDER BY er.date_created DESC
```

### Data Displayed
- Date, Academic Year, Semester, Student Type, Total Units
- Status (with color badge from EnrollmentWorkflow)
- Reviewed By
- Action (View Evaluation Print if status is Evaluated/Forwarded/Pending Approval/Approved)
- Remarks (if any)
```

### Data Displayed
- Subject Code, Subject Name, Units, Semester, Academic Year, Instructor Name
    redirect to admin/login.php
    exit;
}
$student_list_id = (int)$_settings->userdata('student_list_id');
if ($student_list_id <= 0) {
    redirect to admin/login.php
    exit;
}
```

---

## Student Requirements

### File: `student/requirements.php`
Displays the student's document requirement checklist.

### Query Logic
1. Determines applicable student types: 'All Students', 'Regular Students' or 'Transferees', plus 'New Students' or 'Returning Students' based on history
2. Queries `requirement_types` joined with `student_requirements`
3. Filters by `delete_flag=0`, `status=1`, applicable student type, academic year, semester

### Data Displayed
- Requirement Name, Required/Optional badge
- Status (color-coded badge)
- File download link (if submitted)
- Date Submitted
- Verified By
- Remarks

---

## Student Announcements

### File: `student/announcements.php`
Displays announcements targeted to students.

### Query
```sql
SELECT a.*, CONCAT(u.firstname,' ',u.lastname) as posted_by_name, u.type as posted_by_type
FROM announcements a
LEFT JOIN users u ON a.posted_by = u.id
WHERE a.status = 1
  AND a.archived = 0
  AND a.audience IN ('All Users', 'Students')
  AND (a.publish_date IS NULL OR a.publish_date <= '{$today}')
  AND (a.expiration_date IS NULL OR a.expiration_date >= '{$today}')
ORDER BY a.date_created DESC
```

### Data Displayed
- Announcement title with category badge
- Date created
- Posted by name and type badge
- Announcement content