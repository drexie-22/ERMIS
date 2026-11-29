<?php
require_once __DIR__ . '/../classes/AcademicGwa.php';

$student_list_id = (int)$_settings->userdata('student_list_id');

// Only officially released final grades are visible in the Student Portal.
$grades = $conn->query("SELECT sh.*, s.code, s.title, s.unit, CONCAT(rv.firstname,' ',rv.lastname) as verified_by_name
                        FROM `subjects_history` sh
						LEFT JOIN `subject_list` s ON sh.subject_code = s.id
						LEFT JOIN `users` rv ON sh.final_approved_by = rv.id
						WHERE sh.student_id = '{$student_list_id}' AND sh.final_approval_status = 'approved'
                        ORDER BY sh.academic_year DESC, sh.semester DESC, s.code ASC");

// Group grades by academic year + semester
$grouped = [];
if ($grades && $grades->num_rows > 0) {
    while ($g = $grades->fetch_assoc()) {
        $key = ($g['academic_year'] ?? 'N/A') . ' | ' . ($g['semester'] ?? 'N/A');
        $grouped[$key][] = $g;
    }
}

// Compute overall GWA
$gwa = null;
$gwa_accumulator = AcademicGwa::emptyAccumulator();
foreach($grouped as $rows){
    foreach($rows as $r){
        AcademicGwa::add($gwa_accumulator, $r['final_grade_1'] ?? null, $r['unit'] ?? null, $r['final_approval_status'] ?? 'pending');
    }
}
$gwa_value = AcademicGwa::value($gwa_accumulator);
$gwa = $gwa_value !== null ? number_format($gwa_value, 2, '.', '') : null;
?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-chart-bar"></i> My Approved Grades</span>
        <?php if($gwa !== null): ?>
        <span class="sp-badge sp-badge-primary" style="font-size: 0.85rem;">GWA: <?= $gwa ?></span>
        <?php endif; ?>
    </div>
    <div class="sp-card-body">
        <?php if (empty($grouped)): ?>
            <p class="text-muted text-center py-3 mb-0">No approved grades yet. Grades are visible after the Registrar verifies and approves them.</p>
        <?php else: ?>
            <?php foreach($grouped as $period => $rows): ?>
                <h6 class="mt-3 mb-2" style="color: #495057; font-weight: 600;">
                    <i class="fas fa-calendar-alt mr-1"></i><?= htmlspecialchars($period) ?>
                </h6>
                <div style="overflow-x: auto;">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Subject Name</th>
                                <th class="text-center">Units</th>
                                <th class="text-center">Prelim</th>
                                <th class="text-center">Midterm</th>
                                <th class="text-center">Final</th>
                                <th class="text-center">Final Grade</th>
                                <th class="text-center">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($rows as $r): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r['code'] ?? 'N/A') ?></strong></td>
                                <td><?= htmlspecialchars($r['title'] ?? 'N/A') ?></td>
                                <td class="text-center"><?= $r['unit'] ?? 0 ?></td>
                                <td class="text-center"><?= htmlspecialchars($r['prelim_grade'] ?? '—') ?></td>
                                <td class="text-center"><?= htmlspecialchars($r['midterm_grade'] ?? '—') ?></td>
								<td class="text-center"><?= htmlspecialchars($r['initial_grade'] ?? '—') ?></td>
                                <td class="text-center"><strong><?= htmlspecialchars($r['final_grade_1'] ?? '—') ?></strong></td>
                                <td class="text-center">
                                    <?php
										$fg = floatval($r['final_grade_1'] ?? 0);
										if($fg > 0){
											if($fg >= 75) echo '<span class="sp-badge sp-badge-success">Passed</span>';
											else echo '<span class="sp-badge sp-badge-danger">Failed</span>';
                                        } else {
                                            echo '<span class="sp-badge sp-badge-secondary">—</span>';
                                        }
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
