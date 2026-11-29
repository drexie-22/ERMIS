<?php
$student_list_id = (int)$_settings->userdata('student_list_id');
$user_id = (int)$_settings->userdata('id');
$must_change = (int)$_settings->userdata('must_change_password') === 1;

$msg = '';
$msg_type = '';

// Handle change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($current) || empty($new) || empty($confirm)) {
        $msg = 'All password fields are required.';
        $msg_type = 'danger';
    } elseif ($new !== $confirm) {
        $msg = 'New password and confirmation do not match.';
        $msg_type = 'danger';
    } elseif (strlen($new) < 6) {
        $msg = 'New password must be at least 6 characters.';
        $msg_type = 'danger';
    } else {
        // Verify current password
        $u = $conn->query("SELECT password, temporary_password FROM users WHERE id = '{$user_id}' LIMIT 1")->fetch_assoc();
        if (!$u) {
            $msg = 'User record not found.';
            $msg_type = 'danger';
        } else {
            $current_hash = md5($current);
            if ($current_hash !== $u['password'] && $current_hash !== $u['temporary_password']) {
                $msg = 'Current password is incorrect.';
                $msg_type = 'danger';
            } else {
                $new_hash = md5($new);
                $new_esc = $conn->real_escape_string($new_hash);
                $upd = $conn->query("UPDATE users SET password = '{$new_esc}', temporary_password = '', must_change_password = 0, date_updated = NOW() WHERE id = '{$user_id}'");
                if ($upd) {
                    $_settings->set_userdata('must_change_password', 0);
                    $msg = 'Password changed successfully.';
                    $msg_type = 'success';
                } else {
                    $msg = 'Failed to update password: ' . $conn->error;
                    $msg_type = 'danger';
                }
            }
        }
    }
}
?>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>" style="border-radius: 8px;">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<?php if ($must_change): ?>
    <div class="sp-card" style="border-left: 4px solid #ffc107;">
        <div class="sp-card-body">
            <strong><i class="fas fa-exclamation-triangle mr-1" style="color: #ffc107;"></i> Password Change Required</strong>
            <p class="mb-0 text-muted" style="font-size: 0.9rem;">You are currently using a temporary password. Please change it to secure your account.</p>
        </div>
    </div>
<?php endif; ?>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-key"></i> Change Password</span>
    </div>
    <div class="sp-card-body">
        <form method="POST" autocomplete="off">
            <div class="form-group" style="max-width: 420px;">
                <label for="current_password">Current Password</label>
                <input type="password" name="current_password" id="current_password" class="form-control" required>
            </div>
            <div class="form-group" style="max-width: 420px;">
                <label for="new_password">New Password</label>
                <input type="password" name="new_password" id="new_password" class="form-control" minlength="6" required>
                <small class="text-muted">Minimum 6 characters.</small>
            </div>
            <div class="form-group" style="max-width: 420px;">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" minlength="6" required>
            </div>
            <button type="submit" name="change_password" class="sp-btn sp-btn-primary">
                <i class="fas fa-save mr-1"></i>Update Password
            </button>
        </form>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-sign-out-alt"></i> Logout</span>
    </div>
    <div class="sp-card-body">
        <p>End your session and return to the login page.</p>
        <a href="<?= base_url ?>classes/Login.php?f=student_logout" class="sp-btn sp-btn-danger">
            <i class="fas fa-sign-out-alt mr-1"></i>Logout
        </a>
    </div>
</div>
