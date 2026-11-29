# 01. Project Structure

## Root Directory Layout

**Path**: `c:\xampp\htdocs\rmis\`

### Main Application Folders

| Folder | Purpose |
|--------|---------|
| `admin/` | Staff-facing registrar application (main module container) |
| `admin/activity_logs/` | Activity log viewing |
| `admin/announcements/` | Announcement management |
| `admin/classroom/` | Classroom management (retired/blocked) |
| `admin/courses/` | Course/program management |
| `admin/deadline/` | Grade submission deadline management |
| `admin/departments/` | Department management |
| `admin/enrollment/` | Enrollment request review and statistics |
| `admin/evaluate/` | Evaluator module (transferee evaluation, academic records) |
| `admin/evaluation_history/` | Evaluation history |
| `admin/faculty/` | Faculty management (subject assignments, student rosters) |
| `admin/grade/` | Grade encoding and verification (Faculty role) |
| `admin/inc/` | Admin shared includes |
| `admin/info/` | Academic information and personnel management |
| `admin/notifications/` | User notifications |
| `admin/prices/` | Pricing management |
| `admin/progression/` | Student promotion/progression |
| `admin/report/` | Reports: enrollment, promotional, student profile, Excel export |
| `admin/requirements/` | Student document requirements management |
| `admin/section/` | Section management |
| `admin/students/` | Student list management, academic history, status |
| `admin/subjects/` | Subject/curriculum management |
| `admin/system_info/` | System information/settings |
| `admin/tvet_courses/` | TVET course management |
| `admin/user/` | User account and position management |
| `admin/year/` | Academic year management |
| `ajax/` | AJAX endpoint handlers |
| `assets/` | Static assets |
| `build/` | Build output (JS/CSS bundles) |
| `classes/` | PHP class library (core business logic) |
| `config.local.example.php` | Example local config override |
| `database/` | SQL schema and migration files |
| `dist/` | Compiled/distributed assets (AdminLTE CSS/JS) |
| `docs/` | Documentation |
| `inc/` | Shared includes (header, footer, navigation, auth) |
| `libs/` | PHP libraries |
| `plugins/` | Frontend plugins |
| `student/` | Student portal |
| `tests/` | Test scripts |
| `tmp/` | Temporary files |
| `tools/` | Tools |
| `uploads/` | File upload storage |
| `user/` | Generic user index |
| `user_manual_package/` | User manual package |
| `user_manual_screenshots/` | User manual screenshots |
| `vendor/` | Composer vendor packages |

## PHP Entry Points

| File | Purpose |
|------|---------|
| `index.php` | Application entry point; redirects to `admin/login.php` |
| `config.php` | Bootstrap: starts session, loads classes, creates DB connection, sets timezone, presence heartbeat, auto-updates deadline statuses |
| `init.php` | Empty initialization file |
| `initialize.php` | Defines constants: base_url, base_app, dev_data, DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT |
| `home.php` | Legacy home page (project management dashboard - appears to be leftover from template) |
| `admin/login.php` | Staff/student login page with dual tabs |
| `admin/index.php` | Front controller for admin modules; routes `?page=` parameter to module files |
| `student/index.php` | Front controller for student portal; routes `?page=` parameter |

## Authentication and Session Files

| File | Purpose |
|------|---------|
| `classes/Login.php` | Authentication class: staff login, student login, student registration, enrollment form submission, logout |
| `classes/SystemSettings.php` | Session management: set_userdata, userdata, set_flashdata, flashdata, sess_des, load_system_info |
| `inc/sess_auth.php` | Session auth check: redirects to login if not authenticated as login_type 2 |
| `classes/invalidate_session.php` | Session invalidation utility |

## Navigation Files

| File | Purpose |
|------|---------|
| `inc/navigation.php` | Admin sidebar navigation menu |
| `inc/topBarNav.php` | Top navigation bar with user dropdown |
| `inc/header.php` | HTML head with CSS/JS imports; includes sess_auth.php |
| `inc/footer.php` | Footer with JavaScript modals and library imports |
| `inc/defaultNav.php` | Default AdminLTE navbar template |

## Shared Components

| File | Purpose |
|------|---------|
| `inc/header.php` | Shared HTML head |
| `inc/footer.php` | Shared footer with modals |
| `inc/navigation.php` | Shared sidebar navigation |
| `inc/topBarNav.php` | Shared top navigation |
| `classes/Master.php` | Core business logic class (3974 lines) - central controller |
| `classes/Ajax.php` | AJAX handler for dynamic requests |
| `classes/SystemSettings.php` | System settings and session helpers |
| `classes/DBConnection.php` | Database connection |

## CSS, JavaScript, and External Libraries

### CSS (in `plugins/` and `dist/css/`)
- AdminLTE CSS (`dist/css/adminlte.css`, `dist/css/custom.css`)
- Bootstrap 4 (`plugins/bootstrap/css/`)
- Font Awesome 5 (`plugins/fontawesome-free/css/all.min.css`)
- DataTables (`plugins/datatables-bs4/`, `plugins/datatables-responsive/`, `plugins/datatables-buttons/`)
- Select2 (`plugins/select2/`)
- SweetAlert2 (`plugins/sweetalert2-theme-bootstrap-4/`)
- Toastr (`plugins/toastr/`)
- Tempusdominus Bootstrap 4 (datetime picker)
- FullCalendar (`plugins/fullcalendar/`)
- OverlayScrollbars (`plugins/overlayScrollbars/`)
- Daterangepicker (`plugins/daterangepicker/`)
- Summernote (`plugins/summernote/`)
- Chart.js (`plugins/chart.js/`)

### JavaScript
- jQuery (`plugins/jquery/jquery.min.js`)
- jQuery UI (`plugins/jquery-ui/jquery-ui.min.js`)
- Bootstrap 4 Bundle (`plugins/bootstrap/js/bootstrap.bundle.min.js`)
- AdminLTE App (`dist/js/adminlte.min.js`, `dist/js/adminlte.js`)
- Custom script (`dist/js/script.js`)
- Dashboard updates (`build/js/dashboard-updates.js`)

### Key JS Functions (global, in `inc/footer.php`)
- `uni_modal(title, url, size)` — AJAX modal loader
- `_conf(msg, func, params)` — Confirmation dialog with optional password confirmation
- `viewer_modal(src)` — Image/video viewer modal

## Database Configuration

**File**: `initialize.php`

| Constant | Default Value | Environment Variable Override |
|----------|--------------|------------------------------|
| DB_SERVER | `localhost` | `RMIS_DB_HOST` |
| DB_USERNAME | `root` | `RMIS_DB_USER` |
| DB_PASSWORD | `` (empty) | `RMIS_DB_PASSWORD` |
| DB_NAME | `sis_db` | `RMIS_DB_NAME` |
| DB_PORT | `3306` | `RMIS_DB_PORT` |

**File**: `config.php` — Creates `DBConnection` instance, sets `$conn` global, starts session, sets Asia/Manila timezone.

## API Endpoints and AJAX Handlers

### Class-based Endpoints (`?f=action` pattern)

| Class | Endpoint Action | File | Purpose |
|-------|----------------|------|---------|
| `Login` | `login` | `classes/Login.php` | Staff login authentication |
| `Login` | `student_login` | `classes/Login.php` | Student login authentication |
| `Login` | `register_student` | `classes/Login.php` | Student portal registration |
| `Login` | `submit_enrollment_application` | `classes/Login.php` | Submit enrollment application (student portal) |
| `Login` | `submit_enrollment_form` | `classes/Login.php` | Submit enrollment form (student portal) |
| `Login` | `logout` / `elogout` | `classes/Login.php` | Staff logout |
| `Login` | `student_logout` | `classes/Login.php` | Student logout |
| `Users` | `save` | `classes/Users.php` | Save user account |
| `Users` | `delete` | `classes/Users.php` | Delete user |
| `Users` | `save_employee` | `classes/Users.php` | Save employee record |
| `Users` | `delete_employee` | `classes/Users.php` | Delete/deactivate employee |
| `Users` | `verify_user` | `classes/Users.php` | Verify user |
| `Users` | `toggle_status` | `classes/Users.php` | Toggle user status |
| `Users` | `reset_password` | `classes/Users.php` | Reset password |
| `SystemSettings` | `update_settings` | `classes/SystemSettings.php` | Update system settings |
| `Master` | `confirm_delete_password` | `classes/Master.php` | Password confirmation for deletion |
| `Master` | `delete_student` | `classes/Master.php` | Delete student record |
| `Master` | `delete_academic` | `classes/Master.php` | Delete academic history record |
| `Master` | `save_deadline` | `classes/Master.php` | Save grade submission deadline |
| `Master` | `delete_deadline` | `classes/Master.php` | Delete deadline |
| `Master` | `approve_grade` / `approve_subject` / `approve_all_grades` | `classes/Master.php` | Grade approval workflow |
| `Master` | `save_acad_info` | `classes/Master.php` | Save academic info |
| `Master` | `save_academic_year_personnel` | `classes/Master.php` | Save academic year personnel assignments |
| `Ajax` | `get_dashboard_stats` | `classes/Ajax.php` | Dashboard statistics |
| `Ajax` | `get_notifications` | `classes/Ajax.php` | Get user notifications |
| `Ajax` | `mark_notification_read` | `classes/Ajax.php` | Mark notification as read |
| `Ajax` | `reject_enrollment` | `classes/Ajax.php` | Reject enrollment request |
| `Ajax` | `return_to_evaluator` | `classes/Ajax.php` | Return to evaluator |
| `Ajax` | `set_under_review` | `classes/Ajax.php` | Set enrollment under review |

### Direct AJAX Files

| File | Purpose |
|------|---------|

## Report Generation and Printing

### Report Files (`admin/report/`)

| File | Purpose |
|------|---------|
| `enrollment_report.php` | Enrollment report |
| `enrollment_report_backup.php` | Enrollment report backup |
| `promotional_report.php` | Promotional report |
| `promotional_report_backup.php` | Promotional report backup |
| `student_profile.php` | Student profile report |
| `profile_selection.php` | Student profile selection |
| `profile_context.php` | Profile context data |
| `report_data.php` | Report data provider |
| `report_export.php` | Report export |
| `register_context.php` | Register context |
| `register_excel.php` | Register Excel export |
| `register_workbook.php` | Register workbook |
| `enrollment_remarks.php` | Enrollment remarks |
| `db.php` | Report database utilities |
| `exampleExcel.php` | Excel example |
| `excel_profile.php` | Excel profile export |
| `excel_promotional.php` | Excel promotional export |
| `update_excel.php` | Excel update |

### Excel Templates (`admin/report/`)
- `Format-of-Student-Profile.xlsx` — Student profile template
- `Sample-Template-Enrolment-Report.xlsx` — Enrollment report template
- `Sample-Template-Promotional-Report.xlsx` — Promotional report template

### Printing
- Student profile print view (`admin/students/view_student.php` includes print JavaScript)
- HTML print via `window.print()` in browser
- Print-specific CSS for hiding non-print elements

## File Upload and Storage Handling

| Location | Purpose |
|----------|---------|
| `uploads/` | Root upload directory |
| `uploads/logo-*.png` | System logo uploads |
| `uploads/cover-*.png` | System cover image uploads |
| `uploads/avatar-*.png` | User avatar uploads |
| `uploads/bg_final.png` | Login background image |

### Upload Handling

| File | Purpose |
|------|---------|
| `classes/SystemSettings.php` | `update_settings_info()` — handles logo/cover image upload with GD resizing to 200x200 |
| `classes/DBConnection.php` | `upload_error()` — validates upload metadata, checks GD extension, verifies uploads directory |
| `classes/Users.php` | `save_employee()` — handles employee avatar upload |
| `config.php` | `validate_image()` — validates image file existence, returns fallback if missing |

### File Validation Rules
- Image types: `image/png`, `image/jpeg` only
- Logo/cover resized to 200x200 using `imagecopyresampled`
- Upload directory must be writable (`base_app.'uploads'`)
- Old files are deleted when replaced (unlink)
| `ajax/student_notifications.php` | Student notification endpoint |
- `start_loader()` / `end_loader()` — Loading spinner
- `alert_toast(msg, type)` — Toast notification