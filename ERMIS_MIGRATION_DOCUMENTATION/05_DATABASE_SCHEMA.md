# 05. Database Schema

## Database: `sis_db`

### Platform
MariaDB 10.4.11 (also compatible with MySQL)
Character set: utf8mb4
Timezone: +08:00 (Asia/Manila)

---

## Table: `users`

Staff and student user accounts for authentication.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(50) | NO | PRI | | |
| firstname | varchar(250) | NO | | | |
| middlename | text | YES | | NULL | |
| lastname | varchar(250) | NO | | | |
| username | text | NO | | | |
| password | text | NO | | | MD5 hash |
| avatar | text | YES | | NULL | |
| last_login | datetime | YES | | NULL | |
| type | tinyint(1) | NO | | 0 | 1=Registrar, 2=Enrollment Coordinator, 3=Evaluator, 4=Faculty, 5=Student |
| status | int(1) | NO | | 1 | 0=not verified, 1=verified |
| date_added | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `employee_list`

Employee records for faculty/employee portal (legacy).

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| code | varchar(100) | YES | | NULL | |
| firstname | text | NO | | | |
| middlename | text | YES | | NULL | |
| lastname | text | NO | | | |
| email | varchar(100) | YES | | NULL | |
| password | text | NO | | | MD5 hash |
| avatar | text | YES | | NULL | |
| position | varchar(255) | YES | | NULL | |
| status | tinyint(1) | NO | | 1 | |
| delete_flag | tinyint(1) | NO | | 0 | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `student_list`

Master student records with personal information.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(30) | NO | PRI | | AUTO_INCREMENT |
| student_id | varchar | NO | | | Permanent ID (YYYY-XXXXX) |
| firstname | varchar | NO | | | |
| middlename | varchar | YES | | NULL | |
| lastname | varchar | NO | | | |
| course | varchar | NO | | | |
| year | varchar | NO | | | |
| gender | varchar | NO | | | Male/Female |
| dob | date | YES | | NULL | |
| civil_status | varchar | NO | | | |
| nationality | varchar | NO | | | |
| religion | varchar | NO | | | |
| email | varchar | NO | | | |
| fb_name | varchar | NO | | | |
| contact | varchar | NO | | | 09xxxxxxxxx or N/A |
| birthplace | varchar | NO | | | |
| present_address | text | NO | | | |
| permanent_address | text | YES | | NULL | |
| shs_name | varchar | NO | | | |
| shs_address | varchar | NO | | | |
| shs_year | varchar | NO | | | |
| strand_name | varchar | NO | | | |
| college_name | varchar | NO | | | |
| college_address | varchar | NO | | | |
| college_year | varchar | NO | | | |
| course_name | varchar | NO | | | |
| father_name | varchar | NO | | | |
| father_address | text | YES | | NULL | |
| father_number | varchar | NO | | | |
| mother_name | varchar | NO | | | |
| mother_address | text | YES | | NULL | |
| mother_number | varchar | NO | | | |
| guardian_name | varchar | NO | | | |
| guardian_address | text | YES | | NULL | |
| guardian_relationship | varchar | YES | | NULL | |
| guardian_number | varchar | NO | | | |
| preferred_contact | int(10) | NO | | 1 | 1=father,2=mother,3=guardian |

---

## Table: `academic_history`

Per-period academic records for each student.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(30) | NO | PRI | | AUTO_INCREMENT |
| student_id | int(30) | NO | MUL | | FK → student_list.id |
| dor | date | NO | | current_timestamp | Date of record |
| course | varchar(100) | NO | | | |
| semester | varchar(200) | NO | | | |
| year | varchar(200) | NO | | | |
| school_year | text | NO | | | |
| status | int(10) | NO | | 1 | 1=New,2=Regular,3=Returnee,4=Transferee |
| end_status | tinyint(3) | NO | | 0 | 0=pending,1=Completed,2=Dropout,3=failed,4=Transferred-out,5=Graduated |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id), KEY student_id (student_id)
**Foreign Key**: student_id → student_list.id (ON DELETE CASCADE)

---

## Table: `subjects_history`

