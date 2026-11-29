<?php
$student_list_id = (int)$_settings->userdata('student_list_id');

// Get enrolled subjects (subject_for_report joined with subject_list and section_list)
$subjects = $conn->query("SELECT sfr.*, s.code, s.title, s.unit, s.prerequisite,
                                  
                                  fsub.faculty_id, CONCAT(u.firstname,' ',u.lastname) as instructor_name
                           FROM `subject_for_report` sfr
                           LEFT JOIN `subject_list` s ON sfr.subject_code = s.id
                           
                           LEFT JOIN `faculty_student_subject` fsub ON fsub.student_id=sfr.student_id AND fsub.subject_id=sfr.subject_code AND fsub.academic_year=sfr.academic_year AND fsub.semester=sfr.semester
                           LEFT JOIN `users` u ON fsub.faculty_id = u.id
                           WHERE sfr.student_id = '{$student_list_id}'
                           ORDER BY sfr.academic_year DESC, sfr.semester DESC, s.code ASC");
?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-book"></i> My Currently Enrolled Subjects</span>
    </div>
    <div class="sp-card-body">
        <?php if ($subjects && $subjects->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="sp-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Subject Name</th>
                            <th>Units</th>
                            
                            <th>Semester</th>
                            <th>Academic Year</th>
                            <th>Instructor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($subj = $subjects->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($subj['code'] ?? 'N/A') ?></strong></td>
                            <td><?= htmlspecialchars($subj['title'] ?? 'N/A') ?></td>
                            <td class="text-center"><?= $subj['unit'] ?? 0 ?></td>
                            
                            <td><?= htmlspecialchars($subj['semester'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($subj['academic_year'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($subj['instructor_name'] ?? 'TBA') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted text-center py-3 mb-0">You have no enrolled subjects yet. Complete your enrollment to see subjects here.</p>
        <?php endif; ?>
    </div>
</div>
