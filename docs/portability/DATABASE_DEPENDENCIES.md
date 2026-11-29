# Database dependency inventory

Static evidence from application queries and bundled SQL. Live schema comparison was blocked by connection refusal. CREATE definitions are historical variants, not a migration order. Column lists below combine those variants; subsequent ALTER statements also matter. Dynamic SQL and aliases require runtime validation.

## acad_info

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `school_year`, `semester`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/deadline/manage_deadline.php`, `admin/enrollment/statistics.php`, `admin/grade/manage_grade.php`, `admin/grade/update_grade.php`, `admin/home.php`, `admin/info/manage_acad_info.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/student_profile.php`, `admin/section/enter_students.php`, `admin/section/view_section.php`, `classes/EnrollmentStatisticsReport.php`, `classes/FacultySubjectStudents.php`, `classes/Login.php`, `classes/Master.php`, `student/apply_enrollment.php`, `student/_portal_data.php`.

## academic_history

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `dor`, `course`, `semester`, `year`, `school_year`, `status`, `end_status`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `student_id` (`student_id`), ``
- `` CONSTRAINT `academic_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ``

Callers: `admin/evaluate/eval_history.php`, `admin/evaluate/eval_student.php`, `admin/evaluate/manage_eval.php`, `admin/grade/student_selection1.php`, `admin/grade/year_selection1.php`, `admin/inc/navigation.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/report/student_profile.php`, `admin/students/manage_academic.php`, `admin/students/studentpercourse.php`, `admin/students/studentPerEntry.php`, `admin/students/studentperyear.php`, `admin/students/view_student.php`, `classes/Ajax.php`, `classes/EvaluationFormData.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `classes/StudentRequirements.php`, `student/requirements.php`.

## academic_year_personnel

Sources: `database/migration_updates.sql`.

Columns (definition union): `id`, `academic_year`, `semester`, `enrollment_coordinator_id`, `enrollment_coordinator_designation`, `records_staff_id`, `records_staff_designation`, `scholarship_coordinator_id`, `scholarship_coordinator_designation`, `date_assigned`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uk_acad_year_sem` (`academic_year`, `semester`), ``
- `` KEY `enrollment_coordinator_id` (`enrollment_coordinator_id`), ``
- `` KEY `records_staff_id` (`records_staff_id`), ``
- `` KEY `scholarship_coordinator_id` (`scholarship_coordinator_id`) ``

Callers: `admin/info/manage_acad_info.php`, `admin/report/report_data.php`, `classes/EnrollmentStatisticsReport.php`, `classes/Master.php`.

## announcements

Sources: `database/sis_db.sql`.

Columns (definition union): `id`, `title`, `content`, `posted_by`, `status`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), KEY `posted_by` (`posted_by`) ``

Callers: `admin/announcements/index.php`, `admin/announcements/manage_announcement.php`, `admin/announcements/view.php`, `admin/announcements/view_announcement.php`, `admin/requirements/manage_type.php`, `classes/Master.php`, `student/announcements.php`.

## course_list

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/classroom/index.php`, `admin/classroom/manage_classroom.php`, `admin/classroom/new_manage_classroom.php`, `admin/classroom/view_classroom.php`, `admin/courses/index.php`, `admin/courses/manage_course.php`, `admin/courses/view_course.php`, `admin/emergency_add_subject.php`, `admin/enrollment/review.php`, `admin/enrollment/statistics.php`, `admin/evaluate/enrollment_review.php`, `admin/evaluate/transferee_grades.php`, `admin/faculty/index.php`, `admin/faculty/manage_subject.php`, `admin/faculty/view_faculty.php`, `admin/grade/for_verification.php`, `admin/grade/student_selection.php`, `admin/grade/student_selection1.php`, `admin/grade/year_selection.php`, `admin/grade/year_selection1.php`, `admin/home.php`, `admin/inc/navigation.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/report/student_profile.php`, `admin/section/enter_students.php`, `admin/section/index.php`, `admin/section/manage_section.php`, `admin/section/view_section.php`, `admin/students/edit_subject_for_report.php`, `admin/students/manage_academic.php`, `admin/students/manage_student.php`, `admin/students/manage_subject_history.php`, `admin/students/studentpercourse.php`, `admin/students/studentperyear.php`, `admin/students/view_student.php`, `admin/subjects/index.php`, `admin/subjects/manage_subjects.php`, `admin/subjects/subjectpercourse.php`, `admin/subjects/view_subjects.php`, `admin/tvet_courses/index.php`, `admin/year/index.php`, `admin/year/manage_year.php`, `admin/year/view_year.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/EvaluationFormData.php`, `classes/FacultySubjectStudents.php`, `classes/Login.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `student/add_drop.php`, `student/apply_enrollment.php`.

