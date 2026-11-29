# 02. User Roles and Permissions

## Role Definitions

The system defines **5 user roles** identified by the `type` column in the `users` table and stored in session as `login_type`:

| Role | Type ID | Session Key | Description |
|------|---------|-------------|-------------|
| Registrar | 1 | `login_type = 1` | Full administrative access |
| Enrollment Coordinator | 2 | `login_type = 2` | Enrollment review and approval |
| Evaluator / Academic Evaluator | 3 | `login_type = 3` | Transferee evaluation and academic records |
| Faculty | 4 | `login_type = 4` | Grade encoding for assigned subjects |
| Student | 5 | `login_type = 5` | Student portal access |

## Authentication and Authorization Implementation

### Authentication Flow

1. **Staff login** (`classes/Login.php`, `login()` method):
   - POST username and password to `classes/Login.php?f=login`
   - Query: `SELECT * FROM users WHERE username = ? AND password = ?` (password MD5-hashed)
   - Check `status` field: must be `1` (verified/active), otherwise returns `notverified`
   - On success, stores user data in `$_SESSION['userdata']` and sets `login_type` from `users.type`
   - Redirects to `admin/index.php`

2. **Student login** (`classes/Login.php`, `student_login()` method):
   - POST username and password
   - Query against `users` table with `type = 5`
   - Sets `login_type = 5` and `student_list_id` in session
   - Redirects to `student/index.php`

3. **Employee login** (`classes/Login.php`, `employee_login()` method):
   - POST email and password against `employee_list` table
   - Sets `login_type = 2` (staff)
   - Legacy portal for faculty/employees

### Authorization Checks

- **`inc/sess_auth.php`**: Checks `$_SESSION['userdata']['login_type'] != 2` and redirects to login (used by legacy employee portal)
- **`admin/index.php`**: Front controller with role-based page restrictions:
  - Type 4 (Faculty): Restricted to `grade/manage_grade` and `grade/update_grade` only
  - Type 2 (Enrollment Coordinator): Blocked from `faculty/` and `subjects/` pages
  - Type 3 (Evaluator): Blocked from `section`, `classroom`, `faculty`; redirected from `students/view_student` to `evaluate/eval_student_new`

---

## Role 1: Registrar

### Dashboard
- **URL**: `admin/index.php` (page=home) or `admin/home.php`
- **File**: `admin/home.php`
- **Content**: Dashboard stats cards (new/in-progress/closed projects, total reports, total time), recent activities, active users, academic info banner, grading period status, grade deadlines

### Accessible Modules

| Module | URL Path | File |
|--------|----------|------|
| Dashboard | `?page=home` | `admin/home.php` |
| Academic Information | `?page=info/manage_acad_info` | `admin/info/manage_acad_info.php` |
| User Management | `?page=user` | `admin/user/index.php` |
| Academic Year Management | `?page=year` | `admin/year/index.php` |
| New Student | `?page=students/manage_student` | `admin/students/manage_student.php` |
| Enrollment Request | `?page=enrollment` | `admin/enrollment/index.php` |
| Student Lists | `?page=students` | `admin/students/index.php` |
| Student Profile | `?page=students/view_student&id=` | `admin/students/view_student.php` |
| Enrollment Data | `?page=students/manage_academic` | `admin/students/manage_academic.php` |
| Requirements | `?page=requirements` | `admin/requirements/index.php` |
| Student Promotion | `?page=progression` | `admin/progression/index.php` |
| Faculty Management | `?page=faculty` | `admin/faculty/index.php` |
| Subject Management | `?page=subjects` | `admin/subjects/index.php` |
| Grade Verification | `?page=grade/for_verification` | `admin/grade/for_verification.php` |
| Grade Deadline | `?page=deadline` | `admin/deadline/index.php` |
| Enrollment Reports | `?page=report/enrollment_report` | `admin/report/enrollment_report.php` |
| Promotional Reports | `?page=report/promotional_report` | `admin/report/promotional_report.php` |
| Activity Logs | `?page=activity_logs` | `admin/activity_logs/index.php` |
| Announcements | `?page=announcements` | `admin/announcements/index.php` |
| Courses | `?page=courses` | `admin/courses/index.php` |
| Departments | `?page=departments` | `admin/departments/index.php` |
| Notifications | `?page=notifications` | `admin/notifications/index.php` |

### Navigation Menu
Registrar sees the full sidebar navigation (defined in `inc/navigation.php`). Module access is controlled via `admin/index.php` front controller.

### Available Actions
- Create, read, update, delete students
- Manage enrollment requests (approve/reject/return to evaluator)
- Verify and approve grades
- Set grade submission deadlines
- Manage academic years and semesters
- Manage user accounts and positions
- Generate reports (enrollment, promotional, student profile)
- Manage requirements (types, submissions, verification)
- Manage faculty-subject assignments
- Configure system settings

### Restricted Actions
- None — Registrar has full system access

