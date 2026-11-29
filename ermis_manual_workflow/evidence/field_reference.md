# Current fields, controls and source references

This working appendix records live labels and source-defined form controls for Word authors. Field names are technical references; dynamic options, demo names and entered values are omitted. A static required attribute is not the full validation rule. Read the related procedure and business rules for conditional, ownership, period and server validation. Public EnrollmentForm additionally makes every eligible visible field required. A source-defined button does not prove successful mutation; incomplete handlers are flagged in the manuals.

## Targeted rendered-page controls

### public: admin/login.php

HTTP 200; rendered in restricted copy.

Labels / controls: Personnel; Student; Show Password; Sign In; ENROLL NOW.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| username | text | true | false | false |
| password | password | true | false | false |
| username | text | true | false | false |
| password | password | true | false | false |

### public: student/apply_enrollment.php

HTTP 200; rendered in restricted copy.

Labels / controls: Student Type; First Name; Middle Name; Last Name; Course; Year Level; Semester; Sex; Date of Birth; Civil Status; Nationality; Email; Facebook Name; Mobile #; Place of Birth; Religion; Present Address *; Province / equivalent area; Municipality / Town / City; Barangay; Permanent Address *; Same as Present Address; Senior High School; Senior High School Address; Senior High Academic Year; Strand; Previous College; College Address; College Academic Year; Previous Course; N/A; Father Name; Father Address; Father Number; Mother Name; Mother Address; Mother Number; Guardian Name; Guardian Address; Guardian Relationship; Guardian Contact Number; Other Relationship; Preferred Contact:; Portal Username; Password; Confirm Password; Submit Enrollment Application; Back to Login.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| academic_year | hidden | true | false | false |
| student_type | select-one | true | false | false |
| firstname | text | true | false | false |
| middlename | text | true | false | false |
| lastname | text | true | false | false |
| course | select-one | true | false | false |
| year | select-one | true | false | false |
| semester | select-one | true | false | false |
| gender | select-one | true | false | false |
| dob | date | true | false | false |
| civil_status | select-one | true | false | false |
| nationality | text | true | false | false |
| email | email | true | false | false |
| fb_name | text | true | false | false |
| contact | text | true | false | false |
| birthplace | textarea | true | false | false |
| religion | text | true | false | false |
| present_province_code | select-one | true | false | false |
| present_municipality_code | select-one | true | false | false |
| present_barangay_code | select-one | true | false | false |
| same_as_present | checkbox | false | false | false |
| permanent_province_code | select-one | true | false | false |
| permanent_municipality_code | select-one | true | false | false |
| permanent_barangay_code | select-one | true | false | false |
| shs_name | text | true | false | false |
| shs_address | text | true | false | false |
| shs_year | text | true | false | false |
| strand_name | text | true | false | false |
| college_name | text | true | false | false |
| college_address | text | true | false | false |
| college_year | text | true | false | false |
| course_name | text | true | false | false |
| father_na | checkbox | false | false | false |
| father_name | text | true | false | false |
| father_address | text | true | false | false |
| father_number | text | true | false | false |
| mother_na | checkbox | false | false | false |
| mother_name | text | true | false | false |
| mother_address | text | true | false | false |
| mother_number | text | true | false | false |
| guardian_name | text | true | false | false |
| guardian_address | text | true | false | false |
| guardian_relationship | select-one | true | false | false |
| guardian_number | text | true | false | false |
| guardian_relationship_other | text | false | false | false |
| preferred_contact | select-one | true | false | false |
| username | text | true | false | false |
| new_password | password | true | false | false |
| confirm_password | password | true | false | false |

### registrar: admin/?page=classroom

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### registrar: admin/?page=class

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### registrar: admin/?page=faculty

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Show 102550100 entries; Search:; View; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| DataTables_Table_0_length | select-one | false | false | false |

### registrar: admin/?page=requirements

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Requirement Type; Upload Document; Requirement Types; Student Requirements; Pending; Submitted; Verified; Incomplete; Rejected / Needs Resubmission; Transferee Requirements; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### registrar: admin/?page=progression

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Course; Academic Year; Semester; Preview Progression; Apply Progression; Eligible (0); Cannot Progress (0); Already Processed (0); Excluded (0); Final Year (0); Close; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### registrar: admin/courses/manage_course.php