Grade records per student per subject per period.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| student_id | int | NO | | | FK → student_list.id |
| subject_code | int | NO | | | FK → subject_list.id |
| prelim_grade | ... | YES | | NULL | |
| midterm_grade | ... | YES | | NULL | |
| initial_grade | ... | YES | | NULL | Final/Initial grade |
| final_grade_1 | ... | YES | | NULL | Computed final grade |
| prelim_verification_status | enum | YES | | 'pending' | pending/submitted/approved |
| midterm_verification_status | enum | YES | | 'pending' | pending/submitted/approved |
| finals_verification_status | enum | YES | | 'pending' | pending/submitted/approved |
| verification_status | enum | YES | | 'pending' | pending/verified/approved |
| final_approval_status | ... | YES | | | |
| final_approved_by | int | YES | | | FK → users.id |
| academic_year | varchar | NO | | | |
| semester | varchar | NO | | | |
| remarks | text | YES | | NULL | |

---

## Table: `enrollment_requests`

Enrollment applications and workflow state.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| student_id | int | NO | | | FK → student_list.id |
| student_type | enum | NO | | 'regular' | 'regular'/'transferee' |
| academic_year | varchar | NO | | | |
| semester | varchar | NO | | | |
| course | varchar | NO | | | |
| year | varchar | NO | | | |
| total_units | ... | NO | | | |
| status | enum | NO | | 'Pending Review' | Draft/Submitted/Under Review/Pending Evaluation/Evaluation in Progress/Evaluated/Forwarded to Enrollment Coordinator/Pending Approval/Returned to Evaluator/Approved/Rejected |
| reviewed_by | int | YES | | | FK → users.id |
| remarks | text | YES | | NULL | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `enrollment_request_subjects`

Subject selections per enrollment request.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| request_id | int | NO | | | FK → enrollment_requests.id |
| subject_code | int | NO | | | FK → subject_list.id |
| selection_stage | enum | NO | | 'approval' | 'evaluation'/'approval' |
| selection_status | enum | NO | | 'eligible' | 'eligible'/'confirmed'/'removed' |
| selected_by | int | YES | | | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uq_request_subject_stage (request_id, subject_code, selection_stage)

---

## Table: `subject_list`

Curriculum subjects.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| code | varchar | NO | | | Subject code |
| title | text | NO | | | Descriptive title |
| unit | int | NO | | | Credit units |
| prerequisite | text | NO | | | Prerequisite subjects |
| course_id | int | NO | | | FK → course_list.id |
| year_level | varchar | NO | | | 1st Year-4th Year |
| semester | varchar | NO | | | First Semester/Second Semester/Summer |
| status | tinyint | NO | | 1 | 1=Active, 0=Inactive |

**Indexes**: PRIMARY KEY (id)

---

## Table: `course_list`


---

## Table: `grade_submission_deadlines`

Grade encoding windows per period.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| academic_year | varchar(255) | NO | | | |
| semester | varchar(255) | NO | | | |
| grading_period | enum | NO | | | 'Prelim'/'Midterm'/'Final' |
| start_date | datetime | NO | | | |
| deadline | datetime | NO | | | |
| status | enum | NO | | 'Upcoming' | 'Upcoming'/'Open'/'Closed' |
| closed_notified | tinyint(1) | NO | | 0 | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uk_deadline_ay_sem_period (academic_year, semester, grading_period)

---

## Table: `requirement_types`

Document requirement definitions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| name | varchar(255) | NO | | | Requirement name |
| description | text | YES | | NULL | |
| applicable_student_type | varchar(50) | NO | | 'All Students' | 'All Students'/'Regular Students'/'Transferees' |
| is_required | tinyint(1) | NO | | 1 | |
| academic_year_id | varchar(255) | YES | | NULL | |
| semester | varchar(100) | YES | | NULL | |
| deadline | date | YES | | NULL | |
| status | tinyint(1) | NO | | 1 | |
| delete_flag | tinyint(1) | NO | | 0 | |
| created_by | int(32) | YES | | NULL | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL | |

**Indexes**: PRIMARY KEY (id), Keys on (status, delete_flag) and (applicable_student_type)

---

## Table: `student_requirements`

Student document submissions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |

---

## Table: `faculty_subject`

Faculty-subject assignments.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| faculty_id | int | NO | | | FK → users.id (type 4) |
| subject_id | int | NO | | | FK → subject_list.id |

**Indexes**: PRIMARY KEY (id)

---

## Table: `faculty_student_subject`

Faculty-student-subject linkage for grade encoding.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| faculty_subject_id | int | NO | | | FK → faculty_subject.id |
| faculty_id | int | NO | | | |
| student_id | int | NO | | | FK → student_list.id |
| subject_id | int | NO | | | FK → subject_list.id |
| academic_year | varchar | NO | | | |
| semester | varchar | NO | | | |

