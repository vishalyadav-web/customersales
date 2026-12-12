<?php
/**
 * Page: User Profile & Security Settings
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Repositories\UserRepository;

AuthMiddleware::requireLogin();

$userRepo = new UserRepository();
$sessionUser = current_user();
$user = $userRepo->findById((int)$sessionUser['id']);

$profileErrors = [];
$passwordErrors = [];

// Handle Profile Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($name === '') {
            $profileErrors['name'] = 'Name is required.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'Valid email address is required.';
        } else {
            $existing = $userRepo->findByEmail($email);
            if ($existing && (int)$existing['id'] !== (int)$user['id']) {
                $profileErrors['email'] = 'This email address is already in use by another user.';
            }
        }

        if (empty($profileErrors)) {
            $userRepo->updateProfile((int)$user['id'], $name, $email);
            $_SESSION[SESSION_USER_KEY]['name'] = $name;
            $_SESSION[SESSION_USER_KEY]['email'] = $email;
            set_flash('success', 'Profile details updated successfully.');
            redirect('pages/profile.php');
        }
    } elseif ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        // Fetch full user record to compare password hash
        $fullUser = $userRepo->findByEmail($user['email']);

        if (!password_verify($currentPass, $fullUser['password_hash'])) {
            $passwordErrors['current_password'] = 'Current password is incorrect.';
        }

        if (strlen($newPass) < 8) {
            $passwordErrors['new_password'] = 'New password must be at least 8 characters long.';
        }

        if ($newPass !== $confirmPass) {
            $passwordErrors['confirm_password'] = 'New passwords do not match.';
        }

        if (empty($passwordErrors)) {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $userRepo->updatePassword((int)$user['id'], $newHash);
            set_flash('success', 'Password changed successfully. Please keep your credentials secure.');
            redirect('pages/profile.php');
        }
    }
}

$pageTitle = 'My Profile';
$pageHeading = 'Account & Security';
$pageSubtitle = "Manage your login credentials and personal preferences";

include INCLUDES_PATH . '/header.php';
?>

<div class="form-grid-2">
    <!-- Left Column: Personal Information -->
    <div>
        <div class="form-card">
            <h2 class="card-title" style="margin-bottom: 20px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Personal Profile</span>
            </h2>

            <form action="<?= get_base_url() ?>/pages/profile.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label class="form-label">Full Name <span class="required-star">*</span></label>
                    <input 
                        type="text" 
                        name="name" 
                        class="form-control <?= !empty($profileErrors['name']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($user['name']) ?>" 
                        required
                    >
                    <?php if (!empty($profileErrors['name'])): ?>
                        <div class="invalid-feedback"><?= e($profileErrors['name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address <span class="required-star">*</span></label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control <?= !empty($profileErrors['email']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($user['email']) ?>" 
                        required
                    >
                    <?php if (!empty($profileErrors['email'])): ?>
                        <div class="invalid-feedback"><?= e($profileErrors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Assigned Role</label>
                        <input type="text" class="form-control" value="<?= ucfirst(e($user['role'])) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Account Created</label>
                        <input type="text" class="form-control" value="<?= format_date($user['created_at'], 'd M Y') ?>" disabled>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Change Password -->
    <div>
        <div class="form-card">
            <h2 class="card-title" style="margin-bottom: 20px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Change Password</span>
            </h2>

            <form action="<?= get_base_url() ?>/pages/profile.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label class="form-label">Current Password <span class="required-star">*</span></label>
                    <input 
                        type="password" 
                        name="current_password" 
                        class="form-control <?= !empty($passwordErrors['current_password']) ? 'is-invalid' : '' ?>" 
                        required
                    >
                    <?php if (!empty($passwordErrors['current_password'])): ?>
                        <div class="invalid-feedback"><?= e($passwordErrors['current_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password (min 8 chars) <span class="required-star">*</span></label>
                    <input 
                        type="password" 
                        name="new_password" 
                        class="form-control <?= !empty($passwordErrors['new_password']) ? 'is-invalid' : '' ?>" 
                        required
                    >
                    <?php if (!empty($passwordErrors['new_password'])): ?>
                        <div class="invalid-feedback"><?= e($passwordErrors['new_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password <span class="required-star">*</span></label>
                    <input 
                        type="password" 
                        name="confirm_password" 
                        class="form-control <?= !empty($passwordErrors['confirm_password']) ? 'is-invalid' : '' ?>" 
                        required
                    >
                    <?php if (!empty($passwordErrors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?= e($passwordErrors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