HTTP 200; rendered in restricted copy.

Labels / controls: Course; Description; Status.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| name | text | true | false | false |
| description | textarea | true | false | false |
| status | select-one | true | false | false |

### registrar: admin/subjects/manage_subjects.php

HTTP 200; rendered in restricted copy.

Labels / controls: Subject Code; Descriptive Title; Units; Pre-Requisite; Year; Semester; Course; Status.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| code | text | true | false | false |
| title | text | true | false | false |
| unit | number | true | false | false |
| prerequisite | text | true | false | false |
| year_level | select-one | true | false | false |
| semester | select-one | true | false | false |
| course_id | select-one | true | false | false |
| status | select-one | true | false | false |

### registrar: admin/requirements/manage_type.php

HTTP 200; rendered in restricted copy.

Labels / controls: Requirement Name; Description; Applicable Student Type; Required / Optional; Academic Year (optional); Semester (optional); Submission Deadline (optional); Status; Publish/update a Student announcement for this requirement deadline.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| name | text | true | false | false |
| description | textarea | false | false | false |
| applicable_student_type | select-one | false | false | false |
| is_required | select-one | false | false | false |
| academic_year_id | text | false | false | false |
| semester | select-one | false | false | false |
| deadline | date | false | false | false |
| status | select-one | false | false | false |
| publish_deadline_announcement | checkbox | false | false | false |

### registrar: admin/requirements/manage_submission.php

HTTP 200; rendered in restricted copy.

Labels / controls: Student; Requirement; Document (maximum 15 MB).

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| student_id | select-one | true | false | false |
| requirement_type_id | select-one | true | false | false |
| file | file | true | false | false |

### registrar: admin/deadline/manage_deadline.php

HTTP 200; rendered in restricted copy.

Labels / controls: Academic Year; Semester; Grading Period; Start Date and Time; Deadline Date and Time.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| academic_year | hidden | false | false | false |
| semester | hidden | false | false | false |
| grading_periods[] | select-one | true | false | false |
| start_date | datetime-local | true | false | false |
| deadline | datetime-local | true | false | false |

### registrar: admin/?page=user/manage_position

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Position Name; Description; Status; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| name | text | true | false | false |
| description | textarea | false | false | false |
| status | select-one | true | false | false |

### registrar: admin/?page=enrollment/review&id=35

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Print Assessment; Back to List; Student Type; Student Name; Student Number; Guardian Contact Number; Course; Year Level; Academic Year; Semester; Total Units; Status; Username; Account Status; Password; Remarks; Set Under Review; Approve; Reject; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| request_id | hidden | false | false | false |
| remarks | textarea | false | false | false |

### registrar: admin/?page=evaluate/eval_student&id=76

HTTP 200; rendered in restricted copy.

Labels / controls: Registrar Toggle Dropdown; Evaluation History; Edit; Print; Back to Student Details; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| currentUrl | hidden | false | false | false |

### enrollment_coordinator: admin/?page=classroom

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### enrollment_coordinator: admin/?page=class

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### enrollment_coordinator: admin/?page=faculty

HTTP 403; rendered in restricted copy.

Labels / controls: Enrollment Coordinator Toggle Dropdown; Update Academic Details; View Full Statistics; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### enrollment_coordinator: admin/?page=requirements

HTTP 200; rendered in restricted copy.

Labels / controls: Enrollment Coordinator Toggle Dropdown; Requirement Type; Upload Document; Requirement Types; Student Requirements; Pending; Submitted; Verified; Incomplete; Rejected / Needs Resubmission; Transferee Requirements; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### enrollment_coordinator: admin/?page=progression

HTTP 200; rendered in restricted copy.

Labels / controls: Enrollment Coordinator Toggle Dropdown; Course; Academic Year; Semester; Preview Progression; Apply Progression; Eligible (0); Cannot Progress (0); Already Processed (0); Excluded (0); Final Year (0); Close; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### enrollment_coordinator: admin/?page=enrollment/review&id=35

HTTP 200; rendered in restricted copy.

Labels / controls: Enrollment Coordinator Toggle Dropdown; Print Assessment; Back to List; Student Type; Student Name; Student Number; Guardian Contact Number; Course; Year Level; Academic Year; Semester; Total Units; Status; Username; Account Status; Password; Remarks; Set Under Review; Approve; Reject; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| subject_ids[] | checkbox | false | false | false |
| request_id | hidden | false | false | false |
| remarks | textarea | false | false | false |

