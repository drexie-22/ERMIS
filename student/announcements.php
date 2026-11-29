<?php
$student_list_id = (int)$_settings->userdata('student_list_id');
$today = date('Y-m-d');

$announcements = $conn->query("SELECT a.*, CONCAT(u.firstname,' ',u.lastname) as posted_by_name, u.type as posted_by_type
                               FROM `announcements` a
                               LEFT JOIN `users` u ON a.posted_by = u.id
                               WHERE a.status = 1
                                 AND a.archived = 0
                                 AND a.audience IN ('All Users', 'Students')
                                 AND (a.publish_date IS NULL OR a.publish_date <= '{$today}')
                                 AND (a.expiration_date IS NULL OR a.expiration_date >= '{$today}')
                               ORDER BY a.date_created DESC");
?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-bullhorn"></i> All Announcements</span>
    </div>
    <div class="sp-card-body">
        <?php if ($announcements && $announcements->num_rows > 0): ?>
            <ul class="sp-list-group">
                <?php while($a = $announcements->fetch_assoc()): ?>
                    <li class="sp-list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="font-weight-bold" style="font-size: 1.05rem;">
                                <i class="fas fa-bullhorn mr-2" style="color: #667eea;"></i>
                                <?= htmlspecialchars($a['title']) ?>
                                <span class="sp-badge sp-badge-primary ml-2"><?= htmlspecialchars($a['category']) ?></span>
                            </div>
                            <small class="text-muted"><?= date('M d, Y h:i A', strtotime($a['date_created'])) ?></small>
                        </div>
                        <p class="mb-1 mt-1" style="color: #495057; font-size: 0.9rem; line-height: 1.5;"><?= nl2br(htmlspecialchars($a['content'])) ?></p>
                        <small class="text-muted">
                            <i class="fas fa-user mr-1"></i>
                            Posted by: <?= htmlspecialchars($a['posted_by_name'] ?? 'System') ?>
                            <?php
                                $type_map = [1 => 'Registrar', 2 => 'Enrollment Coordinator', 3 => 'Academic Evaluator', 4 => 'Faculty'];
                                $type_label = $type_map[$a['posted_by_type']] ?? '';
                                if ($type_label) echo " <span class='sp-badge sp-badge-secondary'>{$type_label}</span>";
                            ?>
                        </small>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted text-center py-3 mb-0">No announcements at the moment.</p>
        <?php endif; ?>
    </div>
</div>