## credited_units

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `subject_id`, `final_grade`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/evaluate/eval_history.php`, `admin/evaluate/transferee_grades.php`, `admin/evaluate/view_credited.php`, `admin/evaluation_history/manage_credited_unit.php`, `classes/Master.php`, `classes/PrerequisiteService.php`.

## department_list

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/courses/index.php`, `admin/courses/manage_course.php`, `admin/departments/index.php`, `admin/departments/manage_department.php`, `admin/departments/view_department.php`, `admin/tvet_courses/index.php`, `classes/Master.php`.

## employee_list

Sources: `database/migration_updates.sql`.

Columns (definition union): `id`, `code`, `firstname`, `middlename`, `lastname`, `email`, `password`, `avatar`, `position`, `status`, `delete_flag`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/report/report_data.php`, `classes/Login.php`, `classes/Users.php`.

## enrollment_evaluation_events

Sources: `database/migration_enrollment_workflow.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `request_id`, `event_type`, `from_status`, `to_status`, `remarks`, `actor_id`, `date_created`.

Indexes / foreign keys (definition variants):

- `` date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), KEY idx_request_date (request_id,date_created) ``
- `` `actor_id` int(32) NOT NULL, `date_created` datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`), KEY `idx_request_date` (`request_id`,`date_created`) ``

Callers: `admin/evaluate/enrollment_review.php`, `classes/Ajax.php`, `student/evaluation_print.php`.

## enrollment_evaluation_subjects

Sources: `database/migration_enrollment_tables.sql`, `database/migration_enrollment_workflow.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `event_id`, `subject_id`, `date_created`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uq_evaluation_event_subject` (`event_id`, `subject_id`), ``
- `` KEY `idx_evaluation_snapshot_subject` (`subject_id`) ``
- `` PRIMARY KEY (id), ``
- `` UNIQUE KEY uq_evaluation_event_subject (event_id, subject_id), ``
- `` KEY idx_evaluation_snapshot_subject (subject_id), ``
- `` CONSTRAINT enrollment_evaluation_subjects_event_fk FOREIGN KEY (event_id) ``
- `` CONSTRAINT enrollment_evaluation_subjects_subject_fk FOREIGN KEY (subject_id) ``
- `` `date_created` datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uq_evaluation_event_subject` (`event_id`,`subject_id`), KEY `idx_evaluation_snapshot_subject` (`subject_id`), ``
- `` CONSTRAINT `enrollment_evaluation_subjects_event_fk` FOREIGN KEY (`event_id`) REFERENCES `enrollment_evaluation_events` (`id`) ON DELETE CASCADE, ``
- `` CONSTRAINT `enrollment_evaluation_subjects_subject_fk` FOREIGN KEY (`subject_id`) REFERENCES `subject_list` (`id`) ON DELETE RESTRICT ``

Callers: `classes/Ajax.php`.

## enrollment_request_subjects