### evaluator: admin/?page=classroom

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=class

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=faculty

HTTP 403; rendered in restricted copy.

Labels / controls: Academic Evaluator Toggle Dropdown; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=requirements

HTTP 200; permission denial / excluded from this role.

Labels / controls: Academic Evaluator Toggle Dropdown; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=progression

HTTP 200; permission denial / excluded from this role.

Labels / controls: Academic Evaluator Toggle Dropdown.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=evaluate/enrollment_review&id=34

HTTP 200; rendered in restricted copy.

Labels / controls: Academic Evaluator Toggle Dropdown; Back to Queue; Edit; Evaluation Notes; Save Changes; Cancel; Complete & Forward; Delete; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| request_id | hidden | false | false | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| subject_ids[] | checkbox | false | true | false |
| remarks | textarea | false | false | true |

### evaluator: admin/?page=evaluate/eval_student_new&id=76

HTTP 200; rendered in restricted copy.

Labels / controls: Academic Evaluator Toggle Dropdown; Evaluation History; Edit; Print; Back to Student Lists; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### evaluator: admin/?page=evaluate/eval_student&id=76

HTTP 200; rendered in restricted copy.

Labels / controls: Academic Evaluator Toggle Dropdown; Evaluation History; Edit; Print; Back to Student Lists; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### faculty: admin/?page=classroom

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### faculty: admin/?page=class

HTTP 403; permission denial / excluded from this role.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### faculty: admin/?page=faculty

HTTP 200; rendered in restricted copy.

Labels / controls: Faculty Toggle Dropdown; Add Subject; Show 102550100 entries; Search:; Action Toggle Dropdown; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| DataTables_Table_0_length | select-one | false | false | false |

### faculty: admin/?page=requirements

HTTP 200; permission denial / excluded from this role.

Labels / controls: Faculty Toggle Dropdown; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### faculty: admin/?page=progression

HTTP 200; permission denial / excluded from this role.

Labels / controls: Faculty Toggle Dropdown.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### faculty: admin/?page=faculty/manage_students&id=70

HTTP 200; rendered in restricted copy.

Labels / controls: Faculty Toggle Dropdown; Add Students; Remove Selected; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| assignment_id | hidden | false | false | false |
| action | hidden | false | false | false |
| token | hidden | false | false | false |
| students[] | checkbox | false | false | false |
| students[] | checkbox | false | false | false |
| assignment_id | hidden | false | false | false |
| action | hidden | false | false | false |
| token | hidden | false | false | false |
| students[] | checkbox | false | false | false |

### faculty: admin/?page=grade/manage_grade&id=70

HTTP 200; rendered in restricted copy.

Labels / controls: Faculty Toggle Dropdown; Back to Grades; Show 102550100 entries; Search:; Delete; Cancel; Save; Apply.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| id | hidden | false | false | false |
| user_id | hidden | false | false | false |
| DataTables_Table_0_length | select-one | false | false | false |

### student: student/?page=dashboard

HTTP 200; rendered in restricted copy.

Labels / controls: No labels recorded.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|

### student: student/?page=settings

HTTP 200; rendered in restricted copy.

Labels / controls: Current Password; New Password; Confirm New Password; Update Password.

| Field name | Type | Required attribute | Disabled | Read only |
|---|---|---|---|---|
| current_password | password | true | false | false |
| new_password | password | true | false | false |
| confirm_password | password | true | false | false |

## Current source forms and controls

### admin/activity_logs/index.php

Related procedures: P43.

Static labels / buttons: Search; Date from; Date to; User; Role; Module; Activity type; Apply Filters.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 151 |
| tab | hidden | false | 151 |
| q | text | false | 153 |
| date_from | date | false | 154 |
| date_to | date | false | 155 |
| user_id | select | false | 156 |
| role | select | false | 157 |
| module | select | false | 158 |
| action | select | false | 159 |

### admin/announcements/index.php

Related procedures: P38.

Static labels / buttons: New Announcement; Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/announcements/manage_announcement.php

Related procedures: P38.

