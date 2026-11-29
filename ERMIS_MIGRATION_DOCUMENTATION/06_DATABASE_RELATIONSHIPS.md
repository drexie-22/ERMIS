# 06. Database Relationships

## Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    users ||--o{ student_requirements : "verified_by"
    users ||--o{ user_actions : "user_id"
    users ||--o{ user_notifications : "user_id"
    users ||--o{ faculty_subject : "faculty_id"
    users ||--o{ faculty_student_subject : "faculty_id"
    users }o--|| student_list : "portal account (type 5)"
    users ||--o{ academic_year_personnel : "enrollment_coordinator_id"
    users ||--o{ academic_year_personnel : "records_staff_id"
    users ||--o{ academic_year_personnel : "scholarship_coordinator_id"

    student_list ||--o{ academic_history : "student_id"
    student_list ||--o{ subjects_history : "student_id"
    student_list ||--o{ subject_for_report : "student_id"
    student_list ||--o{ enrollment_requests : "student_id"
    student_list ||--o{ student_requirements : "student_id"
    student_list ||--o{ faculty_student_subject : "student_id"
    student_list ||--o{ student_progression : "student_id"
    student_list ||--o{ transfer_history : "student_id"

    course_list ||--o{ subject_list : "course_id"
    course_list ||--o{ year_level : "course_id"

    subject_list ||--o{ subjects_history : "subject_code"
    subject_list ||--o{ subject_for_report : "subject_code"
    subject_list ||--o{ faculty_subject : "subject_id"
    subject_list ||--o{ enrollment_request_subjects : "subject_code"
    subject_list ||--o{ faculty_student_subject : "subject_id"

    faculty_subject ||--o{ faculty_student_subject : "faculty_subject_id"


## Table Relationships Summary

### Core Relationships

| Parent Table | Parent Column | Child Table | Child Column | Relationship Type |
|-------------|--------------|-------------|--------------|-------------------|
| `users` | `id` | `student_requirements` | `verified_by` | 1:N (optional) |
| `users` | `id` | `user_actions` | `user_id` | 1:N |
| `users` | `id` | `user_notifications` | `user_id` | 1:N |
| `users` | `id` | `faculty_subject` | `faculty_id` | 1:N (type 4 only) |
| `users` | `id` | `faculty_student_subject` | `faculty_id` | 1:N |
| `users` | `id` | `academic_year_personnel` | `enrollment_coordinator_id` | 1:N (optional) |
| `users` | `id` | `academic_year_personnel` | `records_staff_id` | 1:N (optional) |
| `users` | `id` | `academic_year_personnel` | `scholarship_coordinator_id` | 1:N (optional) |
| `student_list` | `id` | `academic_history` | `student_id` | 1:N (CASCADE delete) |
| `student_list` | `id` | `subjects_history` | `student_id` | 1:N |
| `student_list` | `id` | `subject_for_report` | `student_id` | 1:N |
| `student_list` | `id` | `enrollment_requests` | `student_id` | 1:N |
| `student_list` | `id` | `student_requirements` | `student_id` | 1:N |
| `student_list` | `id` | `faculty_student_subject` | `student_id` | 1:N |
| `student_list` | `id` | `student_progression` | `student_id` | 1:N |
| `student_list` | `id` | `transfer_history` | `student_id` | 1:N |
| `course_list` | `id` | `subject_list` | `course_id` | 1:N |
| `course_list` | `id` | `year_level` | `course_id` | 1:N |
| `subject_list` | `id` | `subjects_history` | `subject_code` | 1:N |
| `subject_list` | `id` | `subject_for_report` | `subject_code` | 1:N |
| `subject_list` | `id` | `faculty_subject` | `subject_id` | 1:N |
| `subject_list` | `id` | `enrollment_request_subjects` | `subject_code` | 1:N |
| `subject_list` | `id` | `faculty_student_subject` | `subject_id` | 1:N |
| `faculty_subject` | `id` | `faculty_student_subject` | `faculty_subject_id` | 1:N |

### Key Entity Groups

#### 1. Student-Centric Group
```
student_list (1) ──┬── academic_history (N)
                   ├── subjects_history (N)
                   ├── subject_for_report (N)
                   ├── enrollment_requests (N)
                   ├── student_requirements (N)
                   ├── faculty_student_subject (N)
                   ├── student_progression (N)
                   └── transfer_history (N)
```

#### 2. Academic Structure Group
```
course_list (1) ──┬── subject_list (N)
                  └── year_level (N)

subject_list (1) ──┬── subjects_history (N)
                   ├── subject_for_report (N)
                   ├── faculty_subject (N)
                   ├── enrollment_request_subjects (N)
                   └── faculty_student_subject (N)
```

#### 3. User/Role Group
```
users (1) ──┬── student_requirements (N) [verified_by]
            ├── user_actions (N)
            ├── user_notifications (N)
            ├── faculty_subject (N)
            ├── faculty_student_subject (N)
            └── academic_year_personnel (N) [3 different FKs]
```

#### 4. Enrollment Workflow Group
```
enrollment_requests (1) ──┬── enrollment_request_subjects (N)

### Foreign Key Constraints

**Explicitly declared (INFORMATION_SCHEMA)**:
- `academic_history_ibfk_1`: `academic_history.student_id` → `student_list.id` ON DELETE CASCADE

**Implicitly enforced by application code** (no DB-level FK constraint):
- Most relationships are enforced in PHP code rather than database-level foreign keys
- `enrollment_requests.student_id` → `student_list.id`
- `subjects_history.student_id` → `student_list.id`
- `subjects_history.subject_code` → `subject_list.id`
- `student_requirements.student_id` → `student_list.id`
- `student_requirements.requirement_type_id` → `requirement_types.id`
- `faculty_subject.faculty_id` → `users.id`
- `faculty_subject.subject_id` → `subject_list.id`
- `enrollment_request_subjects.request_id` → `enrollment_requests.id`
- `enrollment_request_subjects.subject_code` → `subject_list.id`

### Enumerated / Status Values

#### `users.type`
| Value | Role |
|-------|------|
| 1 | Registrar |
| 2 | Enrollment Coordinator |
| 3 | Evaluator |
| 4 | Faculty |
| 5 | Student |

#### `users.status`
| Value | Meaning |
|-------|---------|
| 0 | Not verified |
| 1 | Verified / Active |

#### `student_list.status`
| Value | Meaning |
|-------|---------|
| 0 | New |
| 1 | Regular |
| 2 | Irregular |
| 3 | Returnee |
| 4 | Transferred In |
| 5 | Failed |
| 6 | Transferred Out |
| 7 | Drop out |
| 8 | Graduated |

#### `academic_history.status`
| Value | Meaning |
|-------|---------|
| 1 | New |
| 2 | Regular |
| 3 | Returnee |
| 4 | Transferee |

#### `academic_history.end_status`
| Value | Meaning |
|-------|---------|
| 0 | Pending |
| 1 | Completed |
| 2 | Dropout |
| 3 | Failed |
| 4 | Transferred-out |
| 5 | Graduated |

#### `enrollment_requests.status`
| Value | Meaning |
|-------|---------|
| Draft | Initial draft |
| Submitted | Submitted by student |
| Under Review | Being reviewed |
| Pending Evaluation | Awaiting evaluator (transferee) |
| Evaluation in Progress | Evaluator working on it |
| Evaluated | Evaluation complete |
| Forwarded to Enrollment Coordinator | Sent to EC for approval |
| Pending Approval | Awaiting final approval |
| Returned to Evaluator | Sent back for revision |
| Approved | Enrollment approved |
| Rejected | Enrollment rejected |

#### `subjects_history.verification_status` / `prelim_verification_status` / `midterm_verification_status` / `finals_verification_status`
| Value | Meaning |
|-------|---------|
| pending | Grade saved, not submitted |
| submitted | Submitted for verification |
| verified | Verified by registrar |
| approved | Officially approved |

#### `student_requirements.status`
| Value | Meaning |
|-------|---------|
| Not Submitted | Not yet submitted |
| Submitted | Submitted by student |
| Under Review | Being reviewed |
| Verified | Verified by staff |
| Rejected | Rejected |
| Needs Resubmission | Must resubmit |
| Not Applicable | Doesn't apply |

#### `grade_submission_deadlines.status`
| Value | Meaning |
|-------|---------|
| Upcoming | Before start date |
| Open | Between start and deadline |
| Closed | After deadline |

#### `student_progression.eligibility`
| Value | Meaning |
|-------|---------|
| eligible | Can be promoted |
| not_eligible | Cannot be promoted |
| already_processed | Already promoted |
| excluded | Excluded from promotion |
| final_year | In final year, no promotion |

#### `grade_submission_deadlines.grading_period`
| Value | Meaning |
|-------|---------|
| Prelim | Preliminary exam period |
| Midterm | Midterm exam period |
| Final | Final exam period |

### Important Queries

#### Current Academic Year/Semester
```sql
SELECT * FROM acad_info ORDER BY id DESC LIMIT 1
```

#### Student's Enrollment Status for Current Year
```sql
SELECT * FROM enrollment_requests 
WHERE student_id = ? AND academic_year = ? AND semester = ?
ORDER BY id DESC LIMIT 1
```

#### Grades Pending Verification
```sql
SELECT COALESCE(SUM((prelim_verification_status = 'submitted') + 
       (midterm_verification_status = 'submitted') + 
       (finals_verification_status = 'submitted')), 0) as cnt 
FROM subjects_history
```

#### Pending Enrollment Requests
```sql
SELECT COUNT(*) as cnt FROM enrollment_requests 
WHERE status IN ('Submitted','Under Review')
```

#### Student Academic History by Year
```sql
SELECT * FROM academic_history 
WHERE student_id = ? 
ORDER BY school_year, semester
```

#### Subjects Requiring Prerequisite Check
```sql
SELECT * FROM subject_list 
WHERE course_id = ? AND year_level = ? AND semester = ? AND status = 1
```
                          └── users (N) [reviewed_by]

faculty_subject (1) ──┬── faculty_student_subject (N)
```

#### 5. Requirements Group
```
requirement_types (1) ──┬── student_requirements (N)
```

#### 6. Grade Management Group
```
grade_submission_deadlines ── acad_info (academic_year, semester)
subjects_history ── users (final_approved_by)
```

### Junction Tables

| Junction Table | Purpose |
|---------------|---------|
| `enrollment_request_subjects` | Links enrollment requests to subjects (many-to-many with stage/status) |
| `faculty_subject` | Links faculty to subjects (many-to-many) |
| `faculty_student_subject` | Links faculty-student-subject triples (many-to-many-to-many) |
| `academic_year_personnel` | Links staff to academic years/semesters with designations |
| `enrollment_requests` | `id` | `enrollment_request_subjects` | `request_id` | 1:N |
| `requirement_types` | `id` | `student_requirements` | `requirement_type_id` | 1:N |
    enrollment_requests ||--o{ enrollment_request_subjects : "request_id"

    academic_year_personnel }o--|| users : "personnel assignments"

    requirement_types ||--o{ student_requirements : "requirement_type_id"

    grade_submission_deadlines }o--|| acad_info : "academic_year, semester"
```