Sources: `database/migration_enrollment_tables.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `request_id`, `subject_code`, `selection_stage`, `selection_status`, `selected_by`, `academic_year`, `semester`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uq_request_subject_stage` (`request_id`, `subject_code`, `selection_stage`), ``
- `` KEY `idx_request` (`request_id`), ``
- `` KEY `idx_subject` (`subject_code`) ``
- `` PRIMARY KEY (`id`), UNIQUE KEY `uq_request_subject_stage` (`request_id`,`subject_code`,`selection_stage`) ``

Callers: `admin/enrollment/review.php`, `admin/evaluate/enrollment_review.php`, `classes/Ajax.php`, `classes/Login.php`, `classes/Master.php`, `student/evaluation_print.php`.

## enrollment_requests

Sources: `database/migration_enrollment_tables.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `student_id`, `student_type`, `academic_year`, `semester`, `total_units`, `status`, `enrollment_source`, `remarks`, `reviewed_by`, `date_reviewed`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `idx_student_status` (`student_id`, `status`), ``
- `` KEY `idx_status` (`status`), ``
- `` KEY `idx_reviewed_by` (`reviewed_by`) ``
- `` PRIMARY KEY (`id`), KEY `idx_student_status` (`student_id`,`status`), KEY `idx_status` (`status`) ``

Callers: `admin/enrollment/index.php`, `admin/enrollment/review.php`, `admin/enrollment/statistics.php`, `admin/evaluate/enrollment.php`, `admin/evaluate/enrollment_review.php`, `admin/home.php`, `admin/report/report_data.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/EvaluationFormData.php`, `classes/FacultySubjectStudents.php`, `classes/Login.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `classes/StudentRequirements.php`, `student/add_drop.php`, `student/apply_enrollment.php`, `student/enrollment.php`, `student/evaluation_print.php`, `student/_portal_data.php`.

## ermis_migrations

Sources: `database/course_year_subject_assignments.sql`.

Columns (definition union): `name`, `applied_at`.

Indexes / foreign keys (definition variants):

- `` name varchar(100) NOT NULL PRIMARY KEY, ``

Callers: .

## faculty_student_subject

Sources: `database/course_year_subject_assignments.sql`.

Columns (definition union): `id`, `faculty_subject_id`, `faculty_id`, `student_id`, `subject_id`, `academic_year`, `semester`, `date_created`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (id), ``
- `` UNIQUE KEY student_subject_period (student_id,subject_id,academic_year,semester), ``
- `` KEY faculty_period (faculty_id,subject_id,academic_year,semester), ``
- `` KEY assignment (faculty_subject_id) ``

Callers: `admin/grade/manage_grade.php`, `admin/grade/update_grade.php`, `classes/FacultySubjectStudents.php`, `classes/Master.php`, `student/subjects.php`.

## faculty_subject

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `faculty_id`, `subject_id`, `section_id`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/faculty/index.php`, `admin/faculty/view_faculty.php`, `admin/grade/index.php`, `admin/grade/manage_grade.php`, `admin/grade/update_grade.php`, `classes/Ajax.php`, `classes/FacultySubjectStudents.php`, `classes/Master.php`.

## grade_level

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `grade`, `alt`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/inc/navigation.php`, `admin/students/manage_academic.php`, `admin/students/manage_student.php`.

## grade_submission_deadlines

Sources: `database/grade_submission_deadlines.sql`.

Columns (definition union): `id`, `academic_year`, `semester`, `grading_period`, `start_date`, `deadline`, `status`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uk_deadline_ay_sem_period` (`academic_year`, `semester`, `grading_period`) ``

Callers: `admin/deadline/index.php`, `admin/deadline/manage_deadline.php`, `admin/grade/update_grade.php`, `admin/home.php`, `classes/Ajax.php`, `classes/Master.php`.

## grading_restriction

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/migration_updates.sql`.

