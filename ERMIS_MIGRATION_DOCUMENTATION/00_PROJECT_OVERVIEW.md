# 00. Project Overview

## System Identity

- **Name**: Enhanced Registrar Management Information System (ERMIS)
- **Institution**: Saint John Bosco College of Northern Luzon (SJBCNL)
- **Short Name**: RMIS
- **Full Name**: Registrar's Management Information System
- **Platform**: PHP 7.4+, MariaDB 10.4+, Apache (XAMPP)
- **Database**: `sis_db`
- **Frontend Framework**: AdminLTE 3 (Bootstrap 4 based), jQuery, Font Awesome 5
- **Data Tables**: jQuery DataTables with Bootstrap 4 styling
- **Notifications**: SweetAlert2, Toastr
- **File Uploads**: Local `uploads/` directory with PHP GD for image resizing

## System Purpose

ERMIS is a registrar management system that handles the complete student lifecycle from enrollment application through grade recording and academic promotion. It serves multiple user roles with distinct workflows:

1. **Registrar** (type 1) — Full system access including user management, academic year configuration, grade verification/approval, deadlines, reports
2. **Enrollment Coordinator** (type 2) — Enrollment request review and approval for regular and transferee students, requirements management
3. **Evaluator / Academic Evaluator** (type 3) — Transferee evaluation, academic record review
4. **Faculty** (type 4) — Grade encoding for assigned subjects, viewing assigned students
5. **Student** (type 5) — Student portal: enrollment application, viewing grades, subjects, requirements, profile

## Core Business Domains

### 1. Student Management
- Student record creation with auto-generated permanent Student ID (format: `YYYY-XXXXX`)
- Student types: regular, transferee
- Academic history tracking across academic years and semesters
- Student status synchronization between student_list and academic_history

### 2. Enrollment Workflow
- Student portal enrollment application submission
- Staff review and approval chain: Evaluator (transferees only) → Enrollment Coordinator/Registrar
- Enrollment request statuses: Draft → Submitted → Under Review → Pending Evaluation → Evaluation in Progress → Evaluated → Forwarded to Enrollment Coordinator → Pending Approval → Approved/Rejected
- Subject selection tied to curriculum (course, year level, semester)

### 3. Academic Records
- Academic history per student per academic year/semester
- Subject assignment (faculty → student → subject → academic year/semester)
- Grade encoding: Prelim, Midterm, Final (Initial) grades
- Grade verification workflow: submitted → verified → approved
- Grade computation: average of Prelim + Midterm + Initial / 3
- GWA computation: unit-weighted average of approved final grades

### 4. Grade Management
- Grade submission deadlines per academic year, semester, and grading period (Prelim/Midterm/Final)
- Faculty can only encode grades when submission period is open
- Registrar verifies and approves grades
- Only approved final grades are visible to students in the portal

### 5. Requirements Management
- Requirement types defined per student type (regular vs transferee)
- Document submission with file upload and verification
- Requirement statuses: Not Submitted, Submitted, Under Review, Verified, Rejected, Needs Resubmission, Not Applicable

### 6. User Management
- Staff user accounts (types 1-4) managed through the `users` table
- Employee records (type 4 faculty) in the `employee_list` table
- Position designations per academic year via `academic_year_personnel` table
- Password confirmation required for deletions

### 7. Academic Year Management
- `acad_info` table holds the current active academic year and semester
- `academic_year_personnel` table assigns staff to specific academic years/semesters
- Personnel changes for a current academic year should NOT modify historical assignments

### 8. Reports and Printing
- Enrollment reports, promotional reports, student profile reports
- Excel export (PHPExcel/PhpSpreadsheet templates)
- HTML print views for student records

## User Role Summary

| Role | Type ID | Primary Responsibility |
|------|---------|----------------------|
| Registrar | 1 | Full administrative access, grade approval, user management, academic year config |
| Enrollment Coordinator | 2 | Enrollment review/approval, requirements management |
| Evaluator | 3 | Transferee evaluation, academic record assessment |
| Faculty | 4 | Grade encoding for assigned subjects |
| Student | 5 | Portal: enrollment application, view grades/subjects/requirements |

## Authentication

- **Staff login**: Username + MD5-hashed password against `users` table
- **Student login**: Username + MD5-hashed password against `users` table (type 5)
- **Employee login**: Email + MD5-hashed password against `employee_list` table (legacy)
- Session data stored in `$_SESSION['userdata']` with fields: id, firstname, lastname, username, type, login_type, avatar, etc.
- Password confirmation required for delete operations (120-second confirmation window, 5-attempt rate limit)

## Key Database Tables

| Table | Purpose |
|-------|---------|
| `users` | Staff and student user accounts (authentication) |
| `employee_list` | Employee records (faculty portal legacy) |
| `student_list` | Master student records with personal information |
| `academic_history` | Per-period academic records (year, semester, school_year, status) |
| `subjects_history` | Grade records per student per subject per period |
| `subject_for_report` | Subject enrollment snapshots per student per period |
| `enrollment_requests` | Enrollment applications and workflow state |
| `enrollment_request_subjects` | Subject selections per enrollment request |
| `subject_list` | Curriculum subjects with course, year level, semester, units |
| `course_list` | Academic courses/programs |
| `acad_info` | Current active academic year and semester |
| `academic_year_personnel` | Staff assignments per academic year/semester |
| `grade_submission_deadlines` | Grade encoding windows per period |
| `requirement_types` | Document requirement definitions |
| `student_requirements` | Student document submissions |
| `user_notifications` | System notifications to users |
| `user_actions` | Audit trail of user actions |
| `faculty_subject` | Faculty-subject assignments |
| `faculty_student_subject` | Faculty-student-subject linkage for grade encoding |
| `position_list` | Position/designation definitions |
| `year_level` | Year level definitions (1st-4th Year) |
| `system_info` | System configuration settings |
| `announcements` | System announcements |
| `student_progression` | Student promotion tracking |
| `transfer_history` | Transferee previous school information |

## Security Model

- Passwords stored as MD5 hashes (legacy, weak by modern standards)
- Role-based access control via `login_type` / `type` field in session
- Page-level access control in `admin/index.php` front controller
- AJAX endpoint access control in PHP classes (Master.php, Users.php, Ajax.php, Login.php)
- Password confirmation required for destructive operations
- SQL injection prevention via `mysqli_real_escape_string` and prepared statements (mixed usage)
- Session-based presence tracking (heartbeat updates `last_activity`)

## Known Architectural Limitations

- MD5 password hashing (should be migrated to bcrypt/argon2)
- Mixed use of prepared statements and string-escaping for SQL
- Direct file system storage for uploads (no cloud storage)
- PHP sessions (no JWT or token-based auth)
- No API layer; all interactions are server-rendered HTML with AJAX
- Excel reports use PHPExcel/PhpSpreadsheet with pre-formatted templates