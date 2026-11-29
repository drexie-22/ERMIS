<?php
require_once __DIR__ . '/_portal_data.php';
require_once __DIR__ . '/../classes/AcademicGwa.php';

$student_list_id = (int)$_settings->userdata('student_list_id');

// Get GWA (same logic as grades page)
$grades = $conn->query("SELECT sh.final_grade_1, s.unit
                        FROM `subjects_history` sh
						LEFT JOIN `subject_list` s ON sh.subject_code = s.id
						WHERE sh.student_id = '{$student_list_id}' AND sh.final_approval_status = 'approved'");
$gwa_accumulator = AcademicGwa::emptyAccumulator();
$passed_units = 0;
$failed_units = 0;
$total_subjects = 0;
if($grades){
    while($g = $grades->fetch_assoc()){
        $fg = floatval($g['final_grade_1'] ?? 0);
        $units = floatval($g['unit'] ?? 0);
        if(AcademicGwa::add($gwa_accumulator, $g['final_grade_1'] ?? null, $g['unit'] ?? null)){
            $total_subjects++;
			if($fg >= 75) $passed_units += $units;
			else $failed_units += $units;
        }
    }
}
$total_units = $gwa_accumulator['units'];
$gwa_value = AcademicGwa::value($gwa_accumulator);
$gwa = $gwa_value !== null ? number_format($gwa_value, 2, '.', '') : null;

// Academic standing
$standing = 'No academic record yet';
if($gwa !== null){
    if($gwa <= 1.5) $standing = "President's Lister";
    elseif($gwa <= 1.75) $standing = "Dean's Lister";
    elseif($gwa <= 2.0) $standing = "Good Standing";
    elseif($gwa <= 3.0) $standing = "Regular Standing";
    elseif($gwa <= 5.0) $standing = "Probationary";
    else $standing = "Dismissed";
}

$status_label = 'Active';
$status_badge = 'success';
if ((int)$student['status'] === 0) { $status_label = 'Pending Enrollment'; $status_badge = 'warning'; }
elseif ((int)$student['status'] === 2) { $status_label = 'Suspended'; $status_badge = 'danger'; }
elseif ((int)$student['status'] === 3) { $status_label = 'Graduated'; $status_badge = 'primary'; }
?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-award"></i> Academic Standing</span>
        <span class="sp-badge sp-badge-<?= $status_badge ?>" style="font-size: 0.85rem;"><?= $status_label ?></span>
    </div>
    <div class="sp-card-body">
        <div class="sp-info-grid">
            <div class="sp-info-item">
                <label>Student Status</label>
                <div class="sp-info-value"><?= $status_label ?></div>
            </div>
            <div class="sp-info-item">
                <label>Academic Standing</label>
                <div class="sp-info-value">
                    <span class="sp-badge sp-badge-<?= $gwa !== null && $gwa <= 3.0 ? 'success' : ($gwa !== null ? 'danger' : 'secondary') ?>">
                        <?= $standing ?>
                    </span>
                </div>
            </div>
            <div class="sp-info-item">
                <label>Current Course</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['course'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Year Level</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['year'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Academic Year</label>
                <div class="sp-info-value"><?= htmlspecialchars($current_ay) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Current Semester</label>
                <div class="sp-info-value"><?= htmlspecialchars($current_sem) ?></div>
            </div>
            <div class="sp-info-item">
                <label>General Weighted Average (GWA)</label>
                <div class="sp-info-value">
                    <?php if($gwa !== null): ?>
                        <strong style="font-size: 1.1rem;"><?= $gwa ?></strong>
                    <?php else: ?>
                        <span class="text-muted">No approved grades yet</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-chart-line"></i> Academic Summary</span>
    </div>
    <div class="sp-card-body">
        <div class="sp-dash-cards">
            <div class="sp-stat-card">
                <i class="fas fa-book sp-stat-icon" style="color: #17a2b8;"></i>
                <div class="sp-stat-number"><?= $total_subjects ?></div>
                <div class="sp-stat-label">Total Approved Subjects</div>
            </div>
            <div class="sp-stat-card success">
                <i class="fas fa-check-circle sp-stat-icon" style="color: #28a745;"></i>
                <div class="sp-stat-number"><?= $passed_units ?></div>
                <div class="sp-stat-label">Total Units Passed</div>
            </div>
            <div class="sp-stat-card danger">
                <i class="fas fa-times-circle sp-stat-icon" style="color: #dc3545;"></i>
                <div class="sp-stat-number"><?= $failed_units ?></div>
                <div class="sp-stat-label">Total Units Failed</div>
            </div>
            <div class="sp-stat-card">
                <i class="fas fa-calculator sp-stat-icon" style="color: #6f42c1;"></i>
                <div class="sp-stat-number"><?= $total_units ?></div>
                <div class="sp-stat-label">Total Units Taken</div>
            </div>
        </div>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-info-circle"></i> Remarks</span>
    </div>
    <div class="sp-card-body">
        <p class="mb-0"><?= !empty($student['remarks']) ? nl2br(htmlspecialchars($student['remarks'])) : '<span class="text-muted">No remarks on record.</span>' ?></p>
    </div>
</div>
