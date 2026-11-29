# RMIS - Fix Plan

## classes/Users.php - Fixes Needed
1. `save_users()`: Initialize `$resp = array()` before use
2. `save_users()` update branch: Missing `$resp` initialization when updating
3. `verify_user()`: Initialize `$resp = array()` before use
4. `toggle_status()`: Initialize `$resp = array()` before use
5. `reset_password()`: Initialize `$resp = array()` before use
6. `delete_users()`: Initialize `$resp = array()` before use
7. `save_employee()`: Initialize `$resp = array()` before use  
8. `delete_employee()`: Initialize `$resp = array()` before use
9. SQL injection: Escape variables in queries where needed
10. `save_users()`: Handle JSON response for update case

## classes/Ajax.php - Fixes Needed
1. Remove duplicate `approve_enrollment()`, `reject_enrollment()`, `set_under_review()` (duplicated in Master.php)
2. `get_notifications()`: Initialize `$resp = array()` before use
3. `mark_notification_read()`: Initialize `$resp = array()`
4. `get_student_status()`: Initialize `$resp = array()`
5. `get_deadlines()`: Initialize `$resp = array()`
6. `get_current_deadline()`: Initialize `$resp = array()`
7. All enrollment methods: Initialize `$resp = array()`

## classes/Master.php - Fixes Applied (Step 2 Complete)
- [x] `save_department()`: Initialize `$resp = array()` before use
2. `delete_department()`: Initialize `$resp = array()`
3. `save_course()`: Initialize `$resp = array()`
4. `delete_course()`: Initialize `$resp = array()`
5. `save_year()`: Initialize `$resp = array()`
6. `delete_year()`: Initialize `$resp = array()`
7. `save_student()`: Initialize `$resp = array()`
8. `delete_student()`: Initialize `$resp = array()`
9. `save_acad_info()`: Initialize `$resp = array()`
10. `save_academic()`: Initialize `$resp = array()`
11. `delete_academic()`: Initialize `$resp = array()`
12. `save_position()`: Initialize `$resp = array()`
13. `delete_position()`: Initialize `$resp = array()`
14. `update_student_status()`: Initialize `$resp = array()`
15. `save_subject()`: Initialize `$resp = array()`
16. `delete_subject()`: Initialize `$resp = array()`
17. Many more functions need `$resp = array()` initialization
18. `save_subject_for_report()`: Validate `$subject_code` is array before foreach
19. `auto_enroll_subjects()`: Handle query result checks properly
20. `save_grade()`: Use proper variable initialization
21. `submit_for_verification()`: Fix row iteration logic
22. `save_deadline()`: Handle missing `in_list` properly
23. `notify_all_faculty()`: Handle empty faculty set
24. `check_submission_compliance()`: Handle empty registrar_ids
25. `auto_update_deadline_statuses()`: Handle expired query failure

## Additional System-wide Fixes
26. `inc/sess_auth.php`: Fix login_type check logic
27. `config.php`: Remove dead require_once 'init.php'
28. `classes/DBConnection.php`: Fix connection error check