Static labels / buttons: Title; Content; Category; Audience; Publish Date (optional); Expiration Date (optional); Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 43 |
| title | text | false | 46 |
| content | textarea | true | 50 |
| category | select | false | 55 |
| audience | select | false | 63 |
| publish_date | date | false | 71 |
| expiration_date | date | false | 75 |
| status | select | false | 80 |

### admin/courses/index.php

Related procedures: P04.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/courses/manage_course.php

Related procedures: P04.

Static labels / buttons: Course; Description; Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 23 |
| name | text | false | 40 |
| description | textarea | true | 45 |
| status | select | true | 50 |

### admin/courses/view_course.php

Related procedures: Linked/current supporting form; see route and coverage classification.

Static labels / buttons: Close.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/deadline/index.php

Related procedures: P36.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/deadline/manage_deadline.php

Related procedures: P36.

Static labels / buttons: Academic Year; Semester; Grading Period; Start Date and Time; Deadline Date and Time.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 56 |
| academic_year | hidden | false | 60 |
| semester | hidden | false | 65 |
| grading_periods[] | select | true | 78 |
| start_date | datetime-local | false | 86 |
| deadline | datetime-local | false | 90 |

### admin/enrollment/review.php

Related procedures: P12, P13, P14, P16, P17.

Static labels / buttons: Student Type; Student Name; Student Number; Guardian Contact Number; Course; Year Level; Academic Year; Semester; Total Units; Status; Username; Account Status; Password; Remarks; Set Under Review; > Approve; Reject; Return to Evaluator; Reviewed By.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| subject_ids[] | checkbox | false | 223 |
| request_id | hidden | false | 266 |
| remarks | textarea | false | 269 |

### admin/enrollment/statistics.php

Related procedures: P51.

Static labels / buttons: Academic Year; Semester; Course; Year Level; Student Type; Sex; Apply Filters.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 58 |
| academic_year | select | false | 59 |
| semester | select | false | 60 |
| course | select | false | 61 |
| year_level | select | false | 62 |
| student_type | select | false | 63 |
| sex | select | false | 64 |

### admin/enrollment/statistics_filters.php

Related procedures: P52.

Static labels / buttons: ">; Course / Program; Apply Filters.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 4 |
| course | select | false | 11 |

### admin/evaluate/enrollment_review.php

Related procedures: P15.

Static labels / buttons: Edit; Evaluation Notes; Save Changes; Cancel; Complete & Forward.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| request_id | hidden | false | 18 |
| subject_ids[] | checkbox | false | 19 |
| remarks | textarea | false | 20 |

### admin/evaluate/eval_history.php

Related procedures: P25, P28.

Static labels / buttons: Print; Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/evaluate/eval_student.php

Related procedures: P25.

Static labels / buttons: Print.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| currentUrl | hidden | false | 135 |

### admin/evaluate/eval_student_new.php

Related procedures: P25.

Static labels / buttons: ','large')">Edit Transferee Grades; Print.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/evaluate/manage_eval.php

Related procedures: P26.

Static labels / buttons: UPDATE; NAME:; STUDENT NO.:; ADDRESS:; PLACE OF BIRTH:; DATE OF BIRTH:; DATE OF ADMISSION:; ADMISSION CREDENTIAL/S:; NSTP NO.:; " class="control-label">Final Grade:; Re-Enrolled:; " class="control-label">Semester/Academic Year:; Completion:.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| dob | date | false | 138 |
| oldest | date | false | 146 |
| acad_id | hidden | false | 147 |
| student_id | hidden | false | 150 |
| admission_cred | text | false | 152 |
| nstp_number | text | false | 156 |
| subject_ids[] | hidden | false | 189 |
| final_grades[] | text | false | 197 |
| reenroll_1[] | text | false | 201 |
| reenroll_2[] | text | false | 202 |
| in_sem[] | text | false | 219 |
| in_ay[] | text | false | 229 |
| completion_1[] | text | false | 233 |

### admin/evaluate/manage_record.php

Related procedures: P28.

Static labels / buttons: Subject Code; Descriptive Title; Final Grade; Units.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 23 |
| subject_code | text | false | 26 |
| descriptive_title | textarea | true | 31 |
| final_grades | text | false | 36 |
| units | number | false | 41 |

### admin/evaluate/transferee_grades.php

Related procedures: P27.