Columns (definition union): `id`, `prelim`, `midterm`, `final`, `finalgrade`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/grade/update_grade.php`, `admin/home.php`, `admin/info/manage_grade_act.php`, `classes/Ajax.php`, `classes/Master.php`.

## position_list

Sources: `database/migration_updates.sql`.

Columns (definition union): `id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/user/manage_position.php`, `admin/user/position.php`.

## requirement_types

Sources: `database/registrar_modules.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `name`, `description`, `applicable_student_type`, `is_required`, `academic_year_id`, `semester`, `archived`, `deadline`, `status`, `delete_flag`, `created_by`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `idx_requirement_types_status` (`status`, `delete_flag`), ``
- `` KEY `idx_requirement_types_student_type` (`applicable_student_type`) ``
- `` PRIMARY KEY (`id`), KEY `idx_requirement_types_status` (`status`,`delete_flag`), KEY `idx_requirement_types_student_type` (`applicable_student_type`) ``

Callers: `admin/evaluate/enrollment_review.php`, `admin/requirements/index.php`, `admin/requirements/manage_submission.php`, `admin/requirements/manage_type.php`, `classes/Master.php`, `classes/StudentRequirements.php`, `student/requirements.php`.

## school_info

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `school_name`, `address`, `telephone_number`, `cp_number`, `email_ad`, `institution_code`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/report/report_export.php`, `admin/report/student_profile.php`.

## section_list

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `course_id`, `year_id`, `section_name`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/classroom/index.php`, `admin/classroom/view_classroom.php`, `admin/faculty/index.php`, `admin/faculty/manage_subject.php`, `admin/faculty/view_faculty.php`, `admin/report/report_data.php`, `admin/section/enter_students.php`, `admin/section/index.php`, `admin/section/manage_section.php`, `admin/section/view_section.php`, `classes/Ajax.php`, `classes/Master.php`.

## semester

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `semester`, `alt`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/info/manage_acad_info.php`, `classes/Login.php`, `classes/Master.php`.

## student_list

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `firstname`, `middlename`, `lastname`, `course`, `year`, `section_id`, `gender`, `civil_status`, `nationality`, `religion`, `email`, `fb_name`, `contact`, `birthplace`, `present_address`, `permanent_address`, `dob`, `admission_cred`, `nstp_number`, `elem_name`, `elem_address`, `elem_year`, `strand_name`, `hs_name`, `hs_address`, `hs_year`, `shs_name`, `shs_address`, `shs_year`, `vocational_name`, `vocational_address`, `vocational_year`, `college_name`, `college_address`, `college_year`, `course_name`, `father_name`, `father_occupation`, `father_number`, `mother_name`, `mother_occupation`, `mother_number`, `guardian_name`, `guardian_occupation`, `guardian_number`, `preferred_contact`, `status`, `remarks`, `delete_flag`, `date_created`, `date_updated`, `student_type`, `father_address`, `mother_address`, `guardian_address`, `guardian_relationship`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `student_list_ibfk_1` (`section_id`), ``
- `` CONSTRAINT `student_list_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `section_list` (`id`) ON DELETE SET NULL ON UPDATE CASCADE ``

