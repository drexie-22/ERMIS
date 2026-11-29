<?php
$student_list_id = (int)$_settings->userdata('student_list_id');
?>
<div class="sp-welcome-header">
    <h3>Welcome, <?= htmlspecialchars($student['firstname']) ?>!</h3>
    <p><i class="fas fa-id-card mr-1"></i> Student ID: <?= htmlspecialchars($student['student_id'] ?? 'N/A') ?> |
       <i class="fas fa-book mr-1"></i> <?= htmlspecialchars($student['course'] ?? 'N/A') ?> |
       <i class="fas fa-layer-group mr-1"></i> <?= htmlspecialchars($student['year'] ?? 'N/A') ?></p>
    <p><i class="fas fa-calendar mr-1"></i> Academic Year: <?= htmlspecialchars($current_ay) ?> | <i class="fas fa-bookmark mr-1"></i> <?= htmlspecialchars($current_sem) ?></p>
</div>

<?php include __DIR__ . '/subjects.php'; ?>
<?php include __DIR__ . '/grades.php'; ?>