Static labels / buttons: " data-subject=" " data-grade=" " data-status=" ">Edit; Equivalent ERMIS Subject; Previous School Grade (50–100); Evaluation / Credit Status; Add another transferred subject.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 20 |
| student_id | hidden | false | 20 |
| token | hidden | false | 20 |
| subject_id | select | true | 21 |
| final_grade | number | true | 22 |
| credit_status | select | false | 23 |

### admin/evaluate/view_credited.php

Related procedures: Linked/current supporting form; see route and coverage classification.

Static labels / buttons: Close.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/evaluate/view_record.php

Related procedures: P28.

Static labels / buttons: Close.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/evaluation_history/manage_credited_unit.php

Related procedures: P28.

Static labels / buttons: Subject Code; Final Grades.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 31 |
| student_id | hidden | false | 32 |
| subject_id | select | true | 37 |
| final_grade_1 | text | false | 57 |

### admin/evaluation_history/manage_evaluation_history.php

Related procedures: P28.

Static labels / buttons: Subject Code; Descriptive Title; Final Grades; Units.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 32 |
| student_id | hidden | false | 33 |
| subject_code | text | false | 36 |
| descriptive_title | text | false | 40 |
| final_grades | text | false | 45 |
| units | number | false | 49 |

### admin/evaluation_history/manage_transfer_history.php

Related procedures: P28.

Static labels / buttons: Previous School; Previous Course.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 30 |
| student_id | hidden | false | 31 |
| previous_school | textarea | true | 34 |
| previous_course | text | false | 38 |

### admin/faculty/index.php

Related procedures: P29, P30.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 29 |

### admin/faculty/manage_students.php

Related procedures: P31.

Static labels / buttons: " >.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| assignment_id | hidden | false | 30 |
| action | hidden | false | 30 |
| token | hidden | false | 30 |
| students[] | checkbox | false | 32 |

### admin/faculty/manage_subject.php

Related procedures: P29.

Static labels / buttons: Subject; Section.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 34 |
| faculty_id | hidden | false | 35 |
| subject_id | select | true | 38 |
| section_id | select | true | 51 |

### admin/faculty/view_faculty.php

Related procedures: P29, P30.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 44 |
| faculty_id | hidden | false | 45 |

### admin/grade/admin_grade.php

Related procedures: P34.

Static labels / buttons: " data-period=" "> Approve.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 55 |
| user_id | hidden | false | 56 |

### admin/grade/for_verification.php

Related procedures: P35.

Static labels / buttons: Approve All Submitted; " data-faculty=" " data-ay=" " data-semester=" " data-period=" "> Approve All; " data-period=" "> Approve.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/grade/manage_grade.php

Related procedures: P32, P33.

Static labels / buttons: " data-period=" "> Submit for Verification.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 44 |
| user_id | hidden | false | 45 |

### admin/grade/update_grade.php

Related procedures: P32, P34.

Static labels / buttons: Name; Subject Code; Prelim; Midterm; Final; Final Grade; Remarks.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 164 |
| student_id | hidden | false | 166 |
| subject_code | hidden | false | 169 |
| student_fname | text | false | 173 |
| prelim_grade | number | false | 183 |
| midterm_grade | number | false | 188 |
| initial_grade | number | false | 193 |
| remarks | select | false | 205 |

### admin/inc/footer.php

Related procedures: P47.

Static labels / buttons: Confirm with your password; Cancel; Apply.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/inc/topBarNav.php

Related procedures: P45.

Static labels / buttons: Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/index.php

Related procedures: P07, P25, P31.

Static labels / buttons: Delete; Cancel; Save.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/info/manage_acad_info.php

Related procedures: P03.

Static labels / buttons: Semester; School Year; Enrollment Coordinator Designation; Enrollment Coordinator Personnel; Records Staff Designation; Records Staff Personnel.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 49 |
| semester | select | true | 52 |
| school_year | text | false | 65 |
| enrollment_coordinator_designation | text | false | 69 |
| enrollment_coordinator_id | select | false | 73 |
| records_staff_designation | text | false | 85 |
| records_staff_id | select | false | 89 |

### admin/info/manage_grade_act.php

Related procedures: P37.

Static labels / buttons: Prelim; Midterm; Final.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 35 |
| prelim | select | true | 38 |
| midterm | select | true | 45 |
| final | select | true | 52 |

### admin/login.php

Related procedures: P01, S01, S05.