Callers: `admin/classroom/manage_classroom.php`, `admin/classroom/new_manage_classroom.php`, `admin/classroom/view_classroom.php`, `admin/emergency_add_subject.php`, `admin/enrollment/index.php`, `admin/enrollment/review.php`, `admin/enrollment/statistics.php`, `admin/evaluate/enrollment.php`, `admin/evaluate/enrollment_review.php`, `admin/evaluate/eval_history.php`, `admin/evaluate/eval_student.php`, `admin/evaluate/manage_eval.php`, `admin/evaluate/student_credentials.php`, `admin/evaluate/transferee_grades.php`, `admin/grade/admin_grade.php`, `admin/grade/for_verification.php`, `admin/grade/manage_grade.php`, `admin/grade/student_selection.php`, `admin/grade/student_selection1.php`, `admin/grade/update_grade.php`, `admin/grade/year_selection1.php`, `admin/home.php`, `admin/report/enrollment_remarks.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/report/student_profile.php`, `admin/requirements/download.php`, `admin/requirements/index.php`, `admin/requirements/manage_submission.php`, `admin/section/view_section.php`, `admin/students/edit_subject_for_report.php`, `admin/students/index.php`, `admin/students/manage_academic.php`, `admin/students/manage_student.php`, `admin/students/manage_subject_history.php`, `admin/students/studentPerEntry.php`, `admin/students/studentperyear.php`, `admin/students/update_status.php`, `admin/students/view_student.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/EvaluationFormData.php`, `classes/FacultySubjectStudents.php`, `classes/Login.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `classes/StudentRequirements.php`, `student/apply_enrollment.php`, `student/evaluation_print.php`, `student/profile.php`, `student/_portal_data.php`.

## student_notifications

Sources: `database/migration_enrollment_tables.sql`.

Columns (definition union): `id`, `student_id`, `title`, `message`, `type`, `reference_id`, `is_read`, `date_created`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `idx_student` (`student_id`), ``
- `` KEY `idx_is_read` (`is_read`) ``

Callers: `ajax/student_notifications.php`, `classes/Ajax.php`, `classes/Login.php`, `student/add_drop.php`.

## student_progression

Sources: `database/sis_db.sql`, `database/student_progression.sql`.

Columns (definition union): `id`, `student_id`, `academic_year`, `semester`, `course`, `from_year_level`, `to_year_level`, `eligibility`, `reasons`, `failed_subjects`, `prereq_violations`, `processed`, `date_processed`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uk_student_progression` (`student_id`,`academic_year`), ``
- `` KEY `idx_prog_acad_year` (`academic_year`,`eligibility`,`processed`) ``

Callers: `admin/report/report_data.php`, `classes/Ajax.php`, `classes/Master.php`.

## student_requirements

Sources: `database/registrar_modules.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `student_id`, `requirement_type_id`, `file_path`, `original_filename`, `status`, `remarks`, `submitted_at`, `verified_by`, `verified_at`, `uploaded_by`, `academic_year`, `semester`, `date_created`, `date_updated`, `archived`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uq_student_requirement` (`student_id`, `requirement_type_id`), ``
- `` KEY `idx_student_requirements_status` (`status`), ``
- `` KEY `idx_student_requirements_type` (`requirement_type_id`) ``
- `` PRIMARY KEY (`id`), UNIQUE KEY `uq_student_requirement` (`student_id`,`requirement_type_id`), ``
- `` KEY `idx_student_requirements_status` (`status`), KEY `idx_student_requirements_type` (`requirement_type_id`), ``
- `` KEY `idx_student_requirements_archived` (`archived`) ``

Callers: `admin/evaluate/enrollment_review.php`, `admin/requirements/download.php`, `admin/requirements/index.php`, `admin/requirements/manage_submission.php`, `classes/Master.php`, `classes/StudentRequirements.php`, `student/requirements.php`.

## student_section_assignments

Sources: `database/migrations/ermis_portability_fix.sql`, `database/section_assignment_workflow.sql`.

Columns (definition union): `id`, `student_id`, `section_id`, `academic_year`, `semester`, `assigned_by`, `date_created`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` UNIQUE KEY `uk_student_section_period` (`student_id`, `academic_year`, `semester`), ``
- `` KEY `idx_section_assignment_period` (`section_id`, `academic_year`, `semester`), ``
- `` KEY `idx_section_assignment_staff` (`assigned_by`), ``
- `` CONSTRAINT `student_section_assignments_student_fk` ``
- `` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE, ``
- `` CONSTRAINT `student_section_assignments_section_fk` ``
- `` FOREIGN KEY (`section_id`) REFERENCES `section_list` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE, ``
- `` CONSTRAINT `student_section_assignments_staff_fk` ``
- `` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE ``

Callers: `admin/section/view_section.php`, `classes/Master.php`.

## student_subject_history

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `subject_code`, `descriptive_title`, `final_grades`, `units`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `student_subject_history_ibfk_1` (`student_id`), ``
- `` CONSTRAINT `student_subject_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ``

