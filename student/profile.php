<?php
$student_list_id = (int)$_settings->userdata('student_list_id');
$student = $conn->query("SELECT st.*, CONCAT(st.lastname, ', ', st.firstname) as full_name, CONCAT(st.firstname, ' ', st.lastname) as display_name FROM `student_list` st WHERE st.id = '{$student_list_id}'")->fetch_assoc();

?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-user"></i> Personal Information</span>
    </div>
    <div class="sp-card-body">
        <div class="sp-info-grid">
            <div class="sp-info-item">
                <label>Student ID</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['student_id'] ?? 'Not yet assigned') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Full Name</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['display_name']) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Date of Birth</label>
                <div class="sp-info-value"><?= $student['dob'] ? date('M d, Y', strtotime($student['dob'])) : 'N/A' ?></div>
            </div>
            <div class="sp-info-item">
                <label>Sex</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['gender'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Civil Status</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['civil_status'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Nationality</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['nationality'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Religion</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['religion'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Birthplace</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['birthplace'] ?? 'N/A') ?></div>
            </div>
        </div>
        <hr>
        <div class="sp-info-grid">
            <div class="sp-info-item">
                <label>Email</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['email'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Mobile Number</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['contact'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Facebook Name</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['fb_name'] ?? 'N/A') ?></div>
            </div>
        </div>
        <hr>
        <div class="sp-info-grid">
            <div class="sp-info-item" style="grid-column: 1 / -1;">
                <label>Present Address</label>
                <div class="sp-info-value"><?= nl2br(htmlspecialchars($student['present_address'] ?? 'N/A')) ?></div>
            </div>
            <div class="sp-info-item" style="grid-column: 1 / -1;">
                <label>Permanent Address</label>
                <div class="sp-info-value"><?= nl2br(htmlspecialchars($student['permanent_address'] ?? 'N/A')) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-users"></i> Family / Guardian Information</span>
    </div>
    <div class="sp-card-body">
        <div class="sp-info-grid">
            <div class="sp-info-item">
                <label>Father's Name</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['father_name'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Father's Address</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['father_address'] ?: ($student['father_occupation'] ?? 'N/A')) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Father's Contact</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['father_number'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Mother's Name</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['mother_name'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Mother's Address</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['mother_address'] ?: ($student['mother_occupation'] ?? 'N/A')) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Mother's Contact</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['mother_number'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Guardian's Name</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['guardian_name'] ?? 'N/A') ?></div>
            </div>
            <div class="sp-info-item">
                <label>Guardian's Address</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['guardian_address'] ?: ($student['guardian_occupation'] ?? 'N/A')) ?></div>
            </div>
            <div class="sp-info-item">
                <label>Guardian Relationship</label>
                <div class="sp-info-value"><?= htmlspecialchars($student['guardian_relationship'] ?? 'N/A') ?></div>
            </div>
        </div>
    </div>
</div>