---

## Table: `position_list`

Position/designation definitions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |

---

## Table: `year_level`

Year level definitions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(30) | NO | PRI | | AUTO_INCREMENT |
| year | text | NO | | | '1st Year'/'2nd Year'/'3rd Year'/'4th Year' |
| alt | varchar(100) | YES | | NULL | '1'/'2'/'3'/'4' |
| delete_flag | tinyint(1) | NO | | | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `grading_restriction`

Grade period activation flags.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(11) | NO | PRI | | AUTO_INCREMENT |
| prelim | tinyint(1) | NO | | 1 | 1=Open, 0=Close |
| midterm | tinyint(1) | NO | | 1 | |
| final | tinyint(1) | NO | | 1 | |
| finalgrade | tinyint(1) | NO | | 1 | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `system_info`

System configuration settings.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(30) | NO | PRI | | |
| meta_field | text | NO | | | |
| meta_value | text | NO | | | |

**Sample Data**:
- name: 'Registrar's Management Information System'
- short_name: 'RMIS'
- logo: 'uploads/logo-1.png'
- cover: 'uploads/cover-1730610415.png'

**Indexes**: PRIMARY KEY (id)

---

## Table: `announcements`

System announcements.


---

## Table: `student_progression`

Student promotion tracking.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| student_id | int(32) | NO | | | |
| academic_year | varchar(255) | NO | | | |
| semester | varchar(255) | NO | | 'First Semester' | |
| course | varchar(255) | YES | | NULL | |
| from_year_level | varchar(100) | YES | | NULL | |
| to_year_level | varchar(100) | YES | | NULL | |
| eligibility | enum | NO | | 'not_eligible' | eligible/not_eligible/already_processed/excluded/final_year |
| reasons | text | YES | | NULL | |
| failed_subjects | text | YES | | NULL | |
| prereq_violations | text | YES | | NULL | |
| processed | tinyint(1) | NO | | 0 | 1=promotion applied |
| date_processed | datetime | YES | | NULL | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uk_student_progression (student_id, academic_year), Key on (academic_year, eligibility, processed)

---

## Table: `transfer_history`

Transferee previous school information.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(255) | NO | PRI | | |
| student_id | int(255) | NO | | | |
| previous_school | text | NO | | | |
| previous_course | text | NO | | | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `semester`

Semester lookup table.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| semester | varchar | NO | | | |

---

## Table: `sub_course`

Sub-course definitions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(255) | NO | PRI | | |
| course_id | int(255) | NO | | | |
| name | text | NO | | | |
| description | text | NO | | | |
| status | tinyint(10) | NO | | 1 | |

**Indexes**: PRIMARY KEY (id)

---

## Migration Notes

- `student_registrations` table was dropped (superseded by `enrollment_requests`)
- `enrollment_requests.status` enum was expanded to include full workflow states
- `enrollment_request_subjects` gained `selection_stage`, `selection_status`, `selected_by`, `date_created`, `date_updated` columns
- `subjects_history` gained verification columns (verification_status, prelim_verification_status, midterm_verification_status, finals_verification_status)
- `student_list` gained `student_type` column (enum: regular/transferee)
- `users` gained `last_activity` column for presence tracking
| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| title | varchar | NO | | | |
| content | text | NO | | | |
| status | tinyint | NO | | 1 | |
| archived | tinyint(1) | NO | | 0 | |
| category | varchar(50) | NO | | 'General' | |
| audience | varchar(50) | NO | | 'All Users' | |
| publish_date | date | YES | | NULL | |
| expiration_date | date | YES | | NULL | |
| source_type | varchar(50) | YES | | NULL | |
| source_id | int(32) | YES | | NULL | |
| posted_by | int | YES | | | FK → users.id |
| date_created | datetime | NO | | current_timestamp | |

**Indexes**: PRIMARY KEY (id), UNIQUE INDEX uq_announcements_source (source_type, source_id)
| name | text | NO | | | |
| description | text | YES | | NULL | |
| status | tinyint(1) | NO | | 1 | |
| delete_flag | tinyint(1) | NO | | 0 | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uk_position_name (name(255))