### Data Access Permissions
- All student records
- All user accounts
- All academic records
- All grade records
- All reports
- **`Master.php`** `confirm_delete_password()`: Only types 1,2,3,4 can delete records
- **`Ajax.php`**: Role checks on each endpoint (e.g., evaluator actions require `role === 3`)


---

## Role 2: Enrollment Coordinator

### Dashboard
- **URL**: `admin/index.php` (page=home)
- **File**: `admin/home.php`
- **Content**: Same dashboard as Registrar

### Accessible Modules

| Module | URL Path | File |
|--------|----------|------|
| Dashboard | `?page=home` | `admin/home.php` |
| Enrollment Request | `?page=enrollment` | `admin/enrollment/index.php` |
| Enrollment Review | `?page=enrollment/review&id=` | `admin/enrollment/review.php` |
| Student Lists | `?page=students` | `admin/students/index.php` |
| Requirements | `?page=requirements` | `admin/requirements/index.php` |
| Reports | `?page=report/*` | `admin/report/*` |

### Navigation Menu
Same sidebar as Registrar, but `admin/index.php` blocks access to `faculty/` and `subjects/` pages for type 2.

### Available Actions
- Review enrollment requests (Pending Review, Submitted, Under Review)
- Approve or reject enrollment requests
- Return transferee requests to evaluator
- Set enrollment requests "Under Review"
- Manage requirement types and submissions
- View enrollment reports and statistics
- View student lists

### Restricted Actions
- Cannot access `faculty/` module (blocked in `admin/index.php` lines 26-35)
- Cannot access `subjects/` module (blocked in `admin/index.php` lines 26-35)
- Cannot manage user accounts
- Cannot manage academic years
- Cannot verify/approve grades (only Registrar can)
- Cannot set grade deadlines

### Data Access Permissions
- Enrollment requests (regular: Pending Review/Submitted/Under Review; transferee: all statuses forwarded to EC)
- Student lists (all students)
- Requirement submissions

---

## Role 3: Evaluator / Academic Evaluator

### Dashboard
- **URL**: `admin/index.php` (page=home)
- **File**: `admin/home.php`

### Accessible Modules

| Module | URL Path | File |
|--------|----------|------|
| Dashboard | `?page=home` | `admin/home.php` |
| Evaluator Index | `?page=evaluate` | `admin/evaluate/index.php` |
| Evaluation Student (New) | `?page=evaluate/eval_student_new` | `admin/evaluate/eval_student_new.php` |
| Evaluation Student (Legacy) | `?page=evaluate/eval_student` (redirected) | `admin/evaluate/eval_student.php` |
| Evaluation History | `?page=evaluate/eval_history` | `admin/evaluate/eval_history.php` |
| Manage Evaluation | `?page=evaluate/manage_eval` | `admin/evaluate/manage_eval.php` |
| Manage Record | `?page=evaluate/manage_record` | `admin/evaluate/manage_record.php` |
| Transferee Grades | `?page=evaluate/transferee_grades` | `admin/evaluate/transferee_grades.php` |
| View Credited | `?page=evaluate/view_credited` | `admin/evaluate/view_credited.php` |
| Student Credentials | `?page=evaluate/student_credentials` | `admin/evaluate/student_credentials.php` |
| Export | `?page=evaluate/export` | `admin/evaluate/export.php` |

### Navigation Menu
Same sidebar, but `admin/index.php` blocks access to `section`, `classroom`, `faculty` for type 3. Also redirects `students/view_student` to `evaluate/eval_student_new`.

### Available Actions
- Evaluate transferee enrollment requests (Pending Evaluation, Evaluation in Progress, Returned to Evaluator)
- Start/save/complete evaluation of subjects
- View evaluation history
- Manage evaluation records
- View transferee grades
- View credited subjects
- Export evaluation data

### Restricted Actions
- Cannot access `section`, `classroom`, `faculty` modules (blocked in `admin/index.php` lines 36-55)
- Cannot approve enrollment requests (only Registrar and Enrollment Coordinator can)
- Cannot access student view_student page directly (redirected to eval_student_new)

### Data Access Permissions
- Transferee enrollment requests
- Evaluation records
- Student academic history (for evaluation purposes)

---

## Role 4: Faculty

### Dashboard
- **URL**: `admin/index.php` (page=grade)
- **File**: `admin/grade/index.php`

### Accessible Modules

| Module | URL Path | File |
|--------|----------|------|
| Grade Dashboard | `?page=grade` | `admin/grade/index.php` |
| Manage Grade | `?page=grade/manage_grade&id=` | `admin/grade/manage_grade.php` |
| Update Grade | `?page=grade/update_grade` | `admin/grade/update_grade.php` |
| Student Selection | `?page=grade/student_selection` | `admin/grade/student_selection.php` |
| Year Selection | `?page=grade/year_selection` | `admin/grade/year_selection.php` |

