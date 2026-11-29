# 10. Known Issues and Technical Debt

This document identifies existing bugs, inconsistencies, incomplete features, duplicated logic, security weaknesses, and fragile implementations in the ERMIS system.

## Previously Identified Issues (Verified Status)

### Issue #1: Changing Assigned Personnel for Current Academic Year Should Not Modify Historical Academic-Year Assignments

**Status**: VERIFIED — Appears to be properly implemented

**Description**: The `academic_year_personnel` table has a UNIQUE KEY on `(academic_year, semester)`, which means each academic year/semester combination has exactly one personnel assignment. When saving personnel assignments, the code checks for existing assignments and updates them rather than creating duplicates. Historical assignments for previous academic years are not affected because they have different `(academic_year, semester)` values.

**Implementation Evidence**:
- `academic_year_personnel` table: `UNIQUE KEY uk_acad_year_sem (academic_year, semester)`
- `admin/info/manage_acad_info.php`: Queries `academic_year_personnel` for the specific `$school_year` and `$semester`
- `classes/Master.php?f=save_academic_year_personnel`: Saves per-academic-year assignments

**Code Reference**:
```sql
-- From migration_updates.sql
UNIQUE KEY `uk_acad_year_sem` (`academic_year`, `semester`)
```

### Issue #2: Position Designation Should Be "Enrollment Coordinator", Not "Enrollment and Scholarship Coordinator"

**Status**: VERIFIED — Current implementation is correct

**Description**: The position_list table includes 'Enrollment Coordinator' as a distinct position designation. The `academic_year_personnel` table has `enrollment_coordinator_designation` field with default 'Enrollment Coordinator'. There is no 'Enrollment and Scholarship Coordinator' designation in the current implementation.

**Implementation Evidence**:
- `position_list` table sample data: ('Enrollment Coordinator', 'Handles student enrollment')
- `academic_year_personnel`: `enrollment_coordinator_designation` varchar(255) DEFAULT 'Enrollment Coordinator'

**Note**: This appears to have been already corrected in the current implementation.

### Issue #3: Student Status Changes Should Properly Synchronize Student Profile and Enrollment Data Without Requiring Re-encoding

**Status**: VERIFIED — Issue EXISTS and is NOT fully resolved

**Description**: Student status is stored in multiple places:
- `student_list.status` (0=New, 1=Regular, 2=Irregular, 3=Returnee, 4=Transferred In, 5=Failed, 6=Transferred Out, 7=Drop out, 8=Graduated)
- `academic_history.status` (1=New, 2=Regular, 3=Returnee, 4=Transferee)
- `academic_history.end_status` (0=pending, 1=Completed, 2=Dropout, 3=failed, 4=Transferred-out, 5=Graduated)

The issue is that changing status in one place may not propagate to the other places. The system requires manual synchronization.

**Implementation Evidence**:
- `student_list.status` column with comment in migration
- `academic_history.status` and `academic_history.end_status` columns
- No automatic trigger or stored procedure to synchronize status across tables
- Application code manually updates status in both places where needed

**Code Reference**: 
- `classes/Master.php` `save_academic()` method handles status updates
- No database-level synchronization mechanism

### Issue #4: Grade Encoding Should Support Prelim Through Midterm According to the Required Grading Workflow

**Status**: VERIFIED — System supports Prelim, Midterm, and Final (Initial) grades

**Description**: The grade encoding workflow supports all three grading periods:
- Prelim grade
- Midterm grade
- Initial (Final) grade

The system validates all three grades are numeric (50-100 or 1-5 scale) before computing the final grade as `(prelim + midterm + initial) / 3`.

**Verification**: 
- `admin/grade/manage_grade.php` displays all three grade fields
- `classes/Master.php` `evaluateGradingStatus()` checks deadline status for each period
- `grading_restriction` table has prelim/midterm/final/finalgrade flags

**Note**: The issue description may refer to ensuring the workflow properly supports all three periods, which appears to be implemented.

### Issue #5: Mixed SQL Implementation (Prepared Statements vs. String Escaping)

**Severity**: Medium

**Description**: The codebase uses both prepared statements and `mysqli_real_escape_string` for SQL queries, creating inconsistency. Some DAO classes (e.g., `Users.php`, `SystemSettings.php`) use string concatenation with escaping, while others (e.g., `Master.php` AJAX methods) use prepared statements.