Static labels / buttons: Personnel; Student; Show Password; Sign In.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| username | text | true | 163 |
| password | password | true | 171 |
| username | text | true | 195 |
| password | password | true | 203 |

### admin/progression/index.php

Related procedures: P21, P22.

Static labels / buttons: Course; Academic Year; Semester; Preview Progression; Apply Progression; Details; Delete Progression Record.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/report/enrollment_report.php

Related procedures: P49.

Static labels / buttons: Print; Semester; Year Level; Apply filters.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 20 |
| reportId | hidden | false | 20 |
| courseId | hidden | false | 20 |
| levelName | hidden | false | 20 |
| semester | select | false | 20 |
| year_level | select | false | 20 |

### admin/report/promotional_report.php

Related procedures: P50.

Static labels / buttons: Print; Semester; Year Level; Apply filters.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 15 |
| reportId | hidden | false | 15 |
| courseId | hidden | false | 15 |
| levelName | hidden | false | 15 |
| semester | select | false | 15 |
| year_level | select | false | 15 |

### admin/report/student_profile.php

Related procedures: P48.

Static labels / buttons: Choose Semester:; Choose Year Level:; Export to Excel; Print.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| dropdownValue | select | false | 82 |
| ddYearValue | select | false | 89 |
| courseId | hidden | false | 282 |
| academic_year | hidden | false | 283 |
| semester | hidden | false | 284 |
| year_level | hidden | false | 285 |
| yearForExcel | hidden | false | 286 |
| course_name | hidden | false | 287 |
| semValue | hidden | false | 288 |
| acadYear | hidden | false | 289 |
| tableData | hidden | false | 290 |

### admin/requirements/index.php

Related procedures: P24, P54.

Static labels / buttons: Requirement Type; Upload Document; ">; " data-name=" ">; Student; Filter; "> Review.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| page | hidden | false | 37 |
| tab | hidden | false | 37 |
| student_id | select | false | 37 |

### admin/requirements/manage_student_requirement.php

Related procedures: P23.

Static labels / buttons: Status; Document (optional, maximum 15 MB; uploading sets status to Submitted); Remarks.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| student_id | hidden | false | 23 |
| requirement_type_id | hidden | false | 24 |
| batch | hidden | false | 25 |
| token | hidden | false | 26 |
| status | select | false | 28 |
| file | file | false | 31 |
| remarks | textarea | false | 32 |

### admin/requirements/manage_submission.php

Related procedures: P54.

Static labels / buttons: Student; Requirement; Document (maximum 15 MB); Status; Remarks.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| student_id | select | true | 12 |
| requirement_type_id | select | true | 13 |
| file | file | true | 14 |
| id | hidden | false | 17 |
| status | select | false | 19 |
| remarks | textarea | false | 20 |

### admin/requirements/manage_type.php

Related procedures: P24.

Static labels / buttons: Requirement Name; Description; Applicable Student Type; Required / Optional; Academic Year (optional); Semester (optional); Submission Deadline (optional); Status; Publish/update a Student announcement for this requirement deadline.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 8 |
| name | text | false | 9 |
| description | textarea | false | 10 |
| applicable_student_type | select | false | 12 |
| is_required | select | false | 13 |
| academic_year_id | text | false | 14 |
| semester | select | false | 15 |
| deadline | date | false | 16 |
| status | select | false | 17 |
| publish_deadline_announcement | checkbox | false | 18 |

### admin/requirements/students.php

Related procedures: P23.

Static labels / buttons: ">Manage / Upload.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/students/edit_subject_for_report.php

Related procedures: P20.

Static labels / buttons: Subject; Semester; Year Level.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 30 |
| student_id | hidden | false | 31 |
| subject_code | select | true | 45 |
| semester | select | true | 60 |
| year_level | select | true | 75 |

### admin/students/manage_academic.php

Related procedures: P09.

Static labels / buttons: Date of Registration; Semester; Academic Year; Course; Year; Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 27 |
| student_id | hidden | false | 28 |
| dor | date | false | 33 |
| semester | select | true | 39 |
| school_year | text | false | 47 |
| course | select | true | 53 |
| year | select | true | 69 |
| status | select | true | 97 |

### admin/students/manage_student.php

Related procedures: P06, P08.