Callers: `admin/evaluate/eval_history.php`, `admin/evaluate/manage_record.php`, `admin/evaluate/view_record.php`, `admin/evaluation_history/manage_evaluation_history.php`.

## sub_course

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `course_id`, `name`, `description`, `status`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/tvet_courses/index.php`, `admin/tvet_courses/manage_sub_course.php`, `admin/tvet_courses/view_sub_course.php`.

## subject_for_report

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `subject_code`, `semester`, `year_level`, `academic_year`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `subject_for_report_ibfk_1` (`student_id`), ``
- `` CONSTRAINT `subject_for_report_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ``

Callers: `admin/grade/for_verification.php`, `admin/grade/manage_grade.php`, `admin/report/report_data.php`, `admin/students/edit_subject_for_report.php`, `admin/students/manage_subject_history.php`, `admin/students/view_student.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/FacultySubjectStudents.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `student/add_drop.php`, `student/subjects.php`.

## subject_list

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `code`, `title`, `unit`, `prerequisite`, `course_id`, `year_level`, `semester`, `status`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/classroom/view_classroom.php`, `admin/emergency_add_subject.php`, `admin/enrollment/review.php`, `admin/evaluate/enrollment_review.php`, `admin/evaluate/eval_history.php`, `admin/evaluate/eval_student.php`, `admin/evaluate/manage_eval.php`, `admin/evaluate/transferee_grades.php`, `admin/evaluate/view_credited.php`, `admin/evaluation_history/manage_credited_unit.php`, `admin/faculty/index.php`, `admin/faculty/manage_subject.php`, `admin/faculty/view_faculty.php`, `admin/grade/admin_grade.php`, `admin/grade/for_verification.php`, `admin/grade/index.php`, `admin/grade/manage_grade.php`, `admin/grade/update_grade.php`, `admin/grade/year_selection.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/students/edit_subject_for_report.php`, `admin/students/manage_subject_history.php`, `admin/students/view_student.php`, `admin/subjects/index.php`, `admin/subjects/manage_subjects.php`, `admin/subjects/subjectpercourse.php`, `admin/subjects/view_subjects.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/EvaluationFormData.php`, `classes/FacultySubjectStudents.php`, `classes/Login.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `student/academic_status.php`, `student/add_drop.php`, `student/evaluation_print.php`, `student/grades.php`, `student/subjects.php`.

## subjects_history

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `subject_code`, `prelim_grade`, `midterm_grade`, `initial_grade`, `final_grade_1`, `final_grade_2`, `reenroll_1`, `reenroll_2`, `reenroll_3`, `reenroll_4`, `semester`, `year_level`, `academic_year`, `input_semester`, `input_academic_year`, `completion_1`, `completion_2`, `remarks`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `subjects_history_ibfk_1` (`student_id`), ``
- `` CONSTRAINT `subjects_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ``

Callers: `admin/emergency_add_subject.php`, `admin/evaluate/eval_history.php`, `admin/evaluate/eval_student.php`, `admin/evaluate/manage_eval.php`, `admin/evaluate/view_credited.php`, `admin/evaluation_history/manage_credited_unit.php`, `admin/grade/admin_grade.php`, `admin/grade/for_verification.php`, `admin/grade/manage_grade.php`, `admin/grade/student_selection.php`, `admin/grade/update_grade.php`, `admin/grade/year_selection.php`, `admin/home.php`, `admin/inc/navigation.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `classes/Ajax.php`, `classes/EvaluationFormData.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `student/academic_status.php`, `student/grades.php`.

## system_info

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `meta_field`, `meta_value`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `classes/SystemSettings.php`.

