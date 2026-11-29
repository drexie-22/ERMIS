<?php
require_once __DIR__ . '/_portal_data.php';
require_once __DIR__ . '/../classes/EnrollmentWorkflow.php';

$student_list_id = (int)$_settings->userdata('student_list_id');

$enrollment_requests = $conn->query("SELECT er.*, u.username as portal_username, CONCAT(rv.firstname,' ',rv.lastname) as reviewer_name FROM `enrollment_requests` er LEFT JOIN `users` u ON u.student_list_id = er.student_id AND u.type = 5 LEFT JOIN `users` rv ON er.reviewed_by = rv.id WHERE er.student_id = '{$student_list_id}' ORDER BY er.date_created DESC");
?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-info-circle"></i> Current Academic Information</span>
    </div>
    <div class="sp-card-body">
        <div class="sp-info-grid">
            <div class="sp-info-item">
                <label>Academic Year</label>
                <div class="sp-info-value"><?= htmlspecialchars($current_ay) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Semester</label>
                <div class="sp-info-value"><?= htmlspecialchars($current_sem) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Course</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['course'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Year Level</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['year'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Overall Status</label>
                <div class="sp-info-value">
                    <span class="sp-badge sp-badge-<?php
                        echo EnrollmentWorkflow::statusColor($enrollment_status);
                    ?>"><?= htmlspecialchars(EnrollmentWorkflow::studentLabel($student['student_type'] ?? 'regular', $enrollment_status)) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-clipboard-list"></i> My Enrollment Applications</span>
        <a href="?page=enrollment_form" class="sp-btn sp-btn-primary sp-btn-sm"><i class="fas fa-plus mr-1"></i>New Enrollment</a>
    </div>
    <div class="sp-card-body">
        <?php if ($enrollment_requests && $enrollment_requests->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="sp-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Student Type</th>
                            <th>Units</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($req = $enrollment_requests->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($req['date_created'])) ?></td>
                            <td><?= htmlspecialchars($req['academic_year']) ?></td>
                            <td><?= htmlspecialchars($req['semester']) ?></td>
                            <td><?= ucfirst(htmlspecialchars($req['student_type'] ?? 'regular')) ?></td>
                            <td><?= $req['total_units'] ?></td>
                            <td>
                                <span class="sp-badge sp-badge-<?= EnrollmentWorkflow::statusColor($req['status']) ?>"><?= htmlspecialchars(EnrollmentWorkflow::studentLabel($req['student_type'] ?? 'regular',$req['status'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($req['reviewer_name'] ?? '—') ?></td>
                            <td>
                                <?php if(in_array($req['status'],array('Evaluated','Forwarded to Enrollment Coordinator','Pending Approval','Approved'),true)): ?><a href="<?= base_url ?>student/evaluation_print.php?request_id=<?= $req['id'] ?>" target="_blank" class="sp-btn sp-btn-default sp-btn-sm">
                                    <i class="fas fa-print"></i> View
                                </a><?php else: ?><span class="text-muted">Tracking only</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php if(!empty($req['remarks'])): ?>
                        <tr>
                            <td colspan="8" style="background: #f8f9fa; font-size: 0.85rem;">
                                <strong>Remarks:</strong> <?= nl2br(htmlspecialchars($req['remarks'])) ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted text-center py-3 mb-0">You have no enrollment applications yet.</p>
            <div class="text-center mt-3">
                <a href="?page=enrollment_form" class="sp-btn sp-btn-primary"><i class="fas fa-plus mr-1"></i>Submit Enrollment Application</a>
            </div>
        <?php endif; ?>
    </div>
</div>