Static labels / buttons: Save Student Details; Student ID; First Name; Middle Name; Last Name; Course; Year; Sex; Date of Birth; Civil Status; Nationality; Religion; E-mail; Facebook name; Contact #; Place of Birth; Name of School; Address; Academic Year; Name; Contact Number; N/A; Guardian Contact Number; Preferred Contact:.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 43 |
| student_id | text | false | 48 |
| father_na | checkbox | false | 282 |
| mother_na | checkbox | false | 300 |
| guardian_na | checkbox | false | 318 |
| guardian_number | text | false | 333 |
| preferred_contact | select | true | 336 |

### admin/students/manage_subject_history.php

Related procedures: P18.

Static labels / buttons: Semester; Subjects.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| student_id | hidden | false | 19 |
| academic_year | hidden | false | 20 |
| year_level | hidden | false | 21 |
| semester | select | true | 25 |
| subject_code[] | select | true | 34 |

### admin/students/studentperyear.php

Related procedures: P07.

Static labels / buttons: Choose Semester:; Choose Year Level:.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| dropdownValue | select | false | 67 |
| ddYearValue | select | false | 74 |

### admin/students/update_status.php

Related procedures: P10.

Static labels / buttons: Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 29 |
| status | select | true | 32 |

### admin/students/view_student.php

Related procedures: P08, P09, P11, P19, P20.

Static labels / buttons: Add Academic; Add Subject; Update Status; Print; Delete; Student ID; Status; Name; Course; Year; Sex; Date of Birth; Civil Status; Nationality; Religion; E-mail; Facebook Name; Contact #; Place of Birth; Present Address; Permanent Address; Address; Contact Number; Father:; Mother:; Guardian:; Guardian Contact Number; Action Toggle Dropdown; Auto-Enroll Subjects for.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/subjects/index.php

Related procedures: P05.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/subjects/manage_subjects.php

Related procedures: P05.

Static labels / buttons: Subject Code; Descriptive Title; Units; Pre-Requisite; Year; Semester; Course; Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 32 |
| code | text | false | 35 |
| title | text | false | 39 |
| unit | number | false | 44 |
| prerequisite | text | false | 48 |
| year_level | select | true | 83 |
| semester | select | true | 97 |
| course_id | select | true | 106 |
| status | select | true | 119 |

### admin/subjects/subjectpercourse.php

Related procedures: P05.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/subjects/view_subjects.php

Related procedures: Linked/current supporting form; see route and coverage classification.

Static labels / buttons: Close.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/user/index.php

Related procedures: P46.

Static labels / buttons: First Name; Last Name; Username; Password; Show Password; Update.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 19 |
| firstname | text | false | 22 |
| lastname | text | false | 26 |
| username | text | false | 30 |
| password | password | false | 34 |

### admin/user/list.php

Related procedures: P40, P41.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### admin/user/manage_position.php

Related procedures: P42.

Static labels / buttons: Position Name; Description; Status.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 26 |
| name | text | false | 29 |
| description | textarea | false | 33 |
| status | select | true | 37 |

### admin/user/manage_user.php

Related procedures: P40.

Static labels / buttons: First Name; Middle Name; Last Name; Username; Password; Show Password; User Type; Faculty Email Address; Account Status; Save.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 22 |
| firstname | text | false | 25 |
| middlename | text | false | 29 |
| lastname | text | false | 33 |
| username | text | false | 37 |
| password | password | false | 41 |
| type | select | true | 54 |
| email | email | false | 63 |
| status | select | true | 68 |

### admin/user/position.php

Related procedures: P42.

Static labels / buttons: Action Toggle Dropdown.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### inc/enrollment_address.php

Related procedures: S02.

Static labels / buttons: *; Same as Present Address; " class="small mb-0">.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| same_as_present | checkbox | false | 9 |

### student/apply_enrollment.php

Related procedures: S01, S02, S03.