## transfer_history

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `student_id`, `previous_school`, `previous_course`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/evaluate/eval_history.php`, `admin/evaluation_history/manage_transfer_history.php`.

## user_actions

Sources: `database/ermis_enhancements.sql`, `database/sis_db.sql`.

Columns (definition union): `id`, `user_id`, `role`, `module`, `action`, `affected_record`, `remarks`, `ip_address`, `date_created`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `user_id` (`user_id`), ``
- `` KEY `module` (`module`), ``
- `` KEY `date_created` (`date_created`) ``
- `` PRIMARY KEY (`id`), KEY `user_id` (`user_id`), KEY `module` (`module`), KEY `date_created` (`date_created`) ``

Callers: `admin/activity_logs/index.php`, `admin/home.php`, `classes/Login.php`, `classes/Master.php`.

## user_notifications

Sources: `database/user_notifications.sql`.

Columns (definition union): `id`, `user_id`, `title`, `message`, `type`, `is_read`, `reference_id`, `date_created`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`), ``
- `` KEY `user_id` (`user_id`) ``

Callers: `admin/inc/topBarNav.php`, `admin/notifications/index.php`, `classes/Ajax.php`, `classes/SystemSettings.php`, `student/add_drop.php`.

## users

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `firstname`, `middlename`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `status`, `date_added`, `date_updated`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/activity_logs/index.php`, `admin/announcements/index.php`, `admin/announcements/view.php`, `admin/announcements/view_announcement.php`, `admin/enrollment/review.php`, `admin/evaluate/enrollment_review.php`, `admin/faculty/index.php`, `admin/faculty/view_faculty.php`, `admin/grade/for_verification.php`, `admin/home.php`, `admin/info/manage_acad_info.php`, `admin/report/enrollment_report_backup.php`, `admin/report/promotional_report_backup.php`, `admin/report/report_data.php`, `admin/report/report_export.php`, `admin/requirements/download.php`, `admin/requirements/index.php`, `admin/user/index.php`, `admin/user/list.php`, `admin/user/manage_user.php`, `classes/Ajax.php`, `classes/EnrollmentStatisticsReport.php`, `classes/Login.php`, `classes/Master.php`, `classes/Users.php`, `student/add_drop.php`, `student/announcements.php`, `student/enrollment.php`, `student/evaluation_print.php`, `student/grades.php`, `student/requirements.php`, `student/settings.php`, `student/subjects.php`.

## year_level

Sources: `database/backup_2025-04-26_02-18-41.sql`, `database/sis_db.sql`, `database/sis_db1.sql`, `database/sis_db_registrars.sql`.

Columns (definition union): `id`, `year`, `alt`, `delete_flag`.

Indexes / foreign keys (definition variants):

- `` PRIMARY KEY (`id`) ``

Callers: `admin/classroom/index.php`, `admin/classroom/view_classroom.php`, `admin/enrollment/statistics.php`, `admin/evaluate/eval_student.php`, `admin/faculty/index.php`, `admin/faculty/manage_subject.php`, `admin/faculty/view_faculty.php`, `admin/grade/for_verification.php`, `admin/inc/navigation.php`, `admin/section/enter_students.php`, `admin/section/index.php`, `admin/section/manage_section.php`, `admin/section/view_section.php`, `admin/students/edit_subject_for_report.php`, `admin/students/manage_academic.php`, `admin/students/manage_student.php`, `admin/students/manage_subject_history.php`, `admin/subjects/manage_subjects.php`, `admin/year/index.php`, `admin/year/manage_year.php`, `admin/year/view_year.php`, `classes/EnrollmentStatisticsReport.php`, `classes/EvaluationFormData.php`, `classes/Login.php`, `classes/Master.php`, `classes/PrerequisiteService.php`, `student/apply_enrollment.php`.

## Unresolved legacy tables

`price_list`, `category_list`, and `student_registrations` occur in source but have no bundled CREATE definition. Do not fabricate these tables. Inspect their callers and the working database before enabling those paths.

## Views, triggers, routines

No CREATE VIEW/TRIGGER/PROCEDURE/FUNCTION declarations were identified in bundled SQL. Live objects are NOT AUTOMATICALLY VERIFIED.