**Examples**:
- `classes/Users.php`: Uses `real_escape_string` in many places
- `classes/Master.php`: Uses prepared statements in `save_acad_info()`, `save_academic_year_personnel()`
- `classes/Login.php`: Mix of both approaches

**Risk**: Increased SQL injection risk in areas using string escaping, and inconsistent code maintenance.

**Recommendation**: Standardize on prepared statements throughout.

### Issue #6: MD5 Password Hashing (Weak Cryptography)

**Severity**: High

**Description**: All passwords are stored as MD5 hashes, which is cryptographically weak by modern standards. MD5 is fast, lacks salt, and is vulnerable to rainbow table attacks.

**Implementation**: 
- `classes/Login.php`: `$pw = md5($password);`
- `classes/Users.php`: `$password = md5($password);`
- `classes/Users.php`: `md5($oldpassword)` for verification

**Risk**: If database is compromised, all passwords can be quickly cracked.

**Recommendation**: Migrate to bcrypt or argon2 hashing.

### Issue #7: No API Rate Limiting or CSRF Protection

**Severity**: Medium

**Description**: AJAX endpoints do not implement:
- Rate limiting on password attempts (though `Master.php` has 5-attempt/5-minute lockout in `confirm_delete_password()`)
- CSRF tokens on form submissions
- Origin validation on AJAX requests

**Examples**:
- `classes/Login.php?f=login` accepts POST without CSRF validation
- `classes/Master.php?f=save_deadline` accepts file uploads without CSRF token
- Delete operations (`delete_student`, `delete_academic`) require password confirmation but no CSRF check

**Risk**: Cross-site request forgery potential on sensitive operations.

**Recommendation**: Add CSRF tokens to all forms and implement API rate limiting.

### Issue #8: File Upload Validation Insufficient

**Severity**: Medium

**Description**: File upload validation relies on:
- PHP `mime_content_type()` check for `image/png`/`image/jpeg`
- GD extension presence check
- Upload directory writability check

**Limitations**:
- MIME type can be spoofed
- No file size limit enforcement at PHP level (beyond `post_max_size` and `upload_max_filesize`)
- No virus scanning
- No file content inspection


### Issue #9: Session Fixation Vulnerability

**Severity**: Medium

**Description**: The application does not regenerate session ID after login, which could allow session fixation attacks.

**Evidence**:
- `config.php` starts session with `session_start()` but no `session_regenerate_id()`
- Login code in `classes/Login.php` sets `$_SESSION['userdata']` without regenerating session ID
- Only `sess_des()` function exists which unsets `$_SESSION['userdata']` but doesn't regenerate

**Recommendation**: Call `session_regenerate_id(true)` after successful authentication.
**Examples**:

### Issue #10: Hardcoded Role Checks Inconsistent

**Severity**: Low

**Description**: Role-based access checks are scattered across multiple files with slight variations:
- `admin/index.php`: Uses `$_settings->userdata('type')` comparisons
- `classes/Ajax.php`: Uses `$this->settings->userdata('type')` with slight variations
- `classes/Master.php`: Uses `$userType` from `$this->settings->userdata('id')`

**Examples of inconsistency**:
- Line 12 of `admin/index.php`: `(int)$_settings->userdata('type') !== 4`
- Line 26-35 of `admin/index.php`: Blocks type 2 from faculty/subjects
- Line 36-55 of `admin/index.php`: Blocks type 3 from section/classroom/faculty

**Recommendation**: Centralize role checks in a single helper function/class.
- `classes/SystemSettings.php` `update_settings_info()`: Validates image type but allows any PNG/JPEG
- `classes/DBConnection.php` `upload_error()`: Checks GD extension and directory writability

### Issue #10: Database Table Prefixing Inconsistency

**Severity**: Low

**Description**: Some tables appear to use prefix naming while others don't, suggesting the database may have been modified over time through migrations.

**Evidence**:
- `sis_db.sql`: Tables without prefix (`users`, `student_list`, etc.)
- `ermis_enhancements.sql`: Adds `user_actions`, `user_notifications` tables
- `migration_updates.sql`: Adds multiple new tables
- Some migration files reference `sis_db` explicitly, others use current database

**Recommendation**: Ensure consistent table naming convention and document any prefix usage.

**Recommendation**: Add file size limits, content validation, and consider MIME type verification via file header inspection.