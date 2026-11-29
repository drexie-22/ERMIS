RMIS B1-B14 Audit and Repair - Tracking Sheet
================================================

B1 - Contact number validation
- Initial state: Pattern /A09[0-9]{9}/ reported as incorrect; actual pattern is /^09[0-9]{9}$/ (or \A09[0-9]{9}\z)
- Files inspected: classes/EnrollmentFields.php (line 50), admin/students/manage_student.php (line 333)
- Frontend pattern: 09[0-9]{9}|N/A ✅
- Backend validation: /\A09[0-9]{9}\z/ ✅
- Test results: 09123456789=VALID, 0912345678=INVALID, 091234567890=INVALID, 08123456789=INVALID, 09ABCDEFGHI=INVALID, empty=INVALID
- Status: PASS - pattern already correct

B2 - Student accounts (New Student)
- Initial state: student_list.username and password columns verified
- Files: students table schema confirmed: username varchar(250) NOT NULL, password text NOT NULL
- users table: username text NOT NULL, password text NOT NULL
- Account creation: Need to verify password hashing and username uniqueness
- Status: Need to check registration flow

B3 - Educational-background N/A checkboxes
- Need to inspect forms for N/A handling

B4 - Save and Enrollment Requests redirect
- Need to inspect submission flow

B5 - Subject add/remove/restore with historical grades preserved
- Need to inspect academic history flow

B6 - Semester and year-level subject selection
- Need to inspect subject selection UI

B7 - Progression validation and prerequisites
- Need to inspect progression logic

B8 - Faculty-visible disapproval status and remarks
- subjects_history.final_approval_status: enum('pending','approved','disapproved') ✅
- Need to verify faculty UI shows disapproved status

B9 - Registrar approval/disapproval and period-specific verification
- Need to inspect registrar workflow

B10 - Enrollment Coordinator Student Lists
- Need to inspect EC lists

B11 - Cross-module data consistency
- Need to check data consistency across modules

B12 - Grade Submission Deadline menu placement
- Need to inspect menu

B13 - Enrollment Coordinator Requirements
- Need to inspect requirements

B14 - Duplicate form submission handlers
- Need to check for duplicate submission prevention

================================================