**Sample Data**:
- Registrar, Enrollment Coordinator, Academic Evaluator, Faculty, Student
| student_id | int(32) | NO | | | FK → student_list.id |
| requirement_type_id | int(32) | NO | | | FK → requirement_types.id |
| file_path | varchar(255) | YES | | NULL | |
| original_filename | varchar(255) | YES | | NULL | |
| status | enum | NO | | 'Not Submitted' | Not Submitted/Submitted/Under Review/Verified/Rejected/Needs Resubmission/Not Applicable |
| remarks | text | YES | | NULL | |
| submitted_at | datetime | YES | | NULL | |
| verified_by | int(32) | YES | | NULL | FK → users.id |
| verified_at | datetime | YES | | NULL | |
| uploaded_by | int(32) | YES | | NULL | |
| academic_year | varchar(255) | YES | | NULL | |
| semester | varchar(100) | YES | | NULL | |
| archived | tinyint(1) | NO | | 0 | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uq_student_requirement (student_id, requirement_type_id), Keys on status, requirement_type_id, archived

---

## Table: `user_notifications`

System notifications to users.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| user_id | int(32) | NO | | | FK → users.id |
| title | varchar(255) | NO | | | |
| message | text | NO | | | |
| type | enum | NO | | 'system' | grade_verification/grade_approval/grade_deadline/enrollment/add_drop/registration/system |
| is_read | tinyint(1) | NO | | 0 | |
| reference_id | int(32) | YES | | NULL | |
| date_created | datetime | NO | | current_timestamp | |

**Indexes**: PRIMARY KEY (id), KEY user_id (user_id)

---

## Table: `user_actions`

Audit trail of user actions.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| user_id | int(32) | NO | | | |
| role | varchar(100) | NO | | | |
| module | varchar(100) | NO | | | |
| action | varchar(100) | NO | | | |
| affected_record | varchar(255) | YES | | NULL | |
| remarks | text | YES | | NULL | |
| ip_address | varchar(45) | YES | | NULL | |
| date_created | datetime | NO | | current_timestamp | |

**Indexes**: PRIMARY KEY (id), Keys on user_id, module, date_created
Academic courses/programs.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| name | varchar | NO | | | Course name |
| description | text | YES | | NULL | |
| status | tinyint | NO | | 1 | |
| delete_flag | int | NO | | 0 | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `acad_info`

Current active academic year and semester (singleton).

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| school_year | varchar | NO | | | e.g., '2025-2026' |
| semester | varchar | NO | | | e.g., 'First Semester' |

**Indexes**: PRIMARY KEY (id)

---

## Table: `academic_year_personnel`

Staff assignments per academic year/semester.

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int(32) | NO | PRI | | AUTO_INCREMENT |
| academic_year | varchar(255) | NO | | | |
| semester | varchar(255) | NO | | | |
| enrollment_coordinator_id | int(32) | YES | | NULL | FK → users.id |
| enrollment_coordinator_designation | varchar(255) | YES | | 'Enrollment Coordinator' | |
| records_staff_id | int(32) | YES | | NULL | FK → users.id |
| records_staff_designation | varchar(255) | YES | | 'Records Staff' | |
| scholarship_coordinator_id | int(32) | YES | | NULL | FK → users.id |
| scholarship_coordinator_designation | varchar(255) | YES | | 'Scholarship Coordinator' | |
| date_assigned | datetime | NO | | current_timestamp | |

**Indexes**: PRIMARY KEY (id), UNIQUE KEY uk_acad_year_sem (academic_year, semester), Keys on enrollment_coordinator_id, records_staff_id, scholarship_coordinator_id
| prelim_submitted_by | int | YES | | | |
| midterm_submitted_by | int | YES | | | |
| finals_submitted_by | int | YES | | | |
| date_created | datetime | NO | | current_timestamp | |
| date_updated | datetime | YES | | NULL ON UPDATE | |

**Indexes**: PRIMARY KEY (id)

---

## Table: `subject_for_report`

Subject enrollment snapshots per student per period (for reporting).

| Column | Type | Null | Key | Default | Comment |
|--------|------|------|-----|---------|---------|
| id | int | NO | PRI | | |
| student_id | int | NO | | | |
| subject_code | int | NO | | | |
| academic_year | varchar | NO | | | |
| semester | varchar | NO | | | |
| year_level | varchar | NO | | | |
| student_type | enum | NO | | 'regular' | 'regular'/'transferee' |
| delete_flag | int | NO | | 0 | |

**Indexes**: PRIMARY KEY (id)