Static labels / buttons: Student Type; First Name; Middle Name; Last Name; Course; Year Level; Semester; Sex; Date of Birth; Civil Status; Nationality; Email; Facebook Name; Mobile #; Place of Birth; Religion; Senior High School; Senior High School Address; Senior High Academic Year; Strand; Previous College; College Address; College Academic Year; Previous Course; N/A; Father Name; Father Address; Father Number; Mother Name; Mother Address; Mother Number; Guardian Name; Guardian Address; Guardian Relationship; Guardian Contact Number; Other Relationship; Preferred Contact:; Portal Username; Password; Confirm Password; Submit Enrollment Application.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| id | hidden | false | 186 |
| academic_year | hidden | true | 187 |
| student_type | select | true | 202 |
| firstname | text | true | 213 |
| middlename | text | true | 217 |
| lastname | text | true | 221 |
| course | select | true | 228 |
| year | select | true | 240 |
| semester | select | true | 252 |
| gender | select | true | 261 |
| dob | date | true | 269 |
| civil_status | select | true | 273 |
| nationality | text | true | 283 |
| email | email | true | 290 |
| fb_name | text | true | 294 |
| contact | text | true | 298 |
| birthplace | textarea | true | 305 |
| religion | text | true | 309 |
| shs_name | text | true | 322 |
| shs_address | text | true | 326 |
| shs_year | text | true | 330 |
| strand_name | text | true | 337 |
| college_name | text | true | 344 |
| college_address | text | true | 348 |
| college_year | text | true | 352 |
| course_name | text | true | 359 |
| father_na | checkbox | false | 370 |
| father_name | text | true | 375 |
| father_address | text | true | 378 |
| father_number | text | true | 381 |
| mother_na | checkbox | false | 388 |
| mother_name | text | true | 393 |
| mother_address | text | true | 396 |
| mother_number | text | true | 399 |
| guardian_name | text | true | 408 |
| guardian_address | text | true | 411 |
| guardian_relationship | select | true | 414 |
| guardian_number | text | true | 422 |
| guardian_relationship_other | text | false | 426 |
| preferred_contact | select | true | 433 |
| username | text | true | 448 |
| new_password | password | true | 453 |
| confirm_password | password | true | 457 |

### student/evaluation_print.php

Related procedures: P17.

Static labels / buttons: PRINT ASSESSMENT; CLOSE.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### student/profile.php

Related procedures: S07.

Static labels / buttons: Student ID; Full Name; Date of Birth; Sex; Civil Status; Nationality; Religion; Birthplace; Email; Mobile Number; Facebook Name; Present Address; Permanent Address; Father's Name; Father's Address; Father's Contact; Mother's Name; Mother's Address; Mother's Contact; Guardian's Name; Guardian's Address; Guardian Relationship.

| Field | Control type | Static required | Source line |
|---|---|---|---|

### student/settings.php

Related procedures: S12, S13.

Static labels / buttons: Current Password; New Password; Confirm New Password; Update Password.

| Field | Control type | Static required | Source line |
|---|---|---|---|
| current_password | password | true | 76 |
| new_password | password | true | 80 |
| confirm_password | password | true | 85 |

## Public field rules for the Student Manual

| Field group | Required / accepted behavior |
|---|---|
| Student Type, Course, Year Level, Semester | Select offered values; active course and server-current period required. Regular or Transferee determines the review route. Semester table row id 3 is omitted here. |
| First, Middle, Last Name | Required; normalized descriptive text. Duplicate first/last/date-of-birth applicant checks apply. |
| Sex, Date of Birth, Civil Status, Nationality | Required; use available choices and a valid date. No permanent Student ID entry exists. |
| Email, Facebook Name, Place of Birth, Religion | Required even where no printed asterisk appears; valid email format. |
| Mobile #, Guardian Contact Number | Exactly 11 digits beginning 09. No +63 or silent truncation. |
| Present / Permanent Address | Required province/equivalent, municipality/town/city and barangay selection from local hierarchy; changing a parent resets children. Same as Present Address copies the hierarchy. |
| Senior High School, address, academic year, Strand; Previous College, address, academic year, course | Required by current shared validation. No school-background N/A checkbox; seek staff guidance if unavailable. |
| Father / Mother Name, Address, Number | Required unless the corresponding parent N/A checkbox is selected. This exception does not exempt the guardian. |
| Guardian Name, Address, Relationship, Contact | Required; Other Relationship is conditionally required when Other is selected. N/A guardian is rejected. |
| Preferred Contact | Choose the available preferred parent/guardian contact. |
| Portal Username, Password, Confirm Password | Username must be available; password minimum 6 characters and matching confirmation. Keep credentials out of screenshots. |

Public inputs do not include NSTP, Section, subject selection or upload. Submission creates a pending inactive account; CLOSE returns to login. Read S02–S04 before presenting this table as instructions.