### Navigation Menu
`admin/index.php` restricts type 4 to only `grade/manage_grade` and `grade/update_grade` pages (lines 18-20).

### Available Actions
- View subjects assigned to them (via `faculty_subject` table)
- Encode grades: Prelim, Midterm, Initial (Final) for assigned students
- Submit grades for verification
- View deadline status (countdown timer, open/closed status)
- Poll deadline status every 5 seconds via AJAX

### Restricted Actions
- Cannot access any page other than `grade/manage_grade` and `grade/update_grade`
- Cannot encode grades when submission deadline is closed
- Cannot verify or approve grades (Registrar only)

### Data Access Permissions
- Only students assigned to their subjects via `faculty_student_subject` table
- Only subjects assigned to them via `faculty_subject` table
- Only current academic year/semester from `acad_info`

---

## Role 5: Student

### Dashboard
- **URL**: `student/index.php` (page=dashboard)
- **File**: `student/dashboard.php`

### Accessible Modules

| Module | URL Path | File |

---

## Role-Based Access Control Implementation Details

### Front Controller (`admin/index.php`)

Lines 7-55 of `admin/index.php` implement role-based URL restrictions:

1. **Retired Class pages**: Blocked for all roles (403 response)
2. **Faculty (type 4)**: Only `grade/manage_grade` and `grade/update_grade` allowed
3. **Enrollment Coordinator (type 2)**: Blocked from `faculty/` and `subjects/`
4. **Evaluator (type 3)**: Blocked from `section`, `classroom`, `faculty`; `students/view_student` redirected to `evaluate/eval_student_new`

### AJAX Endpoint Authorization

| Endpoint | Required Role | File | Check |
|----------|--------------|------|-------|
| `reject_enrollment` | Registrar/EC | `Ajax.php` | Role-based (inherited from Master) |
| `return_to_evaluator` | Enrollment Coordinator | `Ajax.php` | Role 2 only |
| `set_under_review` | Registrar/EC | `Ajax.php` | Role-based |
| Evaluator actions | Evaluator (type 3) | `Ajax.php` | `role === 3` check |
| `approve_grade` | Registrar | `Master.php` | Role-based |
| `confirm_delete_password` | Types 1-4 | `Master.php` | `in_array($userType, [1,2,3,4])` |
| `save_enrollment_evaluation` | Evaluator (type 3) | `Ajax.php` | `role !== 3` returns "Access denied" |

### Role Mapping for Logging (`classes/Login.php`, line 31)

```php
$map = array(1 => 'Registrar', 2 => 'Enrollment Coordinator', 3 => 'Evaluator', 4 => 'Faculty', 5 => 'Student');
```

### Position Designations (`academic_year_personnel` table)

The system tracks per-academic-year personnel assignments:
- `enrollment_coordinator_id` / `enrollment_coordinator_designation`
- `records_staff_id` / `records_staff_designation`
- `scholarship_coordinator_id` / `scholarship_coordinator_designation`

Note: The position_list table includes 'Enrollment Coordinator' (not 'Enrollment and Scholarship Coordinator' — see issue #2 in 10_EXISTING_ISSUES.md).
|--------|----------|------|
| Dashboard | `?page=dashboard` | `student/dashboard.php` |
| Profile | `?page=profile` | `student/profile.php` |
| Subjects | `?page=subjects` | `student/subjects.php` |
| Grades | `?page=grades` | `student/grades.php` |
| Announcements | `?page=announcements` | `student/announcements.php` |
| Requirements | `?page=requirements` | `student/requirements.php` |
| Settings | `?page=settings` | `student/settings.php` |
| Enrollment | `?page=enrollment` | `student/enrollment.php` |
| Enrollment Form | `?page=enrollment_form` | (enrollment application) |
| Apply Enrollment | `apply_envelolment.php` | `student/apply_enrollment.php` |

### Navigation Menu
Defined in `student/layout.php`:
- My Dashboard
- My Profile
- My Subjects
- My Grades
- Announcements
- My Requirements
- Settings
- Logout

### Available Actions
- View and submit enrollment application
- View enrolled subjects
- View approved final grades (with GWA)
- View announcements
- View requirement checklist with submission status
- Change password
- View personal profile information
- Logout

### Restricted Actions
- Cannot access admin modules
- Cannot view unapproved grades
- Cannot modify grades
- Cannot access other students' data

### Data Access Permissions
- Own student record only (identified by `student_list_id` in session)
- Own enrollment requests
- Own grades (approved only)
- Own requirements
- Announcements with audience "All Users" or "Students"
- Reports
### Session Data

After login, `$_SESSION['userdata']` contains:
- `id`, `firstname`, `lastname`, `middlename`, `username`, `type`, `status`, `avatar`, `email`, `last_login`, `date_added`, `date_updated`
- `login_type` (set separately from `users.type`)
- `student_list_id` (for student users, links to `student_list.id`)